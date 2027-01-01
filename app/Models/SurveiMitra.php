<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** Satu jawaban survei kepuasan institusi mitra luar negeri (instrumen dwibahasa, 12 butir skala 1–5). */
class SurveiMitra extends Model
{
    protected $table = 'survei_mitra';

    protected $guarded = ['id'];

    protected $casts = ['skor' => 'array'];

    /** Kunci pengaturan: '1' = formulir publik dibuka. */
    public const KUNCI_BUKA = 'survei_mitra_buka';

    /** Butir 12 dilaporkan terpisah, tidak masuk Indeks Kepuasan. */
    public const BUTIR_KESELURUHAN = 12;

    /** Bahasa formulir => [urutan teks pada konstanta di bawah, nama bahasa]. */
    public const BAHASA = ['id' => [0, 'Indonesia'], 'en' => [1, 'English'], 'ja' => [2, '日本語']];

    /** Negara saran: nama Indonesia (yang disimpan) => [Inggris, Jepang]. Rekap per negara jadi satu walau bahasa isian berbeda. */
    public const NEGARA = [
        'Jepang' => ['Japan', '日本'], 'Jerman' => ['Germany', 'ドイツ'], 'Belanda' => ['Netherlands', 'オランダ'],
        'Arab Saudi' => ['Saudi Arabia', 'サウジアラビア'], 'Qatar' => ['Qatar', 'カタール'], 'Kuwait' => ['Kuwait', 'クウェート'],
        'Uni Emirat Arab' => ['United Arab Emirates', 'アラブ首長国連邦'], 'Singapura' => ['Singapore', 'シンガポール'], 'Malaysia' => ['Malaysia', 'マレーシア'],
        'Brunei Darussalam' => ['Brunei Darussalam', 'ブルネイ'], 'Thailand' => ['Thailand', 'タイ'], 'Filipina' => ['Philippines', 'フィリピン'],
        'Taiwan' => ['Taiwan', '台湾'], 'Korea Selatan' => ['South Korea', '韓国'], 'Australia' => ['Australia', 'オーストラリア'],
        'Selandia Baru' => ['New Zealand', 'ニュージーランド'], 'Britania Raya' => ['United Kingdom', 'イギリス'], 'Amerika Serikat' => ['United States', 'アメリカ合衆国'],
        'Kanada' => ['Canada', 'カナダ'], 'Timor-Leste' => ['Timor-Leste', '東ティモール'],
    ];

    /** Terjemahan nama prodi untuk formulir: nama_singkat => [Inggris, Jepang]. Yang tidak terdaftar tampil apa adanya. */
    public const PRODI = [
        'Profesi Ners' => ['Professional Nurse Program (Ners)', '看護専門職課程（Ners）'],
        'Sarjana Terapan (STr.) Keperawatan' => ['Bachelor of Applied Science in Nursing', '看護学 応用学士課程'],
        'Sarjana Terapan (STr.) Promosi Kesehatan' => ['Bachelor of Applied Science in Health Promotion', '健康増進学 応用学士課程'],
        'Diploma Tiga Keperawatan' => ['Diploma III in Nursing', '看護学 3年制ディプロマ課程'],
        'Diploma Tiga Kebidanan' => ['Diploma III in Midwifery', '助産学 3年制ディプロマ課程'],
        'Sarjana Terapan (STr.) Kebidanan RPL' => ['Bachelor of Applied Science in Midwifery (RPL)', '助産学 応用学士課程（RPL）'],
        'Sarjana Terapan (STr.) Sanitasi Lingkungan' => ['Bachelor of Applied Science in Environmental Sanitation', '環境衛生学 応用学士課程'],
        'Diploma Tiga Sanitasi' => ['Diploma III in Sanitation', '衛生学 3年制ディプロマ課程'],
        'Sarjana Terapan (STr.) Sanitasi Lingkungan RPL' => ['Bachelor of Applied Science in Environmental Sanitation (RPL)', '環境衛生学 応用学士課程（RPL）'],
        'Sarjana Terapan (STr.) Gizi dan Dietetika' => ['Bachelor of Applied Science in Nutrition and Dietetics', '栄養・食事療法学 応用学士課程'],
        'Diploma Tiga Gizi' => ['Diploma III in Nutrition', '栄養学 3年制ディプロマ課程'],
        'Sarjana Terapan (STr.) Gizi dan Dietetika RPL' => ['Bachelor of Applied Science in Nutrition and Dietetics (RPL)', '栄養・食事療法学 応用学士課程（RPL）'],
        'Diploma Tiga Kesehatan Gigi' => ['Diploma III in Dental Health', '歯科保健学 3年制ディプロマ課程'],
        'Diploma Tiga Farmasi' => ['Diploma III in Pharmacy', '薬学 3年制ディプロマ課程'],
        'Diploma Tiga Teknologi Laboratorium Medis' => ['Diploma III in Medical Laboratory Technology', '臨床検査技術学 3年制ディプロマ課程'],
    ];

    /** Teks konstanta di bawah: [Indonesia, Inggris, Jepang] */
    public const KATEGORI = [
        'magang' => ['Mahasiswa magang', 'Intern(s)', '実習生'],
        'lulusan' => ['Lulusan', 'Graduate employee(s)', '卒業生（就職者）'],
    ];

