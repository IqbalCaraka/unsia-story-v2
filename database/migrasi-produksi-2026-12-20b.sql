/* =====================================================================
   Migrasi produksi 20 Desember 2026 (bagian kedua)

   Kalender akademik pindah ke tabelnya sendiri.

   Yang dikerjakan berkas ini:
     1. Tabel baru `kalender_akademik`
     2. MEMBUANG kolom `tahun_ajar`.`kalender` dan `kalender_aktif`
     3. Pencatatan kedua migrasinya di tabel `migrations`

   KENAPA DIPINDAH
   Tabel `tahun_ajar` unik per kombinasi tahun DAN semester: "2026/2027 Ganjil"
   dan "2026/2027 Genap" adalah dua baris berbeda. Sementara satu kalender
   akademik memuat kedua semester itu sekaligus dalam satu PDF.

   Akibatnya, menempelkan kalender di sana memaksa berkas yang sama diunggah
   dua kali - lalu keduanya harus dijaga tetap sama, dan periode yang baru
   diisi sebelah terlihat seolah belum punya kalender sama sekali.

   Kunci tabel baru karena itu tahun ajarnya SAJA ("2026/2027"), tanpa
   semester, dan unik: satu tahun akademik satu kalender.

   MENGGANTIKAN migrasi-produksi-2026-12-20.sql
   Berkas itu menambahkan dua kolom ke tahun_ajar dan sudah tidak dipakai lagi.
   Berkas ini membuang keduanya. Kalau yang itu belum pernah dijalankan,
   berkas ini tetap aman - setiap perubahan diperiksa dulu sebelum dikerjakan.

   DATA YANG HILANG: kalender yang terlanjur diunggah lewat menu Tahun Ajar
   perlu diunggah ulang lewat menu Kalender Akademik. Berkas lamanya memang
   tidak pernah bisa dibuka - itu bug akar publik yang diperbaiki terpisah.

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

   Aman dijalankan ulang.
   ===================================================================== */

/* 1. Tabel kalender_akademik. Kuncinya tahun_ajar saja, tanpa semester, dan
      unik - percobaan menambah kalender kedua untuk tahun yang sama ditolak
      basis data, bukan cuma oleh validasi di aplikasi. */
CREATE TABLE IF NOT EXISTS `kalender_akademik` (`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `tahun_ajar` VARCHAR(20) NOT NULL, `berkas` VARCHAR(500) NULL DEFAULT NULL, `aktif` TINYINT(1) NOT NULL DEFAULT 0, `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `kalender_akademik_tahun_ajar_unique` (`tahun_ajar`), KEY `kalender_akademik_aktif_index` (`aktif`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 2. Buang kolom tahun_ajar.kalender_aktif kalau memang ada. Membiarkannya
      menganggur berarti ada dua tempat yang tampak menyimpan hal yang sama,
      dan cepat atau lambat ada yang mengisi yang salah. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahun_ajar' AND COLUMN_NAME = 'kalender_aktif');
SET @sql := IF(@ada = 1, 'ALTER TABLE `tahun_ajar` DROP COLUMN `kalender_aktif`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 3. Buang kolom tahun_ajar.kalender kalau memang ada. */
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tahun_ajar' AND COLUMN_NAME = 'kalender');
SET @sql := IF(@ada = 1, 'ALTER TABLE `tahun_ajar` DROP COLUMN `kalender`', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 4. Catat KEDUA migrasinya.
      Yang pertama ikut dicatat walau kolomnya sudah dibuang: kalau tidak,
      `php artisan migrate` suatu saat akan menjalankannya dan menambahkan
      kembali dua kolom yang baru saja dibuang di atas. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_20_000001_add_kalender_to_tahun_ajar_table' AS m UNION ALL SELECT '2026_12_20_000002_create_kalender_akademik_table') AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan susunan tabel barunya:

     SHOW COLUMNS FROM `kalender_akademik`;

   Harus KOSONG - kedua kolom itu sudah tidak ada lagi di tahun_ajar:

     SHOW COLUMNS FROM `tahun_ajar` WHERE `Field` IN ('kalender', 'kalender_aktif');

   Harus menunjukkan 2:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` IN ('2026_12_20_000001_add_kalender_to_tahun_ajar_table', '2026_12_20_000002_create_kalender_akademik_table');

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   2. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   3. Buka Panel > Kalender Akademik - menu BARU, terpisah dari Tahun Ajar.

      Isi tahun ajarnya ("2026/2027"), unggah PDF-nya, lalu centang
      "Tampilkan ke publik". Tidak ada pilihan semester di sini, dan itu
      memang inti perubahannya: satu berkas memuat ganjil dan genap.

      Selama centang itu mati, halaman /kalender-akademik-unsia menampilkan
      "Kalender akademik belum tersedia" - itu disengaja, bukan galat.
   ===================================================================== */
