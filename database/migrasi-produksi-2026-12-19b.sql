/* =====================================================================
   Migrasi produksi 19 Desember 2026 (bagian kedua)

   Status ketiga pada permintaan callback: nomor WhatsApp tidak ditemukan.

   Yang dikerjakan berkas ini:
     1. Menambah nilai 'wa_not_found' pada enum `callback_requests`.`status`
     2. Pencatatan migrasinya di tabel `migrations`

   KENAPA NILAI INI ADA
   Sebelumnya statusnya hanya 'pending' dan 'contacted', dan itu memaksa
   admin memilih di antara dua kebohongan untuk nomor yang ternyata tidak
   terdaftar di WhatsApp: menandainya terhubungi padahal tidak pernah
   tersambung, atau membiarkannya menggantung selamanya sehingga daftar
   kerja tidak pernah habis dan orang yang sama dicoba berulang kali.

   Keduanya merusak angka yang justru paling sering dibaca - persentase
   terhubungi. Yang pertama menaikkannya tanpa dasar, yang kedua menahannya
   di bawah tanpa sebab yang bisa diperbaiki.

   TIDAK ADA BARIS YANG BERUBAH. Nilai lama tetap sah, dan tidak ada data
   yang dipindahkan ke status baru - penandaannya dikerjakan admin satu per
   satu dari panel.

   URUTAN
   Berdiri sendiri. Tidak bergantung pada berkas migrasi mana pun.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
        Jangan dilewati: kalau yang terpilih masih information_schema atau
        belum ada yang terpilih, tabelnya tidak akan ditemukan.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan kedua pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok, bukan tanda hubung ganda, dan setiap
   perintahnya muat dalam satu baris. Jadi ia tetap berjalan benar walau
   ganti barisnya hilang saat disalin - keadaan yang membuat berkas migrasi
   sebelumnya tampak berhasil padahal seluruh isinya terbaca sebagai
   komentar dan tidak mengerjakan apa pun.

   Aman dijalankan ulang: perubahannya diperiksa dulu sebelum dikerjakan.
   ===================================================================== */

/* 1. Tambah nilai enum. Keberadaannya diperiksa dari COLUMN_TYPE, sebab
      MySQL tidak punya cara menambah satu nilai enum tanpa menulis ulang
      seluruh daftarnya. Kalau nilainya sudah ada, yang dijalankan adalah
      DO 0 - perintah sah yang tidak mengerjakan apa pun. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'callback_requests' AND COLUMN_NAME = 'status' AND COLUMN_TYPE LIKE '%wa_not_found%');
SET @sql := IF(@ada = 0, 'ALTER TABLE `callback_requests` MODIFY COLUMN `status` ENUM(''pending'',''contacted'',''wa_not_found'') NOT NULL DEFAULT ''pending''', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 2. Catat migrasinya supaya Laravel tidak mencoba mengubah kolom yang
      sudah benar kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_19_000002_add_wa_not_found_status_to_callback_requests' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya
   menampilkan hasil perintah terakhir.
   =====================================================================

   Harus menunjukkan enum('pending','contacted','wa_not_found'):

     SHOW COLUMNS FROM `callback_requests` LIKE 'status';

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_19_000002_add_wa_not_found_status_to_callback_requests';

   Sekadar memastikan tidak ada data yang bergeser - angka 'wa_not_found'
   harus 0 sebelum ada yang ditandai dari panel:

     SELECT `status`, COUNT(*) AS jumlah FROM `callback_requests` GROUP BY `status`;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   2. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   3. Buka Panel > Callback.

      YANG BERUBAH DI TAMPILAN: panel ini kini membuka tab "Belum
      ditindaklanjuti", bukan "Semua". Daftar yang tampak jauh lebih
      pendek dari biasanya BUKAN data yang hilang - tekan tab "Semua"
      untuk melihat seluruhnya.

      Tombol baru bergambar orang dicoret menandai nomor yang tidak
      ditemukan di WhatsApp. Angka persentase terhubungi tidak lagi
      menghitungnya sebagai kegagalan.
   ===================================================================== */
