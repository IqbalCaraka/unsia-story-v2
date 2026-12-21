/* =====================================================================
   PERBAIKAN untuk migrasi-produksi-2026-12-21d.sql

   Dipakai HANYA kalau berkas 21d sudah terlanjur dijalankan dalam versi
   lamanya - yang memakai kode pendaftaran bersama, bukan daftar putih nomor.

   GEJALANYA
   Halaman Panel > Notifikasi Telegram terbuka, tetapi menekan "Daftarkan"
   menghasilkan galat 500. Sebabnya tabel `telegram_penerima` versi lama tidak
   punya kolom `nomor`, dan kolom `chat_id`-nya masih NOT NULL.

   CARA MEMASTIKAN SEBELUM MENJALANKAN
   Jalankan ini lebih dulu:

     SHOW COLUMNS FROM `telegram_penerima`;

   Kalau SUDAH ada baris bernama `nomor`, berkas ini TIDAK PERLU dijalankan -
   galatnya berasal dari hal lain. Periksa storage/logs/laravel.log.

   APA YANG DIKERJAKAN
   Kedua tabelnya dibuang lalu dibuat ulang dengan bentuk yang benar.

   YANG HILANG: isi kedua tabel itu saja. Pada versi lama belum ada nomor yang
   bisa didaftarkan sama sekali, jadi isinya paling banyak beberapa chat yang
   pernah mendaftar lewat perintah /daftar - dan perintah itu sudah tidak ada
   lagi di kodenya, jadi baris tersebut memang tidak terpakai.

   TIDAK ADA TABEL LAIN YANG DISENTUH. `callback_requests` beserta seluruh
   isinya aman - yang dibuang hanya catatan salinan pesan Telegram-nya.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok dan setiap perintahnya muat dalam satu
   baris, jadi tetap berjalan benar walau ganti barisnya hilang saat disalin.

   Aman dijalankan ulang.
   ===================================================================== */

/* 1. Dibuang berurutan: tabel salinan pesan lebih dulu, sebab ia memegang
      kunci asing ke callback_requests dan harus lepas sebelum tabel
      penerimanya ikut dibuang. */
DROP TABLE IF EXISTS `telegram_pesan_callback`;
DROP TABLE IF EXISTS `telegram_penerima`;

/* 2. Daftar putih nomor penerima - bentuk yang benar.
      `nomor` yang jadi identitasnya, dalam bentuk baku (6281...).
      `chat_id` NULL sampai orangnya mengonfirmasi lewat tombol di bot. */
CREATE TABLE `telegram_penerima` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `nomor` varchar(20) NOT NULL, `nama` varchar(100) DEFAULT NULL, `username` varchar(100) DEFAULT NULL, `chat_id` varchar(32) DEFAULT NULL, `aktif` tinyint(1) NOT NULL DEFAULT 1, `terakhir_kirim_pada` timestamp NULL DEFAULT NULL, `galat_terakhir` text DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_penerima_nomor_unique` (`nomor`), UNIQUE KEY `telegram_penerima_chat_id_unique` (`chat_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 3. Catatan salinan pesan terkirim. */
CREATE TABLE `telegram_pesan_callback` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `callback_request_id` bigint(20) UNSIGNED NOT NULL, `chat_id` varchar(32) NOT NULL, `message_id` bigint(20) UNSIGNED NOT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_pesan_unik` (`callback_request_id`,`chat_id`), CONSTRAINT `telegram_pesan_callback_callback_request_id_foreign` FOREIGN KEY (`callback_request_id`) REFERENCES `callback_requests` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 4. Pencatatan migrasinya - disisipkan kalau belum ada. Pada kasus ini
      biasanya sudah ada dari menjalankan 21d versi lama, dan itu tidak apa:
      nama migrasinya sama, dan yang dicatat memang tabel yang sama. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000004_create_telegram_tables' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN

   Harus memunculkan baris `nomor`, dan baris `chat_id` dengan Null = YES:

     SHOW COLUMNS FROM `telegram_penerima`;

   Sesudah itu buka Panel > Notifikasi Telegram, daftarkan nomornya lagi.
   Kalau masih 500, galatnya bukan dari sini - baca baris paling bawah
   storage/logs/laravel.log lewat cPanel File Manager.
   ===================================================================== */
