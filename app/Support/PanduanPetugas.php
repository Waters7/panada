<?php

namespace App\Support;

use App\Models\User;

/**
 * Panduan langkah demi langkah untuk petugas: pilih proses, lalu panel menuntun sambil menyorot bagian yang dimaksud.
 * Panel: resources/views/partials/panduan-petugas.blade.php, perilaku: resources/js/panduan.js.
 *
 * Langkah: rute = halaman langkah itu; buka = halaman yang dibuka bila petugas berada di tempat lain (bawaan: rute);
 * tunjuk = nilai atribut data-panduan yang disorot (null = tanpa sorotan); tiada = keterangan bila bagian itu sedang tidak tampil.
 */
class PanduanPetugas
{
    /** kunci => [judul, keterangan, hak akses, langkah] */
    public const DAFTAR = [
        'draft' => ['Verifikasi draft', 'Memeriksa kiriman lulusan sampai disetujui atau dikembalikan.', 'verifikasi.kelola', [
            ['rute' => 'admin.verifikasi', 'tunjuk' => 'draft-status', 'judul' => 'Pilih Menunggu verifikasi',
                'isi' => 'Di sini berkumpul lulusan yang sudah mengirim draft dan menunggu Anda periksa. Angkanya jumlah lulusan.'],
            ['rute' => 'admin.verifikasi', 'tunjuk' => 'draft-cari', 'judul' => 'Cari lulusannya',
                'isi' => 'Ketik nama atau NIM, atau saring per gelombang dan program studi. Bila lembar cetaknya ada di tangan Anda, kode PND di lembar itu bisa diketik di kotak Kode verifikasi.'],
            ['rute' => 'admin.verifikasi', 'tunjuk' => 'draft-buka', 'judul' => 'Tekan Verifikasi',
                'isi' => 'Buka satu lulusan. Panduan berlanjut di halaman lulusan itu.',
                'tiada' => 'Belum ada lulusan yang menunggu pada pilihan ini. Ganti saringan, atau tunggu lulusan mengirim draft.'],
            ['rute' => 'admin.lulusan', 'buka' => 'admin.verifikasi', 'tunjuk' => 'draft-hasil', 'judul' => 'Periksa jawaban lulusan',
                'isi' => 'Lihat setiap bagian: Sesuai atau Tidak sesuai. Bila tidak sesuai, buka Lihat bukti dan cocokkan dengan KTP.'],
            ['rute' => 'admin.lulusan', 'buka' => 'admin.verifikasi', 'tunjuk' => 'draft-koreksi', 'judul' => 'Perbaiki data bila perlu',
                'isi' => 'Bila koreksi lulusan benar, tekan Koreksi data, ubah, lalu Simpan koreksi. Bila semua sudah sesuai, lewati langkah ini.'],
            ['rute' => 'admin.lulusan', 'buka' => 'admin.verifikasi', 'tunjuk' => 'draft-lembar', 'judul' => 'Tandai lembar cetak diterima',
                'isi' => 'Cocokkan kode pada lembar yang diserahkan lulusan dengan kode di halaman ini, lalu tekan tombolnya. Tombol Setujui baru aktif setelah ini.',
                'tiada' => 'Tombolnya tidak tampil: lembar sudah ditandai diterima, atau lulusan ini tidak sedang menunggu verifikasi.'],
            ['rute' => 'admin.lulusan', 'buka' => 'admin.verifikasi', 'tunjuk' => 'draft-putusan', 'judul' => 'Setujui atau kembalikan',
                'isi' => 'Tekan Setujui bila semua benar. Bila ada yang salah, tulis catatan lalu tekan Kembalikan untuk perbaikan; lulusan menerima pemberitahuan.',
                'tiada' => 'Lulusan ini tidak sedang menunggu keputusan. Lihat tahapnya di kanan atas.'],
            ['rute' => 'admin.lulusan', 'buka' => 'admin.verifikasi', 'tunjuk' => 'draft-lengkap', 'judul' => 'Lihat yang masih kurang',
                'isi' => 'Kartu ini menyebut apa saja yang belum lengkap sebelum ijazah bisa dicetak, misalnya PIN. PIN diisi di kartu di bawahnya.'],
        ]],
        'pin' => ['Isi PIN ijazah', 'Mengisi PIN banyak lulusan sekaligus.', 'pin.isi', [
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-pengingat', 'judul' => 'Lihat gelombang yang belum lengkap',
                'isi' => 'Kartu ini menyebut berapa lulusan yang belum punya PIN di setiap gelombang. Dahulukan yang bertanda Periode sebelumnya.',
                'tiada' => 'Tidak ada pengingat: semua lulusan yang ijazahnya belum dicetak sudah punya PIN.'],
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-saring', 'judul' => 'Pilih gelombang dan program studi',
                'isi' => 'Isi per program studi supaya mudah dicocokkan dengan daftar PIN Anda.'],
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-tempel', 'judul' => 'Tempel dari Excel bila ada',
                'isi' => 'Buka bagian ini, salin dua kolom dari Excel (NIM lalu PIN), lalu tekan Masukkan ke tabel. PIN belum tersimpan sampai Anda menekan Simpan semua. Bila mengetik sendiri, lewati langkah ini.'],
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-tabel', 'judul' => 'Ketik atau periksa PIN',
                'isi' => 'PIN 21 digit. Awal PIN yang benar tertulis di bawah nama program studi setiap lulusan. Baris yang PIN-nya belum ada boleh dikosongkan.'],
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-simpan', 'judul' => 'Tekan Simpan semua',
                'isi' => 'PIN yang benar langsung tersimpan dan lulusannya hilang dari daftar ini. Yang salah tetap tampil.'],
            ['rute' => 'admin.isi-pin', 'tunjuk' => 'pin-hasil', 'judul' => 'Baca hasilnya',
                'isi' => 'Bila ada yang belum tersimpan, alasannya tertulis di bawah isian PIN-nya. Perbaiki, lalu simpan lagi. PIN yang telanjur salah simpan bisa diganti di halaman lulusan sebelum ijazahnya dicetak.',
                'tiada' => 'Hasilnya tampil di sini setelah Simpan semua ditekan.'],
        ]],
        'cetak' => ['Cetak ijazah', 'Dari halaman uji sampai ijazah tercetak di blanko.', 'ijazah.cetak', [
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-uji', 'judul' => 'Cetak halaman uji dulu',
                'isi' => 'Cetak halaman uji di kertas biasa, lalu tempelkan di belakang blanko dan lihat ke arah cahaya. Lanjutkan bila posisinya sudah pas.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-status', 'judul' => 'Pilih Siap cetak',
                'isi' => 'Hanya lulusan yang disetujui jurusan dan datanya lengkap yang masuk Siap cetak. Tekan Belum lengkap untuk melihat apa yang kurang.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-saring', 'judul' => 'Pilih gelombang dan program studi',
                'isi' => 'Cetak per program studi supaya urutan blanko mudah dicocokkan.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-pilih', 'judul' => 'Centang yang akan dicetak',
                'isi' => 'Centang kotak paling atas untuk memilih semua, atau pilih satu per satu. Untuk percobaan pertama, pilih satu lulusan saja.',
                'tiada' => 'Daftar ini tidak bisa dicentang. Pilih Siap cetak di bagian atas.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-tombol', 'judul' => 'Tekan Cetak ijazah terpilih',
                'isi' => 'Pastikan blanko sudah siap. Setelah Anda setuju, lulusan terpilih langsung dicatat Tercetak dan PDF terbuka di tab baru.',
                'tiada' => 'Tombol cetak belum tampil. Pilih Siap cetak di bagian atas.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => null, 'judul' => 'Atur jendela cetak',
                'isi' => 'Di tab PDF, pilih kertas A4, arah lanskap, dan skala 100% (ukuran sebenarnya). Jangan pakai "Sesuaikan ke halaman", karena posisi tulisan akan bergeser.'],
            ['rute' => 'admin.cetak-ijazah', 'tunjuk' => 'cetak-status', 'judul' => 'Bila hasilnya salah',
                'isi' => 'Pilih Sudah dicetak, centang lulusannya, pilih alasan, lalu cetak ulang. Bila datanya yang salah, perbaiki dulu di halaman lulusan.'],
            ['rute' => 'admin.status', 'tunjuk' => 'status-tahap', 'hak' => 'tahap.ubah', 'judul' => 'Majukan tahapnya',
                'isi' => 'Setelah ditandatangani, centang lulusannya, pilih tahap berikutnya, lalu tekan Terapkan ke terpilih. Pada tahap Siap diambil, lulusan otomatis menerima pemberitahuan.'],
        ]],
        'terima' => ['Tanda terima di loket', 'Menyerahkan ijazah kepada satu lulusan atau wakilnya.', 'tanda_terima.kelola', [
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-nim', 'judul' => 'Muat data lulusan',
                'isi' => 'Ketik atau pilih NIM, lalu tekan Muat data. Yang muncul sebagai pilihan adalah ijazah berstatus Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-data', 'judul' => 'Cocokkan dengan identitasnya',
                'isi' => 'Cocokkan nama dan NIM dengan KTP pengambil, dan nomor ijazah dengan ijazah yang akan diserahkan.',
                'tiada' => 'Muat dulu data lulusan di bagian NIM.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-qr', 'judul' => 'Lulusan bisa mengisi di HP',
                'isi' => 'Minta lulusan memindai QR ini untuk mengisi penerima dan tanda tangan. Setelah selesai, tekan lagi Muat data supaya isiannya tampil. Bila mengisi di layar petugas, lewati langkah ini.',
                'tiada' => 'QR tampil setelah data lulusan dimuat, selama ijazahnya belum diterima.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-cara', 'judul' => 'Pilih cara penyerahan',
                'isi' => 'Untuk pengambilan di kampus, biarkan Di loket akademik. Pilih Diberikan saat wisuda hanya bila ijazahnya memang sudah diserahkan di acara wisuda.',
                'tiada' => 'Formulirnya belum tampil. Muat dulu data lulusan yang ijazahnya Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-waktu', 'judul' => 'Periksa tanggal dan jam',
                'isi' => 'Sudah terisi waktu sekarang. Bila penyerahannya dicatat menyusul, ubah waktunya dan tulis alasannya.',
                'tiada' => 'Formulirnya belum tampil. Muat dulu data lulusan yang ijazahnya Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-penerima', 'judul' => 'Siapa yang mengambil',
                'isi' => 'Pilih Sendiri atau Diwakilkan. Wakil wajib membawa surat kuasa bermeterai dan KTP; keduanya diunggah di sini.',
                'tiada' => 'Bagian ini tidak tampil bila lulusan sudah mengisinya dari HP, caranya Diberikan saat wisuda, atau data lulusan belum dimuat.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-dokumen', 'judul' => 'Centang dokumen yang diserahkan',
                'isi' => 'Centang hanya yang benar-benar diserahkan. Setelah penerima memeriksa ijazahnya, centang juga pernyataan di bawahnya.',
                'tiada' => 'Formulirnya belum tampil. Muat dulu data lulusan yang ijazahnya Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-ttd', 'judul' => 'Minta tanda tangan',
                'isi' => 'Penerima dan petugas menandatangani di kotak ini. Tekan Ulangi bila keliru. Bila penerima sudah tanda tangan di HP, tinggal petugas.',
                'tiada' => 'Formulirnya belum tampil. Muat dulu data lulusan yang ijazahnya Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-simpan', 'judul' => 'Simpan tanda terima',
                'isi' => 'Periksa sekali lagi, lalu tekan tombol ini. Tahapnya menjadi Diterima, dan PDF dikirim ke email lulusan bila emailnya tercatat.',
                'tiada' => 'Formulirnya belum tampil. Muat dulu data lulusan yang ijazahnya Siap diambil.'],
            ['rute' => 'admin.tanda-terima', 'tunjuk' => 'terima-selesai', 'judul' => 'Buka PDF tanda terima',
                'isi' => 'Setelah tersimpan, kartu bertanda Diterima tampil di sini. Buka PDF-nya bila perlu dicetak, lalu muat NIM berikutnya.',
                'tiada' => 'Tampil setelah tanda terima disimpan. Bila ada isian bertanda merah, perbaiki lalu simpan lagi.'],
        ]],
        'wisuda' => ['Tanda terima wisuda massal', 'Mencatat ijazah yang sudah diserahkan saat wisuda sekaligus.', 'tanda_terima.kelola', [
            ['rute' => 'admin.tanda-terima.massal', 'tunjuk' => 'massal-saring', 'judul' => 'Pilih gelombang',
                'isi' => 'Pilih gelombang wisudanya, dan program studi bila daftar terimanya per program studi.'],
            ['rute' => 'admin.tanda-terima.massal', 'tunjuk' => 'massal-daftar', 'judul' => 'Centang yang sudah menerima',
                'isi' => 'Semua sudah tercentang. Cocokkan dengan daftar terima bertanda tangan, lalu hapus centang lulusan yang tidak hadir atau belum menerima.',
                'tiada' => 'Belum ada ijazah berstatus Siap diambil pada pilihan ini. Ganti gelombangnya, atau lihat alasannya di daftar Belum bisa dicatat.'],
            ['rute' => 'admin.tanda-terima.massal', 'tunjuk' => 'massal-bukti', 'judul' => 'Isi acara dan unggah buktinya',
                'isi' => 'Isi tanggal dan jam penyerahan, lalu unggah daftar terima wisuda yang ditandatangani lulusan. Periksa juga dokumen yang diserahkan.',
                'tiada' => 'Belum ada ijazah berstatus Siap diambil pada pilihan ini. Ganti gelombangnya, atau lihat alasannya di daftar Belum bisa dicatat.'],
            ['rute' => 'admin.tanda-terima.massal', 'tunjuk' => 'massal-catat', 'judul' => 'Tanda tangani, lalu catat',
                'isi' => 'Tanda tangan petugas dipakai untuk semua tanda terima ini. Periksa jumlah di tombol sebelum menekannya: semua yang tercentang menjadi Diterima. Tekan Lanjut setelah tercatat.',
                'tiada' => 'Belum ada ijazah berstatus Siap diambil pada pilihan ini. Ganti gelombangnya, atau lihat alasannya di daftar Belum bisa dicatat.'],
            ['rute' => 'admin.monitoring-tanda-terima', 'tunjuk' => 'pantau-terima', 'hak' => 'status.lihat', 'judul' => 'Periksa siapa yang belum',
                'isi' => 'Di sini terlihat jumlah yang sudah dan belum tanda tangan per gelombang. Lulusan yang belum menerima dilayani di loket.',
                'tiada' => 'Belum ada lulusan untuk dipantau.'],
        ]],
        'sumpah' => ['Setting sumpah profesi', 'Mengatur format naskah satu gelombang sampai siap dicetak.', 'sumpah.kelola', [
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-gelombang', 'judul' => 'Pilih gelombangnya',
                'isi' => 'Setiap gelombang punya format sendiri. Mengubah yang ini tidak mengubah naskah tahun atau tahap lain.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-salin', 'judul' => 'Salin dari gelombang lain',
                'isi' => 'Untuk gelombang baru, salin dulu format yang paling mirip, lalu ganti nama yang berbeda. Lewati bila formatnya sudah diisi.',
                'tiada' => 'Belum ada gelombang lain yang bisa disalin. Isi langsung di langkah berikutnya.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-direktur', 'judul' => 'Periksa direktur',
                'isi' => 'Nama dan NIP diambil dari Data Master. Unggah gambar tanda tangannya bila masih bertanda belum ada.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-surat', 'judul' => 'Isi tanggal dan nomor surat',
                'isi' => 'Kosongkan tanggal bila sama dengan yudisium. Nomor surat dibedakan per agama; cukup ketik nomornya, misalnya 3752. Bila nomornya belum terbit, kosongkan dulu.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-rohaniwan', 'judul' => 'Isi rohaniwan',
                'isi' => 'Tulis nama rohaniwan setiap agama beserta gelarnya, lalu unggah tanda tangannya.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-op', 'judul' => 'Isi organisasi profesi',
                'isi' => 'Periksa nama organisasi dan wakilnya. Bila nama wakil diganti, tanda tangan lama dilepas dan perlu diunggah lagi.'],
            ['rute' => 'admin.sumpah.pengaturan', 'tunjuk' => 'sumpah-simpan', 'judul' => 'Simpan format',
                'isi' => 'Tekan tombol Simpan ini dulu, baru Lanjut. Lanjut membuka halaman lain, sehingga isian yang belum disimpan akan hilang.'],
            ['rute' => 'admin.sumpah', 'tunjuk' => 'sumpah-saring', 'judul' => 'Pilih alumni yang dicetak',
                'isi' => 'Pilih tahun dan gelombang yang sama, lalu saring program studi atau agama bila perlu. Kolom Status naskah menyebut alasan bila belum bisa dicetak.'],
            ['rute' => 'admin.sumpah', 'tunjuk' => 'sumpah-cetak', 'judul' => 'Cetak draf, lalu naskah',
                'isi' => 'Cetak draf untuk diperiksa: bertanda DRAF dan nomor suratnya kosong. Bila sudah benar, cetak naskah di kertas 8,5 × 13 inci.',
                'tiada' => 'Belum ada gelombang pada pilihan ini.'],
        ]],
    ];

    /** @return list<array{kunci: string, judul: string, ket: string, langkah: list<array>}> panduan yang boleh dijalankan petugas ini */
    public static function untuk(?User $u): array
    {
        return collect(self::DAFTAR)
            ->filter(fn ($p) => $u?->can($p[2]))
            ->map(fn ($p, $kunci) => ['kunci' => $kunci, 'judul' => $p[0], 'ket' => $p[1], 'langkah' => collect($p[3])
                ->filter(fn ($l) => ! isset($l['hak']) || $u->can($l['hak']))
                ->map(fn ($l) => [
                    'rute' => $l['rute'],
                    'url' => route($l['buka'] ?? $l['rute']),
                    'lewat' => isset($l['buka']),   // halaman per lulusan: dibuka lewat daftarnya
                    'tunjuk' => $l['tunjuk'],
                    'judul' => $l['judul'],
                    'isi' => $l['isi'],
                    'tiada' => $l['tiada'] ?? null,
                ])->values()->all()])
            ->values()->all();
    }
}
