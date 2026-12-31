<?php

namespace App\Models;

use App\Enums\TahapIjazah;
use App\Jobs\KirimNotifikasi;
use App\Rules\PinIjazah;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Validator;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Lulusan juga berperan sebagai pengguna (guard "lulusan"): masuk dengan NIM + tanggal lahir.
 *
 * @property int $id
 * @property string $nim
 * @property string $nama
 * @property string $tempat_lahir
 * @property string|null $tanggal_lahir
 * @property string|null $nik
 * @property string|null $pin
 * @property TahapIjazah $tahap
 * @property int $kuota_draft
 */
class Lulusan extends Authenticatable
{
    use LogsActivity;

    protected $table = 'lulusan';

    protected $guarded = ['id', 'nik_hash', 'pin_hash'];

    /** Sama dengan default kolom, agar model baru langsung punya nilai sebelum dimuat ulang. */
    protected $attributes = ['kuota_draft' => 2];

    protected $hidden = ['nik', 'pin', 'tanggal_lahir', 'remember_token'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'encrypted',  // disimpan "YYYY-MM-DD"; pakai tanggalLahir() untuk Carbon
            'nik' => 'encrypted',
            'pin' => 'encrypted',
            'ipk' => 'decimal:2',
            'tampilkan_tgl_lahir' => 'boolean',
            'tampilkan_email' => 'boolean',
            'tahap' => TahapIjazah::class,
            'catatan_impor' => 'array',
            'terakhir_masuk_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Lulusan $l) {
            $l->nik_hash = $l->nik ? self::hash($l->nik) : null;
            $l->pin_hash = $l->pin ? self::hash($l->pin) : null;
        });
    }

    public static function hash(string $nilai): string
    {
        return hash_hmac('sha256', $nilai, (string) config('app.key'));
    }

    /** Log aktivitas: nilai sensitif (NIK, PIN, tanggal lahir) tidak ditulis ke log, hanya fakta perubahannya. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('lulusan')
            ->logOnly(['nama', 'nim', 'tempat_lahir', 'jk', 'agama', 'ipk', 'predikat', 'email', 'no_wa', 'prodi_id', 'gelombang_id', 'tahap', 'kuota_draft', 'nik_hash', 'pin_hash'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function getAuthPassword()
    {
        return '';
    }

    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(GelombangYudisium::class, 'gelombang_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function tampilanDraft(): HasMany
    {
        return $this->hasMany(DraftTampilan::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatProses::class)->orderBy('terjadi_at')->orderBy('id');
    }

    public function masalah(): HasMany
    {
        return $this->hasMany(MasalahIjazah::class);
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiLulusan::class);
    }

    public function verifikasiTerakhir(): HasOne
    {
        return $this->hasOne(VerifikasiLulusan::class)->latestOfMany();
    }

    public function keputusanJurusan(): HasMany
    {
        return $this->hasMany(VerifikasiJurusan::class)->latest('id');
    }

    public function tandaTerima(): HasOne
    {
        return $this->hasOne(TandaTerimaIjazah::class)->latestOfMany();
    }

    /** Isian tanda terima dari HP lulusan (tautan/QR), menunggu dilengkapi petugas. */
    public function pengisianTandaTerima(): HasOne
    {
        return $this->hasOne(PengisianTandaTerima::class);
    }

    public function perbaikan(): HasMany
    {
        return $this->hasMany(PerbaikanIjazah::class)->latest();
    }

    public function tracer(): HasMany
    {
        return $this->hasMany(TracerJawaban::class);
    }

    /** Jawaban tracer yang diisikan petugas. */
    public function tracerManual(): HasOne
    {
        return $this->hasOne(TracerManual::class);
    }

    public function pengingat(): HasMany
    {
        return $this->hasMany(Pengingat::class);
    }

    /** Jawaban tracer terbaru yang sudah terhitung (ada isian kuesioner), atau null. */
    public function tracerTerakhir(): ?TracerJawaban
    {
        return $this->tracer()->terhitung()->where('ada_jawaban', true)->latest('id')->first();
    }

    /** Jabatan dan keanggotaan organisasi kemahasiswaan dari BRUDEL, terbaru dulu. */
    public function riwayatOrganisasi(): HasMany
    {
        return $this->hasMany(RiwayatOrganisasi::class)->orderByDesc('mulai')->orderBy('id');
    }

    public function cetak(): HasMany
    {
        return $this->hasMany(CetakIjazah::class)->latest('dicetak_at');
    }

    public function resetKuota(): HasMany
    {
        return $this->hasMany(ResetKuota::class)->latest('id');
    }

    public function tanggalLahir(): ?CarbonImmutable
    {
        return $this->tanggal_lahir ? CarbonImmutable::parse($this->tanggal_lahir) : null;
    }

    public function punyaMasalahTerbuka(): bool
    {
        return $this->masalah()->where('status', 'terbuka')->exists();
    }

    public static function cariPin(string $pin): ?self
    {
        return static::where('pin_hash', self::hash($pin))->first();
    }

    /** NIK tersamar untuk ditampilkan: 7171 •••• •••• 0001. */
    public static function samarkanNik(?string $nik): string
    {
        return $nik && strlen($nik) === 16 ? substr($nik, 0, 4).' •••• •••• '.substr($nik, -4) : '—';
    }

    public static function cariNik(string $nik): ?self
    {
        return static::where('nik_hash', self::hash($nik))->first();
    }

    /**
     * Lulusan yang lengkap untuk dicetak (aturan 4 di CLAUDE.md).
     * PIN & NIK terenkripsi, jadi kelengkapannya dicek lewat kolom hash; format PIN & penandatangan
     * dicek per baris lewat IjazahMerge::kekurangan().
     */
    public function scopeSiapCetak(Builder $q): Builder
    {
        return $q->where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value)
            ->where('tahap', '<=', TahapIjazah::SiapCetak->value)
            ->whereNotNull('pin_hash')
            ->whereNotNull('nik_hash')
            ->whereDoesntHave('masalah', fn ($m) => $m->where('status', 'terbuka'))
            ->whereHas('prodi', fn ($p) => $p->whereNotNull('kode_prodi')->whereNotNull('gelar')->whereNotNull('nama_resmi'))
            ->whereHas('gelombang', fn ($g) => $g->whereNotNull('tanggal_lulus')->whereNotNull('tanggal_ijazah'));
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('nim', 'like', "%{$kata}%")->orWhere('nama', 'like', "%{$kata}%"));
    }

    public function pinValid(): bool
    {
        if (! $this->pin) {
            return false;
        }
        $rule = new PinIjazah(
            config('panada.kode_pt'),
            (string) $this->prodi->kode_prodi,
            (int) $this->gelombang->tanggal_lulus->format('Y'),
        );

        return Validator::make(['pin' => $this->pin], ['pin' => [$rule]])->passes();
    }

    /** Alasan tahap tidak boleh dipilih, atau null bila boleh (aturan penahan Modul 2). */
    public function alasanTidakBisaKe(TahapIjazah $ke): ?string
    {
        if ($ke === TahapIjazah::Diterima) {
            return 'Tahap Diterima hanya lewat tanda terima.';
        }
        if ($ke->minimal(TahapIjazah::SiapCetak) && $ke->value > $this->tahap->value) {
            if ($this->punyaMasalahTerbuka()) {
                return 'Ditandai bermasalah.';
            }
            if (! $this->tahap->minimal(TahapIjazah::DisetujuiJurusan)) {
                return 'Belum disetujui jurusan.';
            }
            if (! $this->pinValid()) {
                return $this->pin ? 'PIN tidak valid.' : 'PIN kosong.';
            }
        }

        return null;
    }

    /**
     * Satu-satunya jalan untuk mengubah tahap. Selalu menulis riwayat_proses.
     *
     * @param  array{tipe: string, id?: int|null, nama?: string|null}  $oleh
     */
    public function pindahTahap(TahapIjazah $ke, array $oleh, ?string $keterangan = null): void
    {
        $dari = $this->tahap;
        if ($dari === $ke) {
            return;
        }
        $this->tahap = $ke;
        $this->save();

        $this->catat('Tahap: '.$ke->label(), $oleh, $keterangan ? ['keterangan' => $keterangan] : null, $dari, $ke);

        if ($ke === TahapIjazah::SiapDiambil) {
            KirimNotifikasi::dispatch($this->id, 'Ijazah siap diambil',
                "Halo {$this->nama}, ijazah Anda sudah ditandatangani dan siap diambil di Bagian Akademik Poltekkes Kemenkes Manado. "
                .'Bawa KTP asli. Bila diwakilkan, bawa surat kuasa dan KTP wakil. Status: '.route('cek-status', ['nim' => $this->nim])
            )->afterCommit();
        }
    }

    /** Catat kejadian tanpa mengubah tahap (PIN diisi, draft tampil ke-2, data dikoreksi, ...). */
    public function catat(string $kejadian, array $oleh, ?array $data = null, ?TahapIjazah $dari = null, ?TahapIjazah $ke = null): RiwayatProses
    {
        return $this->riwayat()->create([
            'kejadian' => $kejadian,
            'tahap_dari' => $dari?->value,
            'tahap_ke' => $ke?->value,
            'oleh_tipe' => $oleh['tipe'],
            'oleh_id' => $oleh['id'] ?? null,
            'oleh_nama' => $oleh['nama'] ?? null,
            'data' => $data,
            'ip' => request()?->ip(),
            'terjadi_at' => now(),
        ]);
    }

    /** @return array{tipe: string, id: int, nama: string} */
    public function pelaku(): array
    {
        return ['tipe' => 'lulusan', 'id' => $this->id, 'nama' => $this->nama];
    }

    /** Ringkasan status untuk publik (tanpa data pribadi). */
    public function statusPublik(): string
    {
        return match (true) {
            $this->tahap->minimal(TahapIjazah::Diterima) => 'Diterima',
            $this->tahap->minimal(TahapIjazah::SiapDiambil) => 'Siap diambil',
            $this->tahap->minimal(TahapIjazah::Tercetak) => 'Tercetak, proses tanda tangan',
            $this->tahap->minimal(TahapIjazah::DisetujuiJurusan) => 'Diverifikasi jurusan',
            default => 'Menunggu verifikasi',
        };
    }
}