    public const SKALA = [
        1 => ['Sangat tidak puas', 'Very dissatisfied', '大変不満'],
        2 => ['Tidak puas', 'Dissatisfied', '不満'],
        3 => ['Cukup puas', 'Moderately satisfied', 'やや満足'],
        4 => ['Puas', 'Satisfied', '満足'],
        5 => ['Sangat puas', 'Very satisfied', '大変満足'],
    ];

    public const BUTIR = [
        1 => ['Etika dan integritas', 'Ethics and integrity', '倫理観と誠実さ'],
        2 => ['Kompetensi sesuai bidang keilmuan dan lingkup tugas', 'Professional competence within the assigned scope of work', '担当業務の範囲における専門能力'],
        3 => ['Kemampuan berbahasa asing yang digunakan di tempat kerja', 'Proficiency in the foreign language used in the workplace', '職場で使用する外国語の能力'],
        4 => ['Kemampuan berkomunikasi secara efektif', 'Effective communication skills', '効果的なコミュニケーション能力'],
        5 => ['Pemanfaatan teknologi informasi', 'Information technology skills', '情報技術（IT）の活用能力'],
        6 => ['Kemampuan bekerja sama dalam tim', 'Teamwork', 'チームワーク'],
        7 => ['Kemauan belajar dan pengembangan diri', 'Willingness to learn and self-development', '学ぶ意欲と自己啓発'],
        8 => ['Kedisiplinan dan tanggung jawab', 'Discipline and responsibility', '規律と責任感'],
        9 => ['Adaptasi terhadap budaya dan lingkungan kerja internasional', 'Adaptability to international workplace and culture', '国際的な職場環境と文化への適応力'],
        10 => ['Kemampuan menyelesaikan masalah', 'Problem-solving skills', '問題解決能力'],
        11 => ['Kepatuhan terhadap standar keselamatan dan prosedur kerja', 'Compliance with safety standards and work procedures', '安全基準と作業手順の遵守'],
        12 => ['Kepuasan secara keseluruhan', 'Overall satisfaction', '総合的な満足度'],
    ];

    public const BERSEDIA = ['ya' => ['Ya', 'Yes', 'はい'], 'mungkin' => ['Mungkin', 'Maybe', '検討中'], 'tidak' => ['Tidak', 'No', 'いいえ']];

    /** Nama negara dalam bahasa apa pun dari daftar → nama Indonesia; di luar daftar disimpan seperti ditulis. */
    public static function negaraBaku(string $tulis): string
    {
        foreach (self::NEGARA as $id => $lain) {
            if (in_array(mb_strtolower($tulis), array_map('mb_strtolower', [$id, ...$lain]), true)) {
                return $id;
            }
        }

        return $tulis;
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /** Tahun survei yang berjalan. Jawaban masuk ke tahun saat dikirim, jadi berganti sendiri setiap 1 Januari. */
    public static function tahunBerjalan(): int
    {
        return (int) now()->format('Y');
    }

    public static function dibuka(): bool
    {
        return Pengaturan::ambil(self::KUNCI_BUKA) === '1';
    }

    /** Pengelola survei & pemegang "semua jurusan" melihat semua; lainnya hanya prodi di jurusannya. */
    public static function untuk(User $u): Builder
    {
        return static::query()->when(! $u->can('survei.kelola') && $u->terbatasJurusan(),
            fn ($q) => $q->whereHas('prodi', fn ($p) => $p->where('jurusan_id', $u->jurusan_id ?? 0)));
    }

    /**
     * Indeks (%) = jumlah skor valid ÷ (5 × jumlah jawaban valid) × 100. Skor kosong tidak dihitung.
     *
     * @param  Collection<int, self>  $jawaban
     * @param  list<int>  $butir
     * @return array{valid: int, jumlah: int, rata: ?float, indeks: ?float}
     */
    public static function indeks(Collection $jawaban, array $butir): array
    {
        $skor = $jawaban->flatMap(fn (self $j) => array_map(fn ($b) => $j->skor[$b] ?? null, $butir))->filter(fn ($s) => $s !== null);
        $n = $skor->count();
        $jumlah = (int) $skor->sum();

        return ['valid' => $n, 'jumlah' => $jumlah, 'rata' => $n ? $jumlah / $n : null, 'indeks' => $n ? $jumlah / (5 * $n) * 100 : null];
    }

    /** @return array{n: int, ik: array, keseluruhan: array} */
    public static function rekap(Collection $jawaban): array
    {
        return [
            'n' => $jawaban->count(),
            'ik' => self::indeks($jawaban, range(1, 11)),
            'keseluruhan' => self::indeks($jawaban, [self::BUTIR_KESELURUHAN]),
        ];
    }

    /**
     * Sebaran skor 1–5 satu butir; skor kosong tidak dihitung.
     *
     * @return array<int, int>
     */
    public static function sebaran(Collection $jawaban, int $butir): array
    {
        $n = $jawaban->countBy(fn (self $j) => $j->skor[$butir] ?? 0);

        return collect(self::SKALA)->map(fn ($_, $s) => (int) ($n[$s] ?? 0))->all();
    }

    public static function persen(?float $nilai): string
    {
        return $nilai === null ? '–' : number_format($nilai, 1, ',', '.').'%';
    }

    public function namaProdi(): string
    {
        return $this->prodi?->nama_singkat ?? 'Beberapa program studi';
    }
}
