<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Calon wisudawan isian admin jurusan. Baru menjadi Lulusan setelah disetujui admin direktorat. */
class CalonWisudawan extends Model
{
    public const STATUS = ['draf' => 'Draf', 'diajukan' => 'Menunggu validasi', 'dikembalikan' => 'Dikembalikan', 'disetujui' => 'Disetujui'];

    public const PREDIKAT = ['Pujian', 'Sangat Memuaskan', 'Memuaskan'];

    public const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    /** Kolom yang wajib terisi sebelum diajukan. */
    public const WAJIB = ['tempat_lahir' => 'tempat lahir', 'jk' => 'jenis kelamin', 'agama' => 'agama', 'ipk' => 'IPK', 'predikat' => 'predikat'];

    protected $table = 'calon_wisudawan';

    protected $guarded = ['id'];

    protected $hidden = ['nik', 'tanggal_lahir'];

    protected $attributes = ['status' => 'draf'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'encrypted',   // "YYYY-MM-DD"
            'nik' => 'encrypted',
            'ipk' => 'decimal:2',
            'catatan_sistem' => 'array',
            'diajukan_at' => 'datetime',
            'divalidasi_at' => 'datetime',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function penginput(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    /** Dibatasi jurusan petugas, sama seperti data lulusan. */
    public function scopeUntuk(Builder $q, User $u): Builder
    {
        return $q->when($u->terbatasJurusan(), fn ($w) => $w->whereHas('prodi', fn ($p) => $p->where('jurusan_id', $u->jurusan_id)));
    }

    /** Masih boleh diubah/dihapus admin jurusan. */
    public function bisaDiubah(): bool
    {
        return in_array($this->status, ['draf', 'dikembalikan'], true);
    }

    /** Isian wajib yang masih kosong (menahan pengajuan). @return list<string> */
    public function kurang(): array
    {
        return array_values(array_filter(self::WAJIB, fn ($_, $k) => blank($this->{$k}), ARRAY_FILTER_USE_BOTH));
    }

    /** Hal yang perlu diperiksa (tidak menahan; tampil untuk penginput dan validator). @return list<string> */
    public function periksa(): array
    {
        $t = $this->catatan_sistem ?? [];
        $lahir = Carbon::parse($this->tanggal_lahir);
        $batas = config('panada.umur_lulus');
        $umur = (int) $lahir->diffInYears(now());

        if (! preg_match(config('panada.pola_nim.'.($this->prodi->kelas === 'RPL' ? 'rpl' : 'reguler')), $this->nim)) {
            $t[] = 'periksa NIM: '.strlen($this->nim).' digit, tidak sesuai pola';
        }
        if ($lahir->isFuture() || $umur < $batas['min'] || $umur > $batas['maks']) {
            $t[] = "tahun lahir tidak wajar (umur {$umur})";
        }
        if (! $this->nik) {
            $t[] = 'NIK kosong';
        } elseif ($this->jk && substr($this->nik, 6, 6) !== sprintf('%02d', $lahir->day + ($this->jk === 'P' ? 40 : 0)).$lahir->format('my')) {
            $t[] = 'NIK tidak cocok dengan tanggal lahir / jenis kelamin';
        }
        if ($this->predikat && ! in_array($this->predikat, self::PREDIKAT, true)) {
            $t[] = 'predikat tidak baku';
        }
        if (! $this->email || ! $this->no_wa) {
            $t[] = 'kontak belum lengkap';
        }

        return array_values(array_unique($t));
    }
}
