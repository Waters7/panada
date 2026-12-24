<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Cadangan harian: mysqldump → .sql.gz, opsional arsip berkas privat (TTD, foto, bukti) → .zip.
 * Berkas lebih tua dari panada.cadangan.simpan_hari dihapus. Pulihkan: lihat docs/PRODUKSI.md.
 */
class Cadangan extends Command
{
    protected $signature = 'panada:cadangan {--berkas : Sertakan berkas privat (tanda tangan, foto, bukti, tanda terima)}
        {--arsip= : Tahun; simpan permanen di folder arsip tahun itu, lengkap dengan berkas, tanpa memangkas cadangan lama}';

    protected $description = 'Cadangkan basis data PANADA (dan berkas privat) lalu hapus cadangan lama';

    public function handle(): int
    {
        $cfg = config('database.connections.'.config('database.default'));
        if (! in_array($cfg['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error('Cadangan otomatis hanya untuk MySQL/MariaDB.');

            return self::FAILURE;
        }
        $arsip = (string) $this->option('arsip');
        if ($arsip !== '' && ! preg_match('/^20\d{2}$/', $arsip)) {
            $this->error('Tahun arsip harus 4 angka, mis. --arsip=2026.');

            return self::FAILURE;
        }
        $cadangan = rtrim(config('panada.cadangan.folder'), '/\\');
        $folder = $arsip !== '' ? rtrim(config('panada.cadangan.arsip'), '/\\')."/{$arsip}" : $cadangan;
        if (! is_dir($folder) && ! mkdir($folder, 0700, true)) {
            $this->error("Folder cadangan tidak bisa dibuat: {$folder}");

            return self::FAILURE;
        }
        $cap = now()->format('Ymd-His');
        $sql = "{$folder}/panada-{$cap}.sql.gz";

        $p = new Process([
            config('panada.cadangan.mysqldump'),
            '--host='.$cfg['host'], '--port='.$cfg['port'], '--user='.$cfg['username'],
            '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
            '--default-character-set=utf8mb4', $cfg['database'],
        ], null, ['MYSQL_PWD' => (string) $cfg['password']], null, 3600);

        $gz = gzopen($sql, 'wb6');
        $galat = '';
        $p->run(function ($tipe, $buf) use ($gz, &$galat) {
            $tipe === Process::OUT ? gzwrite($gz, $buf) : $galat .= $buf;
        });
        gzclose($gz);

        if (! $p->isSuccessful() || filesize($sql) < 200) {
            @unlink($sql);
            $pesan = trim($galat) ?: 'mysqldump gagal (periksa PANADA_MYSQLDUMP).';
            Log::error('Cadangan PANADA gagal', ['galat' => $pesan]);
            $this->error($pesan);

            return self::FAILURE;
        }
        $this->info('Basis data: '.basename($sql).' ('.number_format(filesize($sql) / 1024, 0, ',', '.').' KB)');

        if ($this->option('berkas') || $arsip !== '') {
            $zip = "{$folder}/panada-berkas-{$cap}.zip";
            $n = $this->arsipkan(storage_path('app/private'), $zip, [$cadangan, config('panada.cadangan.arsip'), storage_path('app/private/import')]);
            $this->info("Berkas privat: {$n} berkas → ".basename($zip));
        }

        if ($arsip !== '') {
            Log::info('Arsip PANADA selesai', ['tahun' => $arsip, 'berkas' => basename($sql)]);

            return self::SUCCESS;
        }

        $hapus = 0;
        $batas = now()->subDays(config('panada.cadangan.simpan_hari'))->getTimestamp();
        foreach (glob("{$folder}/panada-*") ?: [] as $f) {
            if (filemtime($f) < $batas && @unlink($f)) {
                $hapus++;
            }
        }
        $hapus && $this->line("{$hapus} cadangan lama dihapus.");
        Log::info('Cadangan PANADA selesai', ['berkas' => basename($sql)]);

        return self::SUCCESS;
    }

    /** @param list<string> $kecuali */
    private function arsipkan(string $akar, string $tujuan, array $kecuali): int
    {
        $z = new \ZipArchive;
        $z->open($tujuan, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $kecuali = array_map(fn ($k) => str_replace('\\', '/', realpath($k) ?: $k), $kecuali);
        $n = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($akar, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $path = str_replace('\\', '/', $f->getRealPath());
            foreach ($kecuali as $k) {
                if (str_starts_with($path, $k)) {
                    continue 2;
                }
            }
            $z->addFile($path, ltrim(substr($path, strlen(str_replace('\\', '/', realpath($akar)))), '/'));
            $n++;
        }
        $z->close();

        return $n;
    }
}
