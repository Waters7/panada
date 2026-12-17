-- PANADA: struktur basis data lengkap (tanpa data). MySQL 8.4, utf8mb4.
-- Dihasilkan dari migrasi sampai 2026_12_17_000025. Sumber kebenaran tetap database/migrations.

SET FOREIGN_KEY_CHECKS = 0;

-- ===== TABEL DATA PANADA =====

CREATE TABLE `bantuan_tindak_lanjut` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `permintaan_bantuan_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bantuan_tindak_lanjut_user_id_foreign` (`user_id`),
  KEY `bantuan_tindak_lanjut_permintaan_bantuan_id_created_at_index` (`permintaan_bantuan_id`,`created_at`),
  CONSTRAINT `bantuan_tindak_lanjut_permintaan_bantuan_id_foreign` FOREIGN KEY (`permintaan_bantuan_id`) REFERENCES `permintaan_bantuan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bantuan_tindak_lanjut_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `buku_alumni` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tahun_lulus` smallint unsigned NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sambutan` text COLLATE utf8mb4_unicode_ci,
  `terbit` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `buku_alumni_tahun_lulus_unique` (`tahun_lulus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `calon_wisudawan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prodi_id` bigint unsigned NOT NULL,
  `nim` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tempat_lahir` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nik` text COLLATE utf8mb4_unicode_ci,
  `jk` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agama` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `predikat` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_wa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `judul_tugas_akhir` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draf',
  `catatan_sistem` json DEFAULT NULL,
  `catatan_validasi` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diinput_oleh` bigint unsigned DEFAULT NULL,
  `diajukan_at` timestamp NULL DEFAULT NULL,
  `divalidasi_oleh` bigint unsigned DEFAULT NULL,
  `divalidasi_at` timestamp NULL DEFAULT NULL,
  `lulusan_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `calon_wisudawan_nim_unique` (`nim`),
  KEY `calon_wisudawan_prodi_id_foreign` (`prodi_id`),
  KEY `calon_wisudawan_diinput_oleh_foreign` (`diinput_oleh`),
  KEY `calon_wisudawan_divalidasi_oleh_foreign` (`divalidasi_oleh`),
  KEY `calon_wisudawan_lulusan_id_foreign` (`lulusan_id`),
  KEY `calon_wisudawan_status_index` (`status`),
  CONSTRAINT `calon_wisudawan_diinput_oleh_foreign` FOREIGN KEY (`diinput_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calon_wisudawan_divalidasi_oleh_foreign` FOREIGN KEY (`divalidasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calon_wisudawan_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calon_wisudawan_prodi_id_foreign` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cetak_batch` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gelombang_id` bigint unsigned DEFAULT NULL,
  `prodi_id` bigint unsigned DEFAULT NULL,
  `profil_printer_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cetak_batch_gelombang_id_foreign` (`gelombang_id`),
  KEY `cetak_batch_prodi_id_foreign` (`prodi_id`),
  KEY `cetak_batch_profil_printer_id_foreign` (`profil_printer_id`),
  KEY `cetak_batch_user_id_foreign` (`user_id`),
  CONSTRAINT `cetak_batch_gelombang_id_foreign` FOREIGN KEY (`gelombang_id`) REFERENCES `gelombang_yudisium` (`id`),
  CONSTRAINT `cetak_batch_prodi_id_foreign` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`),
  CONSTRAINT `cetak_batch_profil_printer_id_foreign` FOREIGN KEY (`profil_printer_id`) REFERENCES `profil_printer` (`id`),
  CONSTRAINT `cetak_batch_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cetak_ijazah` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `cetak_batch_id` bigint unsigned DEFAULT NULL,
  `cetakan_ke` tinyint unsigned NOT NULL DEFAULT '1',
  `nomor_blanko` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alasan_ulang` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disetujui_oleh` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `dicetak_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cetak_ijazah_lulusan_id_foreign` (`lulusan_id`),
  KEY `cetak_ijazah_cetak_batch_id_foreign` (`cetak_batch_id`),
  KEY `cetak_ijazah_disetujui_oleh_foreign` (`disetujui_oleh`),
  KEY `cetak_ijazah_user_id_foreign` (`user_id`),
  CONSTRAINT `cetak_ijazah_cetak_batch_id_foreign` FOREIGN KEY (`cetak_batch_id`) REFERENCES `cetak_batch` (`id`),
  CONSTRAINT `cetak_ijazah_disetujui_oleh_foreign` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `cetak_ijazah_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cetak_ijazah_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `draft_tampilan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `ke` tinyint unsigned NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuka_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `draft_tampilan_lulusan_id_ke_unique` (`lulusan_id`,`ke`),
  CONSTRAINT `draft_tampilan_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gelombang_yudisium` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun_akademik` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_sk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_sk` date DEFAULT NULL,
  `tanggal_lulus` date NOT NULL,
  `tanggal_ijazah` date DEFAULT NULL,
  `tanggal_wisuda` date DEFAULT NULL,
  `batas_verifikasi` date DEFAULT NULL,
  `draft_dibuka` tinyint(1) NOT NULL DEFAULT '1',
  `tahap_sumprof` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tanggal_sumpah` date DEFAULT NULL,
  `nomor_sumpah` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `impor_yudisium` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gelombang_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `nama_berkas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_baris` int unsigned NOT NULL DEFAULT '0',
  `jumlah_masuk` int unsigned NOT NULL DEFAULT '0',
  `jumlah_diperbarui` int unsigned NOT NULL DEFAULT '0',
  `jumlah_ditolak` int unsigned NOT NULL DEFAULT '0',
  `jumlah_ditandai` int unsigned NOT NULL DEFAULT '0',
  `galat_berkas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `baris_bermasalah` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `impor_yudisium_gelombang_id_foreign` (`gelombang_id`),
  KEY `impor_yudisium_user_id_foreign` (`user_id`),
  CONSTRAINT `impor_yudisium_gelombang_id_foreign` FOREIGN KEY (`gelombang_id`) REFERENCES `gelombang_yudisium` (`id`),
  CONSTRAINT `impor_yudisium_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jurusan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `singkatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jurusan_nama_unique` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lulusan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gelombang_id` bigint unsigned NOT NULL,
  `prodi_id` bigint unsigned NOT NULL,
  `nim` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tempat_lahir` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nik` text COLLATE utf8mb4_unicode_ci,
  `nik_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pin` text COLLATE utf8mb4_unicode_ci,
  `pin_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jk` char(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agama` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `predikat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_wa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tampilkan_tgl_lahir` tinyint(1) NOT NULL DEFAULT '1',
  `tampilkan_email` tinyint(1) NOT NULL DEFAULT '1',
  `tahap` tinyint unsigned NOT NULL DEFAULT '0',
  `kuota_draft` tinyint unsigned NOT NULL DEFAULT '2',
  `catatan_impor` json DEFAULT NULL,
  `terakhir_masuk_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `judul_tugas_akhir` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lulusan_nim_unique` (`nim`),
  UNIQUE KEY `lulusan_pin_hash_unique` (`pin_hash`),
  KEY `lulusan_gelombang_id_foreign` (`gelombang_id`),
  KEY `lulusan_prodi_id_tahap_index` (`prodi_id`,`tahap`),
  KEY `lulusan_nik_hash_index` (`nik_hash`),
  CONSTRAINT `lulusan_gelombang_id_foreign` FOREIGN KEY (`gelombang_id`) REFERENCES `gelombang_yudisium` (`id`),
  CONSTRAINT `lulusan_prodi_id_foreign` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `masalah_ijazah` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `kategori` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `penanggung_jawab_id` bigint unsigned DEFAULT NULL,
  `target_selesai` date DEFAULT NULL,
  `status` enum('terbuka','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'terbuka',
  `dibuka_oleh` bigint unsigned DEFAULT NULL,
  `diselesaikan_oleh` bigint unsigned DEFAULT NULL,
  `catatan_selesai` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `masalah_ijazah_penanggung_jawab_id_foreign` (`penanggung_jawab_id`),
  KEY `masalah_ijazah_dibuka_oleh_foreign` (`dibuka_oleh`),
  KEY `masalah_ijazah_diselesaikan_oleh_foreign` (`diselesaikan_oleh`),
  KEY `masalah_ijazah_lulusan_id_status_index` (`lulusan_id`,`status`),
  CONSTRAINT `masalah_ijazah_dibuka_oleh_foreign` FOREIGN KEY (`dibuka_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `masalah_ijazah_diselesaikan_oleh_foreign` FOREIGN KEY (`diselesaikan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `masalah_ijazah_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `masalah_ijazah_penanggung_jawab_id_foreign` FOREIGN KEY (`penanggung_jawab_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `organisasi_profesi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `singkatan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `wakil_nama` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttd_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organisasi_profesi_singkatan_unique` (`singkatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penandatangan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `jabatan` enum('direktur','wadir_akademik','kajur') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jurusan_id` bigint unsigned DEFAULT NULL,
  `nama_gelar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nip` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mulai` date NOT NULL,
  `selesai` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penandatangan_jurusan_id_foreign` (`jurusan_id`),
  KEY `penandatangan_jabatan_jurusan_id_mulai_index` (`jabatan`,`jurusan_id`,`mulai`),
  CONSTRAINT `penandatangan_jurusan_id_foreign` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengaturan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kunci` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` text COLLATE utf8mb4_unicode_ci,
  `diubah_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pengaturan_kunci_unique` (`kunci`),
  KEY `pengaturan_diubah_oleh_foreign` (`diubah_oleh`),
  CONSTRAINT `pengaturan_diubah_oleh_foreign` FOREIGN KEY (`diubah_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengingat` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `kanal` enum('wa','email') COLLATE utf8mb4_unicode_ci NOT NULL,
  `templat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('antre','terkirim','gagal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'antre',
  `galat` text COLLATE utf8mb4_unicode_ci,
  `dikirim_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengingat_lulusan_id_foreign` (`lulusan_id`),
  CONSTRAINT `pengingat_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengisian_tanda_terima` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `penerima` enum('sendiri','wakil') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sendiri',
  `nama_wakil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hubungan_wakil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hp_wakil` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `surat_kuasa_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ktp_wakil_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttd_penerima_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pemeriksaan_ok` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pengisian_tanda_terima_lulusan_id_unique` (`lulusan_id`),
  CONSTRAINT `pengisian_tanda_terima_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `perbaikan_ijazah` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `pin_lama` text COLLATE utf8mb4_unicode_ci,
  `pin_baru` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `pin_baru_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dasar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `baris` json NOT NULL,
  `tahap` tinyint unsigned NOT NULL DEFAULT '0',
  `diajukan_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `perbaikan_ijazah_pin_baru_hash_unique` (`pin_baru_hash`),
  KEY `perbaikan_ijazah_lulusan_id_foreign` (`lulusan_id`),
  KEY `perbaikan_ijazah_diajukan_oleh_foreign` (`diajukan_oleh`),
  CONSTRAINT `perbaikan_ijazah_diajukan_oleh_foreign` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `perbaikan_ijazah_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `perguruan_tinggi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_pt` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kota` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permintaan_bantuan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nim` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kategori` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pesan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_wa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lulusan_id` bigint unsigned DEFAULT NULL,
  `prodi_id` bigint unsigned DEFAULT NULL,
  `jurusan_id` bigint unsigned DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baru',
  `tanggapan` text COLLATE utf8mb4_unicode_ci,
  `ditangani_oleh` bigint unsigned DEFAULT NULL,
  `selesai_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permintaan_bantuan_kode_unique` (`kode`),
  KEY `permintaan_bantuan_lulusan_id_foreign` (`lulusan_id`),
  KEY `permintaan_bantuan_prodi_id_foreign` (`prodi_id`),
  KEY `permintaan_bantuan_jurusan_id_foreign` (`jurusan_id`),
  KEY `permintaan_bantuan_ditangani_oleh_foreign` (`ditangani_oleh`),
  KEY `permintaan_bantuan_nim_index` (`nim`),
  KEY `permintaan_bantuan_status_index` (`status`),
  CONSTRAINT `permintaan_bantuan_ditangani_oleh_foreign` FOREIGN KEY (`ditangani_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permintaan_bantuan_jurusan_id_foreign` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permintaan_bantuan_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `permintaan_bantuan_prodi_id_foreign` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `prodi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `jurusan_id` bigint unsigned NOT NULL,
  `kode_prodi` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_singkat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_resmi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenjang` enum('D3','STr','Profesi') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas` enum('Reguler','RPL') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Reguler',
  `gelar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_rekap_tracer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `label_tracer_kuesioner` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wajib_sumpah` tinyint(1) NOT NULL DEFAULT '0',
  `template_ijazah` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standar',
  `urutan` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `organisasi_profesi_id` bigint unsigned DEFAULT NULL,
  `sumpah_judul` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sumpah_profesi` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prodi_kode_prodi_kelas_unique` (`kode_prodi`,`kelas`),
  KEY `prodi_jurusan_id_foreign` (`jurusan_id`),
  KEY `prodi_organisasi_profesi_id_foreign` (`organisasi_profesi_id`),
  CONSTRAINT `prodi_jurusan_id_foreign` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`),
  CONSTRAINT `prodi_organisasi_profesi_id_foreign` FOREIGN KEY (`organisasi_profesi_id`) REFERENCES `organisasi_profesi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `profil_printer` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `offset_x_mm` decimal(5,2) NOT NULL DEFAULT '0.00',
  `offset_y_mm` decimal(5,2) NOT NULL DEFAULT '0.00',
  `skala` decimal(5,4) NOT NULL DEFAULT '1.0000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reset_kuota` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `diajukan_oleh` bigint unsigned DEFAULT NULL,
  `disetujui_oleh` bigint unsigned DEFAULT NULL,
  `tambahan` tinyint unsigned NOT NULL DEFAULT '1',
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('diajukan','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diajukan',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reset_kuota_lulusan_id_foreign` (`lulusan_id`),
  KEY `reset_kuota_diajukan_oleh_foreign` (`diajukan_oleh`),
  KEY `reset_kuota_disetujui_oleh_foreign` (`disetujui_oleh`),
  CONSTRAINT `reset_kuota_diajukan_oleh_foreign` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reset_kuota_disetujui_oleh_foreign` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reset_kuota_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riwayat_proses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `kejadian` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahap_dari` tinyint unsigned DEFAULT NULL,
  `tahap_ke` tinyint unsigned DEFAULT NULL,
  `oleh_tipe` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `oleh_id` bigint unsigned DEFAULT NULL,
  `oleh_nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terjadi_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_proses_lulusan_id_terjadi_at_index` (`lulusan_id`,`terjadi_at`),
  CONSTRAINT `riwayat_proses_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sumpah_acara` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu` datetime NOT NULL,
  `tempat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pejabat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rohaniawan` json DEFAULT NULL,
  `prodi_ids` json DEFAULT NULL,
  `tahun_lulus` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nomor_naskah` json DEFAULT NULL,
  `rohaniawan_ttd` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sumpah_peserta` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sumpah_acara_id` bigint unsigned NOT NULL,
  `lulusan_id` bigint unsigned NOT NULL,
  `hadir_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sumpah_peserta_sumpah_acara_id_lulusan_id_unique` (`sumpah_acara_id`,`lulusan_id`),
  KEY `sumpah_peserta_lulusan_id_foreign` (`lulusan_id`),
  CONSTRAINT `sumpah_peserta_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sumpah_peserta_sumpah_acara_id_foreign` FOREIGN KEY (`sumpah_acara_id`) REFERENCES `sumpah_acara` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tanda_terima_ijazah` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `cetak_ijazah_id` bigint unsigned DEFAULT NULL,
  `diisi_oleh` enum('lulusan','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cara` enum('loket','wisuda') COLLATE utf8mb4_unicode_ci NOT NULL,
  `diterima_at` datetime NOT NULL,
  `alasan_koreksi_tanggal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penerima` enum('sendiri','wakil') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sendiri',
  `nama_wakil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hubungan_wakil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hp_wakil` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `surat_kuasa_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ktp_wakil_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acara_wisuda` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bukti_wisuda_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dokumen_diterima` json NOT NULL,
  `pemeriksaan_ok` tinyint(1) NOT NULL,
  `ttd_penerima_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttd_petugas_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `petugas_id` bigint unsigned NOT NULL,
  `foto_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_qr` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tanda_terima_ijazah_kode_qr_unique` (`kode_qr`),
  KEY `tanda_terima_ijazah_lulusan_id_foreign` (`lulusan_id`),
  KEY `tanda_terima_ijazah_cetak_ijazah_id_foreign` (`cetak_ijazah_id`),
  KEY `tanda_terima_ijazah_petugas_id_foreign` (`petugas_id`),
  CONSTRAINT `tanda_terima_ijazah_cetak_ijazah_id_foreign` FOREIGN KEY (`cetak_ijazah_id`) REFERENCES `cetak_ijazah` (`id`),
  CONSTRAINT `tanda_terima_ijazah_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tanda_terima_ijazah_petugas_id_foreign` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tracer_import` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_berkas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cakupan_per` date NOT NULL,
  `jumlah_baris` int unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tracer_import_user_id_foreign` (`user_id`),
  CONSTRAINT `tracer_import_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tracer_jawaban` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tracer_import_id` bigint unsigned NOT NULL,
  `lulusan_id` bigint unsigned DEFAULT NULL,
  `cara_cocok` enum('nim','nim_bersih','nama','manual') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perlu_konfirmasi` tinyint(1) NOT NULL DEFAULT '0',
  `nim_mentah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_mentah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prodi_mentah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lulus` date DEFAULT NULL,
  `ada_jawaban` tinyint(1) NOT NULL DEFAULT '0',
  `bekerja` tinyint(1) DEFAULT NULL,
  `jenis_tempat_kerja` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_kerja_pertama` date DEFAULT NULL,
  `negara_kerja` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lanjut_studi` tinyint(1) DEFAULT NULL,
  `wa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tracer_jawaban_tracer_import_id_foreign` (`tracer_import_id`),
  KEY `tracer_jawaban_lulusan_id_foreign` (`lulusan_id`),
  CONSTRAINT `tracer_jawaban_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tracer_jawaban_tracer_import_id_foreign` FOREIGN KEY (`tracer_import_id`) REFERENCES `tracer_import` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nip` varchar(18) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jurusan_id` bigint unsigned DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `wajib_ganti_sandi` tinyint(1) NOT NULL DEFAULT '0',
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_recovery_codes` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_nip_unique` (`nip`),
  KEY `users_jurusan_id_foreign` (`jurusan_id`),
  CONSTRAINT `users_jurusan_id_foreign` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verifikasi_jurusan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `keputusan` enum('setuju','kembalikan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `verifikasi_jurusan_lulusan_id_foreign` (`lulusan_id`),
  KEY `verifikasi_jurusan_user_id_foreign` (`user_id`),
  CONSTRAINT `verifikasi_jurusan_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `verifikasi_jurusan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verifikasi_lulusan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lulusan_id` bigint unsigned NOT NULL,
  `nama_ok` tinyint(1) NOT NULL,
  `nim_ok` tinyint(1) NOT NULL,
  `ttl_ok` tinyint(1) NOT NULL,
  `nik_status` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `koreksi` json DEFAULT NULL,
  `ttd_nama_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ttd_nim_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ttd_ttl_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pernyataan_at` timestamp NOT NULL,
  `kode_verifikasi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lembar_diterima_at` timestamp NULL DEFAULT NULL,
  `lembar_diterima_oleh` bigint unsigned DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `verifikasi_lulusan_kode_verifikasi_unique` (`kode_verifikasi`),
  KEY `verifikasi_lulusan_lulusan_id_foreign` (`lulusan_id`),
  KEY `verifikasi_lulusan_lembar_diterima_oleh_foreign` (`lembar_diterima_oleh`),
  CONSTRAINT `verifikasi_lulusan_lembar_diterima_oleh_foreign` FOREIGN KEY (`lembar_diterima_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `verifikasi_lulusan_lulusan_id_foreign` FOREIGN KEY (`lulusan_id`) REFERENCES `lulusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `klien_integrasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penanggung_jawab` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_awal` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `izin` json NOT NULL,
  `alamat_ip` json DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `kedaluwarsa_at` date DEFAULT NULL,
  `terakhir_dipakai_at` timestamp NULL DEFAULT NULL,
  `dibuat_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `klien_integrasi_nama_unique` (`nama`),
  UNIQUE KEY `klien_integrasi_token_hash_unique` (`token_hash`),
  KEY `klien_integrasi_dibuat_oleh_foreign` (`dibuat_oleh`),
  CONSTRAINT `klien_integrasi_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_integrasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `klien_id` bigint unsigned NOT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_jawaban` smallint unsigned NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terjadi_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `log_integrasi_klien_id_foreign` (`klien_id`),
  KEY `log_integrasi_terjadi_at_index` (`terjadi_at`),
  CONSTRAINT `log_integrasi_klien_id_foreign` FOREIGN KEY (`klien_id`) REFERENCES `klien_integrasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== TABEL KERANGKA KERJA (Laravel, hak akses, log aktivitas) =====

CREATE TABLE `activity_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `log_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `event` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `causer_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `causer_id` bigint unsigned DEFAULT NULL,
  `attribute_changes` json DEFAULT NULL,
  `properties` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `causer` (`causer_type`,`causer_id`),
  KEY `activity_log_log_name_index` (`log_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `passkeys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential` json NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
