<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Permintaan bantuan dari halaman publik /bantuan (mis. tidak bisa masuk).
 * Diteruskan ke jurusan lulusan (dari NIM, atau prodi yang dipilih); tanpa jurusan hanya terlihat bagian akademik.
 */
class PermintaanBantuan extends Model
{
    protected $table = 'permintaan_bantuan';

    protected $guarded = [];

    protected $casts = ['selesai_at' => 'datetime'];

    public const KATEGORI = [
        'login' => 'Tidak bisa masuk (login)',
        'nim' => 'NIM tidak ditemukan',
        'data' => 'Data di draft ijazah salah',
        'kuota' => 'Kuota lihat draft habis',
        'tracer' => 'Tracer study',
        'ijazah' => 'Pengambilan ijazah',
        'lain' => 'Masalah lain',
    ];

    public const STATUS = ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];

    public static function kodeBaru(): string
    {
        do {
            // Tanpa 0/O/1/I/L agar mudah dibacakan lewat telepon.
            $kode = 'BTN-'.strtr(Str::upper(Str::random(6)), ['0' => 'X', 'O' => 'Y', '1' => 'Z', 'I' => 'W', 'L' => 'V']);
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    /** Batasi sesuai peran: admin jurusan hanya permintaan jurusannya. */
    public static function untuk(User $u): Builder
    {
        return self::query()->when($u->terbatasJurusan(), fn ($q) => $q->where('jurusan_id', $u->jurusan_id ?? 0));
    }

    /** @return HasMany<BantuanTindakLanjut, $this> */
    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(BantuanTindakLanjut::class)->orderBy('created_at')->orderBy('id');
    }

    /** Permintaan milik lulusan yang sedang masuk (lewat id lulusan atau NIM yang diketik). */
    public static function milik(Lulusan $l): Builder
    {
        return static::query()->where(fn ($q) => $q->where('lulusan_id', $l->id)->orWhere('nim', $l->nim));
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }
}
