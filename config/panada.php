<?php

return [
    // Nomor pokok perguruan tinggi (PDDikti). Sumber kebenaran tetap tabel perguruan_tinggi.
    'kode_pt' => env('PANADA_KODE_PT', '405025'),
    'kota' => 'Manado',

    // Petugas wajib mengaktifkan 2FA sebelum memakai menu admin (CLAUDE.md: wajib 2FA).
    // Folder berisi BOOKOS.TTF & BOOKOSB.TTF (Bookman Old Style) untuk naskah sumpah; tanpa itu dipakai DejaVu Serif.
    'font_naskah_dir' => env('PANADA_FONT_NASKAH', storage_path('app/private/fonts')),

    'wajib_2fa' => (bool) env('PANADA_WAJIB_2FA', false),

    'draft' => [
        'kuota' => 2,                 // berapa kali draft boleh ditampilkan
        'segarkan_menit' => 10,       // menyegarkan dalam rentang ini tidak menambah hitungan
    ],

    'login_lulusan' => [
        'maks_percobaan' => 5,        // gagal per NIM
        'maks_per_ip' => (int) env('PANADA_LOGIN_MAKS_PER_IP', 60),   // gagal per IP (NAT kampus)
        'kunci_menit' => 15,
    ],

    'foto' => [
        'min_lebar' => 600,
        'min_tinggi' => 800,
        'maks_kb' => 2048,
    ],

    'batas' => [
        'cek_status_per_ip' => (int) env('PANADA_CEK_STATUS_PER_IP', 300),
    ],

    // Cadangan basis data harian (php artisan panada:cadangan, terjadwal 01.30).
    'cadangan' => [
        'mysqldump' => env('PANADA_MYSQLDUMP', 'mysqldump'),
        'simpan_hari' => (int) env('PANADA_CADANGAN_HARI', 14),
        // Arsip permanen per tahun (panada:cadangan --arsip=2026); tidak ikut dipangkas.
        'arsip' => env('PANADA_ARSIP_DIR', storage_path('app/private/arsip')),
        'folder' => env('PANADA_CADANGAN_DIR', storage_path('app/private/cadangan')),
    ],

    'umur_lulus' => ['min' => 17, 'maks' => 60],

    // Pola NIM per kelas. Reguler 12 digit, RPL 11 digit (dari data contoh 2026).
    'pola_nim' => [
        'reguler' => '/^\d{12}$/',
        'rpl' => '/^\d{11,12}$/',
    ],

    // Nomor WhatsApp layanan Poltekkes Kemenkes Manado untuk tombol mengambang di beranda (format 62…).
    'wa_layanan' => env('PANADA_WA_LAYANAN', '6289504252514'),

    'wa' => [
        'gateway' => env('PANADA_WA_GATEWAY'),      // mis. fonnte, wablas; kosong = hanya tautan wa.me
        'token' => env('PANADA_WA_TOKEN'),
        'jeda_detik' => 8,
    ],

    // Tanda terima ijazah (SPEC Modul 6). Daftar dokumen bisa diatur akademik.
    'tanda_terima' => [
        'dokumen' => [
            'ijazah' => 'Ijazah asli',
            'transkrip' => 'Transkrip nilai',
            'skpi' => 'Surat Keterangan Pendamping Ijazah (SKPI)',
        ],
        'dokumen_wajib' => ['ijazah'],
        'hubungan_wakil' => ['Orang tua', 'Saudara kandung', 'Suami/istri', 'Lainnya'],
        // Selisih dari waktu simpan lebih dari ini (penyerahan di loket) wajib diberi alasan koreksi.
        'toleransi_menit' => 30,
        'acara_wisuda' => 'Wisuda Poltekkes Kemenkes Manado',
    ],

    // Lembar perbaikan ijazah: path soffice(.exe) LibreOffice untuk PDF identik dengan template .docx.
    // Kosong = PDF dibuat mPDF dengan tata letak yang sama (DOCX tetap dari template asli).
    'perbaikan' => [
        'soffice' => env('PANADA_SOFFICE', ''),
        'dasar' => ['Permohonan pemilik ijazah', 'Temuan verifikasi akademik', 'Lainnya'],
    ],

    // Tracer study (SPEC Modul 3).
    'tracer' => [
        'url_kuesioner' => env('PANADA_TRACER_URL', 'https://tracer.poltekkes.kemkes.go.id'),
        // Tombol kirim email/WA massal di tab "Belum mengisi" (disembunyikan dulu; hubungi per lulusan lewat wa.me).
        'kirim_massal' => (bool) env('PANADA_TRACER_KIRIM_MASSAL', false),
        // Tahun lulus yang sedang disurvei; bawaan halaman Isi tracer manual.
        'tahun_survei' => (int) env('PANADA_TRACER_TAHUN_SURVEI', 2025),
        // Label jurusan di berkas rekap (templates/rekap_tracer_format.xlsx).
        'label_jurusan' => [
            'Keperawatan' => 'KEPERAWATAN', 'Kebidanan' => 'KEBIDANAN', 'Kesehatan Lingkungan' => 'SANITASI',
            'Gizi' => 'GIZI', 'Kesehatan Gigi' => 'KESGI', 'Farmasi' => 'FARMASI', 'Teknologi Laboratorium Medis' => 'TLM',
        ],
        'templat_wa' => "Halo {nama} ({prodi}), Poltekkes Kemenkes Manado mengajak Anda mengisi tracer study lulusan, sekitar 10 menit. Datanya dipakai untuk akreditasi dan perbaikan kurikulum. Isi di sini: {tautan}\nTerima kasih.",
        'templat_email_subjek' => 'Mohon isi tracer study lulusan Poltekkes Kemenkes Manado',
        'templat_email' => "Yth. {nama},\n\nKami mengajak Anda mengisi kuesioner tracer study lulusan Poltekkes Kemenkes Manado (sekitar 10 menit). Data Anda dipakai untuk akreditasi dan perbaikan kurikulum.\n\nTautan kuesioner: {tautan}\n\nTerima kasih.\nBagian Akademik Poltekkes Kemenkes Manado",
    ],

    // Daftar perhatian dasbor.
    'dasbor' => [
        'belum_diambil_hari' => 30,
    ],

    'typo_email' => [
        'gamil.com' => 'gmail.com', 'gmial.com' => 'gmail.com', 'gmail.co' => 'gmail.com',
        'gmai.com' => 'gmail.com', 'yahoo.co' => 'yahoo.com', 'yaho.com' => 'yahoo.com',
    ],

    // Huruf dokumen ijazah (Pedoman Penatausahaan Ijazah 2025). Segoe UI berlisensi Microsoft:
    // di server Linux salin berkas TTF dari Windows berlisensi kampus ke PANADA_FONT_DIR.
    'huruf' => [
        'dir' => env('PANADA_FONT_DIR', PHP_OS_FAMILY === 'Windows' ? 'C:/Windows/Fonts' : storage_path('fonts')),
        'regular' => ['segoeui.ttf', 'arial.ttf', 'DejaVuSans.ttf'],
        'semibold' => ['seguisb.ttf', 'arialbd.ttf', 'DejaVuSans-Bold.ttf'],
        'bold' => ['segoeuib.ttf', 'arialbd.ttf', 'DejaVuSans-Bold.ttf'],
        'judul' => ['PlayfairDisplay-Bold.ttf', 'georgiab.ttf', 'DejaVuSerif-Bold.ttf'],
    ],
];
