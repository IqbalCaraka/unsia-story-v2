/* =====================================================================
   Migrasi produksi 26 Desember 2026

   Pencatatan ASAL KUNJUNGAN - dari iklan mana seorang prospek datang.

   Yang dikerjakan berkas ini:
     1. Kolom `asal_kunjungan` pada `callback_requests`
     2. Kolom `asal_kunjungan` pada `rpl_leads`
     3. Pencatatan migrasinya di tabel `migrations`

   TIDAK ADA DATA YANG DISENTUH. Kedua perintahnya hanya MENAMBAH kolom;
   tidak ada UPDATE, tidak ada DELETE, tidak ada DROP. Seluruh baris prospek
   yang sudah ada tetap utuh, hanya bertambah satu kolom yang kosong.

   KENAPA KOSONG UNTUK BARIS LAMA, DAN KENAPA ITU BENAR
   Baris yang masuk sebelum hari ini memang tidak pernah dicatat asalnya.
   Mengisinya dengan "langsung" akan membuat laporan iklan memulai hidupnya
   dengan ratusan baris yang mengaku bukan dari iklan - padahal yang benar
   adalah "tidak diketahui". NULL mengatakan itu dengan jujur.

   KENAPA NAMANYA BUKAN `sumber`
   Tabel `rpl_leads` SUDAH punya kolom `sumber`, dan artinya berbeda sama
   sekali: formulir mana yang menghasilkan baris itu - "RPL Konversi" atau
   "Tes Minat Bakat". Kolom baru ini menyebut IKLAN yang membawa orangnya ke
   situs. Keduanya ada bersamaan di satu tabel dan keduanya berguna; memberi
   nama yang sama hanya akan menyesatkan siapa pun yang membacanya nanti.

   BUKAN DATA PRIBADI, JADI TIDAK DIENKRIPSI
   Isinya label kampanye ("unsia.my.id_reg") atau nama host perujuk
   ("rujukan:instagram.com"). Penanda klik seperti fbclid SENGAJA tidak
   disimpan nilainya - hanya platformnya ("meta") - sebab fbclid bisa
   ditelusuri kembali ke satu klik tertentu. Jadi kolom ini berbeda dari
   nomor telepon dan email di tabel yang sama, yang memang terenkripsi.

   AMAN DIJALANKAN ULANG? TIDAK SEPENUHNYA.
   MySQL tidak punya "ADD COLUMN IF NOT EXISTS". Kalau berkas ini dijalankan
   dua kali, perintah kedua berbalas galat "Duplicate column name" - dan itu
   TIDAK merusak apa pun, hanya pesan merah. Abaikan saja; kolomnya sudah ada
   sejak jalan yang pertama.

   URUTAN
   Bergantung pada `callback_requests` dan `rpl_leads` yang sudah ada sejak
   lama. Tidak bergantung pada berkas migrasi mana pun yang belum dijalankan.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok dan setiap perintahnya muat dalam satu
   baris, jadi tetap berjalan benar walau ganti barisnya hilang saat disalin.
   ===================================================================== */

/* 1. Permintaan callback dari /minta-dihubungi dan formulir beranda.
      Ditaruh sesudah `status` supaya urutannya mengikuti berkas migrasi
      Laravel - bukan keharusan, tetapi memudahkan membandingkan keduanya. */
ALTER TABLE `callback_requests` ADD COLUMN `asal_kunjungan` varchar(100) DEFAULT NULL AFTER `status`;

/* 2. Prospek dari Konversi Mata Kuliah dan Tes Minat Bakat.
      Sesudah `sumber`, supaya kedua kolom yang mudah tertukar itu berdampingan
      dan perbedaannya terlihat saat dibaca. */
ALTER TABLE `rpl_leads` ADD COLUMN `asal_kunjungan` varchar(100) DEFAULT NULL AFTER `sumber`;

/* 3. Catat migrasinya supaya Laravel tidak mencoba menambah kolom yang sudah
      ada kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_26_000001_add_asal_kunjungan_to_prospek_tables' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan satu baris `asal_kunjungan` dengan Null = YES:

     SHOW COLUMNS FROM `callback_requests` LIKE 'asal_kunjungan';

   Begitu juga di tabel yang satunya. Di sini harus terlihat DUA kolom
   berbeda - `sumber` DAN `asal_kunjungan`:

     SHOW COLUMNS FROM `rpl_leads` LIKE '%sumber%';
     SHOW COLUMNS FROM `rpl_leads` LIKE 'asal_kunjungan';

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_26_000001_add_asal_kunjungan_to_prospek_tables';

   Jumlah prospeknya harus SAMA PERSIS seperti sebelum berkas ini dijalankan:

     SELECT COUNT(*) AS jumlah_callback FROM `callback_requests`;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   2. Hapus lewat cPanel File Manager:

        bootstrap/cache/config.php       (WAJIB)
        bootstrap/cache/routes-v7.php    (WAJIB)
        storage/framework/views/*.php    (semua berkas di dalamnya)

   3. Uji dari ponsel atau mode penyamaran:

        a. Buka https://unsia.my.id/?ref=uji-pemasangan
        b. Klik ke halaman lain, mis. FAQ
        c. Buka Minta Dihubungi, isi dan kirim
        d. Panel > Permintaan Callback - di bawah namanya harus tertulis
           "uji-pemasangan"

      Langkah (b) bukan basa-basi. Justru itu yang membuktikan labelnya
      bertahan setelah parameternya hilang dari alamat - dan itulah keadaan
      yang sebenarnya terjadi pada setiap pengunjung.

      Hapus baris ujinya lewat panel setelah selesai.

   =====================================================================
   MEMASANG REF DI IKLAN META

   Di setiap Ad: scroll ke URL parameters > Build a URL parameter, isi
   sesuai iklannya:

     Ad-Reg    ->  ref=unsia.my.id_reg
     Ad-Konv   ->  ref=unsia.my.id_konv
     Ad-Tubel  ->  ref=unsia.tubel

   DIPASANG DI "URL PARAMETERS", BUKAN DI DALAM TAUTAN POST-NYA. Saat posting
   iklan diganti, Website URL milik post yang baru menimpa yang lama - ref yang
   ditulis langsung di dalam tautan post ikut hilang bersamaan, diam-diam, dan
   iklan itu berhenti terlacak tanpa ada yang terlihat berubah. URL parameters
   tersimpan terpisah dari post, jadi ia selamat.

   Nilainya bebas - apa pun yang diisi di sana akan muncul apa adanya di
   panel. Yang penting ia BERBEDA untuk setiap Ad; kalau sama, laporannya
   tidak bisa memisahkan iklan mana yang bekerja.

   utm_source dan utm_campaign juga dikenali kalau suatu saat dipakai, dan
   fbclid dari Meta tercatat sebagai "meta" walau tidak ada parameter lain
   sama sekali.
   ===================================================================== */
