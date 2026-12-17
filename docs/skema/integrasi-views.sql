-- PANADA: view baca-saja untuk aplikasi lain (RANCANGAN, belum dipasang di produksi).
-- Tidak memuat NIK, PIN, tanggal lahir, email, dan nomor WhatsApp. Tiga yang pertama tersimpan terenkripsi
-- dengan APP_KEY PANADA, jadi tidak bisa dibaca lewat SQL; aplikasi yang berhak mengambilnya lewat API.
-- Kunci penghubung: nim (lulusan) dan kode_prodi + kelas (prodi). Kolom id internal sengaja tidak dibuka.

CREATE OR REPLACE VIEW v_integrasi_prodi AS
SELECT (SELECT kode_pt FROM perguruan_tinggi ORDER BY id LIMIT 1) AS kode_pt,
       p.kode_prodi, p.kelas, p.jenjang, p.nama_resmi AS prodi, p.nama_singkat AS prodi_singkat,
       p.gelar, j.nama AS jurusan, op.singkatan AS organisasi_profesi, p.updated_at AS diperbarui_at
FROM prodi p
JOIN jurusan j ON j.id = p.jurusan_id
LEFT JOIN organisasi_profesi op ON op.id = p.organisasi_profesi_id;

CREATE OR REPLACE VIEW v_integrasi_lulusan AS
SELECT l.nim, l.nama, l.jk,
       (SELECT kode_pt FROM perguruan_tinggi ORDER BY id LIMIT 1) AS kode_pt,
       p.kode_prodi, p.kelas, p.jenjang, p.nama_resmi AS prodi, j.nama AS jurusan, p.gelar,
       l.ipk, l.predikat, l.judul_tugas_akhir,
       g.nama AS gelombang, g.tahun_akademik, g.nomor_sk, g.tanggal_sk, g.tanggal_lulus, g.tanggal_ijazah, g.tanggal_wisuda,
       l.tahap AS tahap_kode,
       ELT(l.tahap + 1, 'Diimpor', 'DraftDibuka', 'DikirimLulusan', 'DisetujuiJurusan', 'SiapCetak',
           'Tercetak', 'ProsesTtdKajur', 'ProsesTtdDirektur', 'SiapDiambil', 'Diterima') AS tahap,
       l.pin_hash IS NOT NULL AS ada_pin, l.nik_hash IS NOT NULL AS ada_nik,
       (SELECT MAX(t.diterima_at) FROM tanda_terima_ijazah t WHERE t.lulusan_id = l.id) AS diterima_at,
       l.updated_at AS diperbarui_at
FROM lulusan l
JOIN prodi p ON p.id = l.prodi_id
JOIN jurusan j ON j.id = p.jurusan_id
JOIN gelombang_yudisium g ON g.id = l.gelombang_id;

-- Jawaban tracer yang sudah cocok ke lulusan dan tidak menunggu konfirmasi; satu lulusan = jawaban terakhir.
CREATE OR REPLACE VIEW v_integrasi_tracer AS
SELECT l.nim, t.tanggal_lulus, t.ada_jawaban, t.bekerja, t.jenis_tempat_kerja, t.tgl_kerja_pertama,
       t.negara_kerja, t.lanjut_studi, i.cakupan_per, t.updated_at AS diperbarui_at
FROM tracer_jawaban t
JOIN lulusan l ON l.id = t.lulusan_id
JOIN tracer_import i ON i.id = t.tracer_import_id
WHERE t.perlu_konfirmasi = 0
  AND t.id = (SELECT MAX(x.id) FROM tracer_jawaban x WHERE x.lulusan_id = t.lulusan_id AND x.perlu_konfirmasi = 0);

-- Akun baca-saja untuk aplikasi lain (ganti nama, alamat, dan kata sandi; satu akun per aplikasi):
-- CREATE USER 'nama_aplikasi'@'alamat_ip' IDENTIFIED BY '...' REQUIRE SSL;
-- GRANT SELECT ON panada.v_integrasi_prodi   TO 'nama_aplikasi'@'alamat_ip';
-- GRANT SELECT ON panada.v_integrasi_lulusan TO 'nama_aplikasi'@'alamat_ip';
-- GRANT SELECT ON panada.v_integrasi_tracer  TO 'nama_aplikasi'@'alamat_ip';
