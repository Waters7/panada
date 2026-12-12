<?php

namespace App\Console\Commands;

use App\Models\Lulusan;
use Illuminate\Console\Command;

/**
 * Uji beban alur pengumuman: buka halaman masuk → masuk (NIM + tanggal lahir) → buka draft → cek status.
 * Memakai akun lulusan dari basis data ini, jadi jalankan di server uji/staging dengan salinan data, bukan produksi.
 */
class UjiBeban extends Command
{
    protected $signature = 'panada:uji-beban {url=http://127.0.0.1:8000 : Alamat PANADA yang diuji}
        {--pengguna=50 : Jumlah lulusan virtual}
        {--serentak=10 : Berapa yang berjalan bersamaan}
        {--paksa : Izinkan di APP_ENV=production}';

    protected $description = 'Uji beban login lulusan saat pengumuman (masuk → draft → cek status)';

    /** @var array<string, list<float>> */
    private array $waktu = [];

    private array $galat = [];

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('paksa')) {
            $this->error('Jangan uji beban di produksi. Pakai server staging (atau --paksa bila benar-benar perlu).');

            return self::FAILURE;
        }
        $url = rtrim($this->argument('url'), '/');
        $akun = Lulusan::inRandomOrder()->limit((int) $this->option('pengguna'))->get()
            ->map(fn ($l) => ['nim' => $l->nim, 'tgl' => $l->tanggal_lahir])->all();
        if (! $akun) {
            $this->error('Tidak ada lulusan di basis data.');

            return self::FAILURE;
        }
        $n = count($akun);
        $serentak = max(1, (int) $this->option('serentak'));
        $this->info("Uji {$n} lulusan, {$serentak} serentak → {$url}");

        $mulai = microtime(true);
        $berhasil = 0;
        foreach (array_chunk($akun, $serentak) as $gel) {
            $jar = array_map(fn () => tempnam(sys_get_temp_dir(), 'ub'), $gel);

            $hal = $this->paralel('buka halaman masuk', array_map(fn ($i) => [$url.'/masuk-lulusan', null, $jar[$i]], array_keys($gel)));
            $token = array_map(fn ($h) => preg_match('/name="_token" value="([^"]+)"/', (string) $h['isi'], $m) ? $m[1] : '', $hal);

            $masuk = $this->paralel('kirim NIM + tanggal lahir', array_map(fn ($i) => [$url.'/masuk-lulusan', [
                '_token' => $token[$i], 'nim' => $gel[$i]['nim'], 'tanggal_lahir' => $gel[$i]['tgl'],
            ], $jar[$i]], array_keys($gel)));

            $draft = $this->paralel('buka halaman draft', array_map(fn ($i) => [$url.'/lulusan/draft', null, $jar[$i]], array_keys($gel)));
            $this->paralel('cek status (publik)', array_map(fn ($i) => [$url.'/cek-status?nim='.$gel[$i]['nim'], null, $jar[$i]], array_keys($gel)));

            foreach (array_keys($gel) as $i) {
                $ok = $masuk[$i]['kode'] === 302 && str_contains((string) $masuk[$i]['lokasi'], '/lulusan') && $draft[$i]['kode'] === 200;
                $berhasil += (int) $ok;
                if (! $ok) {
                    $this->galat[] = "NIM {$gel[$i]['nim']}: masuk {$masuk[$i]['kode']}, draft {$draft[$i]['kode']}";
                }
                @unlink($jar[$i]);
            }
        }
        $total = microtime(true) - $mulai;

        $baris = [];
        foreach ($this->waktu as $langkah => $t) {
            sort($t);
            $baris[] = [$langkah, count($t), $this->ms($t, 0.5), $this->ms($t, 0.95), $this->ms($t, 1.0)];
        }
        $this->table(['Langkah', 'Permintaan', 'p50 (ms)', 'p95 (ms)', 'maks (ms)'], $baris);
        $this->line(sprintf('Berhasil masuk & buka draft: %d dari %d · total %.1f detik · %.1f lulusan/menit', $berhasil, $n, $total, $n / $total * 60));
        foreach (array_slice($this->galat, 0, 10) as $g) {
            $this->warn($g);
        }

        return $berhasil === $n ? self::SUCCESS : self::FAILURE;
    }

    /** @param list<array{0: string, 1: ?array, 2: string}> $permintaan  @return list<array{kode: int, lokasi: ?string, isi: ?string}> */
    private function paralel(string $langkah, array $permintaan): array
    {
        $mh = curl_multi_init();
        $h = [];
        foreach ($permintaan as $i => [$u, $post, $jar]) {
            $c = curl_init($u);
            curl_setopt_array($c, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 60,
                CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_USERAGENT => 'PANADA-uji-beban',
            ]);
            if ($post !== null) {
                curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
            }
            curl_multi_add_handle($mh, $c);
            $h[$i] = $c;
        }
        do {
            $s = curl_multi_exec($mh, $aktif);
            $aktif && curl_multi_select($mh, 1.0);
        } while ($aktif && $s === CURLM_OK);

        $hasil = [];
        foreach ($h as $i => $c) {
            $kode = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            $this->waktu[$langkah][] = curl_getinfo($c, CURLINFO_TOTAL_TIME) * 1000;
            $isi = (string) curl_multi_getcontent($c);
            $hasil[$i] = ['kode' => $kode, 'lokasi' => curl_getinfo($c, CURLINFO_REDIRECT_URL) ?: null, 'isi' => $isi];
            if ($kode === 0 || $kode >= 500) {
                $this->galat[] = "{$langkah}: HTTP {$kode} ".curl_error($c);
            }
            curl_multi_remove_handle($mh, $c);
            curl_close($c);
        }
        curl_multi_close($mh);

        return $hasil;
    }

    private function ms(array $t, float $q): string
    {
        return number_format($t[(int) min(count($t) - 1, floor($q * (count($t) - 1)))] ?? 0, 0, ',', '.');
    }
}
