/* =====================================================================
   Migrasi produksi 20 Desember 2026

   Kalender akademik, menempel pada tahun ajarnya sendiri.

   Yang dikerjakan berkas ini:
     1. Kolom baru `tahun_ajar`.`kalender`
     2. Kolom baru `tahun_ajar`.`kalender_aktif`
     3. Pencatatan migrasinya di tabel `migrations`

   KENAPA DI TABEL INI, BUKAN TABEL BARU
   Tabel `tahun_ajar` sudah persis entitas yang dibutuhkan kalender ini -
   berisi tahun dan semester, unik per kombinasi keduanya. Tabel "kalender"
   terpisah berarti menyalin ulang tahun dan semester di sana, lalu keduanya
   harus dijaga tetap sama selamanya; dan begitu menyimpang, tidak ada yang
   memberitahu.

   KENAPA DUA KOLOM, BUKAN SATU
   Berkas yang sudah diunggah tetapi belum boleh diumumkan adalah keadaan yang
   nyata: kalender semester depan sering sudah di tangan sebelum pengumumannya
   resmi. Kalau keaktifannya ditebak dari ada-tidaknya berkas, satu-satunya
   cara menahan pengumuman adalah menunda unggahannya.

   TIDAK ADA BARIS YANG BERUBAH. Seluruh tahun ajar yang sudah ada mendapat
   kalender kosong dan penanda nonaktif - yaitu keadaan sebenarnya, sebab
   memang belum ada kalender yang pernah diunggah.

   URUTAN
   Berdiri sendiri. Tidak bergantung pada berkas migrasi mana pun.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
        Jangan dilewati: kalau yang terpilih masih information_schema atau
        belum ada yang terpilih, tabelnya tidak akan ditemukan.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok, bukan tanda hubung ganda, dan setiap
   perintahnya muat dalam satu baris. Jadi ia tetap berjalan benar walau ganti
   barisnya hilang saat disalin.

   Aman dijalankan ulang: setiap perubahan diperiksa dulu sebelum dikerjakan.
   ===================================================================== */

/* 1. Kolom tahun_ajar.kalender - letak berkas PDF-nya, relatif terhadap
      public/. Panjang 500 mengikuti kolom thumbnail blog: nama berkas
      unggahan bisa panjang, dan memotongnya berarti berkasnya tidak ketemu
      lagi. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahun_ajar' AND COLUMN_NAME = 'kalender');
SET @sql := IF(@ada = 0, 'ALTER TABLE `tahun_ajar` ADD COLUMN `kalender` VARCHAR(500) NULL DEFAULT NULL AFTER `nominal_cashback`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 2. Kolom tahun_ajar.kalender_aktif - boleh ditampilkan ke publik atau belum.
      Default 0: berkas yang baru diunggah TIDAK langsung tayang, supaya
      kalender yang belum disetujui tidak bisa terbit hanya karena seseorang
      mengunggahnya lebih dulu. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahun_ajar' AND COLUMN_NAME = 'kalender_aktif');
SET @sql := IF(@ada = 0, 'ALTER TABLE `tahun_ajar` ADD COLUMN `kalender_aktif` TINYINT(1) NOT NULL DEFAULT 0 AFTER `kalender`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 3. Catat migrasinya supaya Laravel tidak mencoba menambah kolom yang sudah
      ada kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_20_000001_add_kalender_to_tahun_ajar_table' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan dua baris: kalender dan kalender_aktif.

     SHOW COLUMNS FROM `tahun_ajar` WHERE `Field` IN ('kalender', 'kalender_aktif');

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_20_000001_add_kalender_to_tahun_ajar_table';

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   2. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   3. Pastikan folder unggahannya bisa ditulis:

        public/assets/document/kalender

      Folder ini dibuat sendiri oleh kodenya saat unggahan pertama. Kalau
      unggahan gagal tanpa pesan jelas, periksa izin tulis folder
      public/assets/document di File Manager.

   4. Buka Panel > Tahun Ajar, unggah PDF kalendernya pada periode yang
      sesuai, lalu centang "Tampilkan ke publik".

      Selama centang itu mati, halaman /kalender-akademik-unsia menampilkan
      "Kalender akademik belum tersedia" - itu memang disengaja, bukan galat.
   ===================================================================== */
