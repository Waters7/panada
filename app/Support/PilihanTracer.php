<?php

namespace App\Support;

/**
 * Daftar jawaban isian tracer manual, disalin persis dari lembar "Pilihan" di templates/tracer_manual_template.xlsx
 * (versi TRACER-XLSX-2). SI-Poltekkes menolak tulisan yang berbeda, jadi jangan diubah tanpa templat baru.
 */
class PilihanTracer
{
    public const POLTEKKES = 'Poltekkes Kemenkes Manado';

    public const LUAR_NEGERI = 'Luar Negeri';

    /** Kode prodi => nama di templat. */
    public const PRODI = [
        '48401' => 'D3 Farmasi [48401]',
        '13411' => 'D3 Gizi [13411]',
        '15401' => 'D3 Kebidanan [15401]',
        '14401' => 'D3 Keperawatan [14401]',
        '12402' => 'D3 Kesehatan Gigi [12402]',
        '13451' => 'D3 Sanitasi [13451]',
        '13453' => 'D3 Teknologi Laboratorium Medis [13453]',
        '13311' => 'D4 Gizi dan Dietetika [13311]',
        '15301' => 'D4 Kebidanan [15301]',
        '14301' => 'D4 Keperawatan [14301]',
        '13331' => 'D4 Promosi Kesehatan [13331]',
        '13351' => 'D4 Sanitasi Lingkungan [13351]',
        '14901' => 'Profesi Pendidikan Profesi Ners [14901]',
    ];

    public const JENIS = [
        'Pemerintah (Puskesmas, RSUD, dll.)',
        'Swasta (RS Swasta, Klinik, Apotek, dll.)',
        'Non-fasyankes (Asuransi, NGO, dll.)',
        'Luar Negeri',
    ];

    /** Bidang bila pekerjaan sesuai profesi. */
    public const BIDANG_KESEHATAN = [
        'Pelayanan Kesehatan',
        'Manajemen dan Administrasi Kesehatan',
        'Industri Kesehatan',
        'Pendidikan dan Pelatihan Kesehatan',
        'Bidang Kesehatan Lainnya (Misal: Riset, LSM/NGO, Media/Platform Kesehatan, dll)',
    ];

    /** Bidang bila pekerjaan tidak sesuai profesi. */
    public const BIDANG_LAIN = [
        'Pendidikan dan Pelatihan',
        'Industri dan Manufaktur',
        'Teknologi Informasi dan Komunikasi',
        'Keuangan dan Perbankan',
        'Manajemen dan Administrasi',
        'Pertanian dan Perkebunan',
        'Perdagangan dan Jasa',
        'Hukum dan Pemerintahan',
        'Pariwisata dan Perhotelan',
        'Bidang Lainnya',
    ];

    public const PROVINSI = [
        'ACEH', 'BALI', 'BANGKA BELITUNG', 'BANTEN', 'BENGKULU', 'GORONTALO',
        'JAKARTA', 'JAMBI', 'JAWA BARAT', 'JAWA TENGAH', 'JAWA TIMUR', 'KALIMANTAN BARAT',
        'KALIMANTAN SELATAN', 'KALIMANTAN TENGAH', 'KALIMANTAN TIMUR', 'KALIMANTAN UTARA', 'KEPULAUAN RIAU', 'LAMPUNG',
        'MALUKU', 'MALUKU UTARA', 'NUSA TENGGARA BARAT', 'NUSA TENGGARA TIMUR', 'PAPUA', 'PAPUA BARAT',
        'PAPUA BARAT DAYA', 'PAPUA PEGUNUNGAN', 'PAPUA SELATAN', 'PAPUA TENGAH', 'RIAU', 'SULAWESI BARAT',
        'SULAWESI SELATAN', 'SULAWESI TENGAH', 'SULAWESI TENGGARA', 'SULAWESI UTARA', 'SUMATERA BARAT', 'SUMATERA SELATAN',
        'SUMATERA UTARA', 'YOGYAKARTA',
    ];

