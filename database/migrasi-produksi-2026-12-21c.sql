/* =====================================================================
   Migrasi produksi 21 Desember 2026 (bagian ketiga)

   Verifikasi dua langkah untuk akun Super Admin.

   Yang dikerjakan berkas ini:
     1. Kolom baru `users`.`otp_rahasia`
     2. Kolom baru `users`.`otp_dikonfirmasi_pada`
     3. Kolom baru `users`.`otp_pemulihan`
     4. Pencatatan migrasinya di tabel `migrations`

   TIDAK ADA AKUN YANG BERUBAH. Ketiga kolomnya kosong untuk semua orang, dan
   selama kosong tidak ada yang diminta kode saat masuk. Pemasangannya
   dikerjakan tiap Super Admin sendiri dari Panel > Keamanan Akun.

   KENAPA ADA KOLOM "DIKONFIRMASI" TERSENDIRI
   Rahasia yang sudah dibuat tetapi belum pernah diuji dengan kode sungguhan
   BELUM diberlakukan. Kalau ia langsung berlaku, orang yang salah memindai QR
   atau jam ponselnya meleset akan terkunci di luar akunnya sendiri pada
   percobaan masuk berikutnya - dan tidak ada Terminal di server untuk
   membatalkannya.

   KENAPA otp_rahasia BERTIPE TEXT
   Isinya disimpan TERENKRIPSI. Rahasia TOTP yang tersimpan polos membuat
   seluruh lapisan ini sia-sia: siapa pun yang memegang dump basis data bisa
   membuat kode yang sah sendiri, dan password yang bocor jadi cukup untuk
   masuk. Ciphertext-nya sekitar 250 aksara.

   KALAU SUATU SAAT TERKUNCI DI LUAR
   Pakai kode pemulihan di halaman masuk. Kalau kode itu pun hilang, jalankan
   ini di phpMyAdmin - ganti alamat emailnya:

     UPDATE `users` SET `otp_rahasia` = NULL, `otp_dikonfirmasi_pada` = NULL, `otp_pemulihan` = NULL WHERE `email` = 'ganti@dengan.email';

   CATAT PERINTAH ITU SEKARANG. Mencarinya saat sudah terkunci di luar jauh
   lebih sulit daripada menyalinnya hari ini.

   URUTAN
   Berdiri sendiri. Tidak bergantung pada berkas migrasi mana pun.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok dan setiap perintahnya muat dalam satu
   baris, jadi tetap berjalan benar walau ganti barisnya hilang saat disalin.

   Aman dijalankan ulang: setiap perubahan diperiksa dulu sebelum dikerjakan.
   ===================================================================== */

/* 1. Kolom otp_rahasia - kunci bersama dengan aplikasi autentikator. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'otp_rahasia');
SET @sql := IF(@ada = 0, 'ALTER TABLE `users` ADD COLUMN `otp_rahasia` TEXT NULL DEFAULT NULL AFTER `password`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 2. Kolom otp_dikonfirmasi_pada - sudah terbukti bekerja, atau baru setengah
      dipasang. Selama NULL, pemasangannya tidak berlaku. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'otp_dikonfirmasi_pada');
SET @sql := IF(@ada = 0, 'ALTER TABLE `users` ADD COLUMN `otp_dikonfirmasi_pada` TIMESTAMP NULL DEFAULT NULL AFTER `otp_rahasia`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 3. Kolom otp_pemulihan - daftar kode pemulihan dalam bentuk HASH, bukan
      kodenya sendiri. Kode pemulihan yang tersimpan polos sama saja dengan
      password cadangan yang tertulis di sebelah pintu. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'otp_pemulihan');
SET @sql := IF(@ada = 0, 'ALTER TABLE `users` ADD COLUMN `otp_pemulihan` TEXT NULL DEFAULT NULL AFTER `otp_dikonfirmasi_pada`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 4. Catat migrasinya supaya Laravel tidak mencoba menambah kolom yang sudah
      ada kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000003_add_otp_to_users_table' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan tiga baris:

     SHOW COLUMNS FROM `users` WHERE `Field` LIKE 'otp%';

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_21_000003_add_otp_to_users_table';

   Harus menunjukkan 0 - belum ada yang memasang:

     SELECT COUNT(*) AS sudah_pasang FROM `users` WHERE `otp_dikonfirmasi_pada` IS NOT NULL;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   2. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   3. Masuk sebagai Super Admin. Di sidebar akan muncul menu baru
      "Keamanan Akun" dengan tanda seru kuning.

   4. Buka menu itu, tekan "Pasang sekarang", lalu pindai QR-nya dengan
      Google Authenticator di ponsel.

   5. Ketik kode enam digit yang tampil di aplikasi, tekan "Aktifkan".

      SEBELUM LANGKAH INI pemasangannya belum berlaku. Jadi kalau QR-nya
      gagal dipindai atau jam ponsel Anda meleset, tutup saja halamannya -
      Anda tidak akan terkunci di luar.

   6. SIMPAN DELAPAN KODE PEMULIHAN yang muncul sesudahnya. Itu satu-satunya
      kesempatan membacanya, dan itulah jalan masuk Anda kalau ponselnya
      hilang. Jangan simpan di ponsel yang sama dengan aplikasinya.

   7. Keluar, lalu masuk lagi untuk memastikan alurnya bekerja - SEBELUM
      Super Admin lain ikut memasangnya.

   Tiap Super Admin memasangnya sendiri-sendiri. Satu akun yang memasang
   tidak memengaruhi akun lain.
   ===================================================================== */