    public const NEGARA = [
        'Afghanistan', 'Afrika Selatan', 'Albania', 'Algeria', 'Amerika Serikat', 'Andorra', 'Angola', 'Antigua dan Barbuda',
        'Arab Sahrawi Demokratik', 'Arab Saudi', 'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahama',
        'Bahrain', 'Bangladesh', 'Barbados', 'Belanda', 'Belarus', 'Belgia', 'Belize', 'Benin',
        'Bhutan', 'Bolivia', 'Bosnia dan Herzegovina', 'Botswana', 'Brasil', 'Brunei Darussalam', 'Bulgaria', 'Burkina Faso',
        'Burundi', 'Chad', 'Chile', 'China', 'Denmark', 'Djibouti', 'Dominika', 'Ekuador',
        'El Salvador', 'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia', 'Fiji', 'Filipina', 'Finlandia',
        'Gabon', 'Gambia', 'Georgia', 'Ghana', 'Grenada', 'Guatemala', 'Guinea', 'Guinea Khatulistiwa',
        'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hongaria', 'India', 'Inggris (Britania Raya)', 'Irak',
        'Iran', 'Irlandia', 'Islandia', 'Israel', 'Italia', 'Jamaika', 'Jepang', 'Jerman',
        'Kamboja', 'Kamerun', 'Kanada', 'Kazakhstan', 'Kenya', 'Kirgistan', 'Kiribati', 'Kolombia',
        'Komoro', 'Kongo (Brazzaville)', 'Kongo (Kinshasa)', 'Korea Selatan', 'Korea Utara', 'Kosta Rika', 'Kroasia', 'Kuba',
        'Kuwait', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein',
        'Lituania', 'Luksemburg', 'Madagaskar', 'Makedonia Utara', 'Maladewa', 'Malawi', 'Malaysia', 'Mali',
        'Malta', 'Maroko', 'Mauritania', 'Mauritius', 'Meksiko', 'Mesir', 'Mikronesia', 'Moldova',
        'Monako', 'Mongolia', 'Montenegro', 'Mozambik', 'Myanmar', 'Namibia', 'Nauru', 'Nepal',
        'Nicaragua', 'Niger', 'Nigeria', 'Norwegia', 'Oman', 'Pakistan', 'Palau', 'Palestina',
        'Panama', 'Papua Nugini', 'Paraguay', 'Peru', 'Polandia', 'Portugal', 'Qatar', 'Republik Afrika Tengah',
        'Republik Ceko', 'Republik Dominika', 'Rumania', 'Rusia', 'Rwanda', 'Saint Kitts dan Nevis', 'Saint Lucia', 'Saint Vincent dan Grenadine',
        'Samoa', 'San Marino', 'Sao Tome dan Principe', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone', 'Singapura',
        'Siprus', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'Spanyol', 'Sri Lanka', 'Sudan',
        'Sudan Selatan', 'Suriname', 'Swedia', 'Swiss', 'Syria', 'Tajikistan', 'Tanzania', 'Thailand',
        'Timor Leste', 'Togo', 'Tonga', 'Trinidad dan Tobago', 'Tunisia', 'Turki', 'Turkmenistan', 'Tuvalu',
        'Ukraina', 'Uni Emirat Arab', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Vatikan', 'Venezuela', 'Vietnam',
        'Yaman', 'Yordania', 'Yunani', 'Zambia', 'Zimbabwe',
    ];

    public const KEPEGAWAIAN = [
        'TNI AD',
        'TNI AL',
        'TNI AU',
        'POLRI',
        'PNS',
        'PPPK',
        'PTT Pusat',
        'PTT Daerah',
        'Kontrak BLU / BLUD',
        'Kontrak Daerah',
        'Sukarela',
        'BOK',
        'Mitra JKN',
        'Residen PPDS/PPDGS',
        'Internsip',
        'Nusantara Sehat',
        'Penugasan Khusus Lainnya',
        'Pendayagunaan Dokter Spesialis',
        'Koas Dokter/Dokter Gigi',
        'Swasta (Tetap)',
        'Swasta (Tidak Tetap)',
        'Tenaga Ahli Dalam Negeri',
        'Tenaga Ahli Luar Negeri',
        'Tenaga Lain yang belum tercantum',
    ];

    /** @return list<string> */
    public static function bidang(?bool $sesuaiProfesi): array
    {
        return match ($sesuaiProfesi) {
            true => self::BIDANG_KESEHATAN,
            false => self::BIDANG_LAIN,
            null => [],
        };
    }
}
