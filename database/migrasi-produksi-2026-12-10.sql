-- =====================================================================
-- Migrasi produksi 10 Desember 2026
--
-- Fitur downline: skema kemitraan, pendataan calon mahasiswa, dan
-- pemantauan performa mitra.
--
-- Yang dikerjakan berkas ini:
--   1. Tabel baru  `skema_downlines`
--   2. Kolom baru  `downlines`.`skema_downline_id`
--   3. Tabel baru  `calon_mahasiswa`
--   4. Kolom DIBUANG: `downlines`.`id_downline`
--
-- KENAPA id_downline DIBUANG
-- Kolom itu menyimpan hal yang sama dua kali. `kode_downline` dibentuk
-- sebagai "DL" + `id_downline`, sehingga angkanya selalu terbaca di dalam
-- kodenya: DL48217390 tetap mengandung 48217390. Tidak ada informasi yang
-- hilang, dan tidak ada yang bisa dilakukan dengan angkanya yang tidak
-- bisa dilakukan dengan kodenya.
--
-- URUTAN
-- Jalankan SETELAH migrasi-produksi-2026-12-02b.sql.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--      Jangan dilewati: kalau yang terpilih masih information_schema atau
--      belum ada yang terpilih, tabel-tabelnya tidak akan ditemukan.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil keempat pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: setiap perubahan diperiksa dulu sebelum
-- dikerjakan.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Tabel skema_downlines
--
-- Nominal disimpan sebagai INT rupiah penuh, bukan DECIMAL: tidak ada sen
-- dalam rupiah, dan integer tidak punya galat pembulatan.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `skema_downlines` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama`            VARCHAR(100) NOT NULL,
    `deskripsi`       TEXT NULL,
    `uang_pendapatan` INT UNSIGNED NOT NULL DEFAULT 0,
    `aktif`           TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`      TIMESTAMP NULL DEFAULT NULL,
    `updated_at`      TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `skema_downlines_nama_unique` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 2. Kolom downlines.skema_downline_id
--
-- Lewat prepared statement, bukan ALTER TABLE langsung: MySQL tidak punya
-- "ADD COLUMN IF NOT EXISTS", jadi menjalankan berkas ini dua kali akan
-- menimbulkan galat kalau tidak dijaga lebih dulu.
--
-- Boleh kosong, sebab downline yang sudah ada belum punya skema dan
-- superadmin menetapkannya belakangan lewat form pengguna.
-- ---------------------------------------------------------------------
SET @ada_kolom_skema := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'downlines'
      AND column_name = 'skema_downline_id'
);

SET @sql := IF(@ada_kolom_skema = 0,
    'ALTER TABLE `downlines`
       ADD COLUMN `skema_downline_id` BIGINT UNSIGNED NULL AFTER `user_id`',
    'DO 0'
);
PREPARE jalankan FROM @sql; EXECUTE jalankan; DEALLOCATE PREPARE jalankan;


-- Kunci asingnya dipasang terpisah, dan hanya kalau belum ada. ON DELETE
-- SET NULL: kalau sebuah skema dihapus, downline-nya TIDAK ikut terhapus,
-- kolomnya saja yang dikosongkan.
SET @ada_fk_skema := (
    SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE table_schema = DATABASE()
      AND table_name = 'downlines'
      AND constraint_name = 'downlines_skema_downline_id_foreign'
);

SET @sql := IF(@ada_fk_skema = 0,
    'ALTER TABLE `downlines`
       ADD CONSTRAINT `downlines_skema_downline_id_foreign`
       FOREIGN KEY (`skema_downline_id`) REFERENCES `skema_downlines` (`id`)
       ON DELETE SET NULL',
    'DO 0'
);
PREPARE jalankan FROM @sql; EXECUTE jalankan; DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 3. Tabel calon_mahasiswa
--
-- Ini BUKAN akun. Isinya catatan prospek: nama dan nomor yang sedang
-- didampingi downline. Kalau orangnya kelak benar-benar mendaftar, ia akan
-- punya baris sendiri di `users` — keduanya sengaja tidak disatukan supaya
-- prospek yang tidak jadi tidak meninggalkan akun kosong.
--
-- `kode_downline` adalah SALINAN kode pada saat calon ini didata. Kode di
-- tabel `downlines` boleh berubah kelak; yang disimpan di sini adalah kode
-- yang benar-benar dibagikan ke orang ini.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calon_mahasiswa` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `downline_id`   BIGINT UNSIGNED NOT NULL,
    `kode_downline` VARCHAR(50) NOT NULL,
    `nama`          VARCHAR(150) NOT NULL,
    `no_hp`         VARCHAR(25) NOT NULL,
    `email`         VARCHAR(150) NULL,
    `prodi_id`      BIGINT UNSIGNED NULL,

    -- baru / dihubungi / mendaftar / batal.
    -- Hanya 'mendaftar' yang dihitung sebagai pendapatan terkonfirmasi;
    -- sisanya baru potensi.
    `status`        VARCHAR(20) NOT NULL DEFAULT 'baru',

    `catatan`       TEXT NULL,
    `created_at`    TIMESTAMP NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (`id`),

    -- Satu downline tidak perlu mendata nomor yang sama dua kali.
    -- Antar-downline tidak dibatasi: dua mitra boleh mendampingi orang
    -- yang sama, dan itu urusan yang diselesaikan manusia.
    UNIQUE KEY `calon_mahasiswa_downline_id_no_hp_unique` (`downline_id`, `no_hp`),

    KEY `calon_mahasiswa_kode_downline_index` (`kode_downline`),
    KEY `calon_mahasiswa_status_index` (`status`),
    KEY `calon_mahasiswa_prodi_id_foreign` (`prodi_id`),

    CONSTRAINT `calon_mahasiswa_downline_id_foreign`
        FOREIGN KEY (`downline_id`) REFERENCES `downlines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `calon_mahasiswa_prodi_id_foreign`
        FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 4. Membuang kolom downlines.id_downline
--
-- Indeksnya dilepas lebih dulu, baru kolomnya. Keduanya dijaga pemeriksaan
-- sendiri supaya berkas ini tetap aman dijalankan ulang.
--
-- Sekali lagi: tidak ada data yang hilang. Angkanya tetap terbaca di dalam
-- kode_downline, dan pencarian downline di panel memakai LIKE di kedua
-- sisi sehingga mengetik "48217390" tetap menemukan "DL48217390".
-- ---------------------------------------------------------------------
SET @ada_indeks_id := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'downlines'
      AND index_name = 'downlines_id_downline_unique'
);

SET @sql := IF(@ada_indeks_id > 0,
    'ALTER TABLE `downlines` DROP INDEX `downlines_id_downline_unique`',
    'DO 0'
);
PREPARE jalankan FROM @sql; EXECUTE jalankan; DEALLOCATE PREPARE jalankan;


SET @ada_kolom_id := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'downlines'
      AND column_name = 'id_downline'
);

SET @sql := IF(@ada_kolom_id > 0,
    'ALTER TABLE `downlines` DROP COLUMN `id_downline`',
    'DO 0'
);
PREPARE jalankan FROM @sql; EXECUTE jalankan; DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 5. Catat ketiga migrasi
--
-- Supaya `php artisan migrate` tidak mencoba menjalankannya lagi kalau
-- suatu saat ada yang punya akses Terminal.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_10_000001_create_skema_downlines_table' AS m
    UNION ALL SELECT '2026_12_10_000002_create_calon_mahasiswa_table'
    UNION ALL SELECT '2026_12_10_000003_drop_id_downline_from_downlines_table'
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- ---------------------------------------------------------------------
-- 6. Periksa hasilnya
--
-- Pernyataan terakhir di berkas ini sengaja menunjuk tabel biasa di basis
-- data sendiri, bukan information_schema: phpMyAdmin menambahkan LIMIT
-- sendiri pada SELECT terakhir lalu menjalankannya ulang, dan basis data
-- yang ia pakai disimpulkan dari klausa FROM pertama.
-- ---------------------------------------------------------------------

-- 6a. Harus muncul satu baris: skema_downline_id, bigint unsigned, Null = YES.
SHOW COLUMNS FROM `downlines` LIKE 'skema_downline_id';

-- 6b. Harus KOSONG. Kalau masih ada barisnya, bagian 4 belum berjalan.
SHOW COLUMNS FROM `downlines` LIKE 'id_downline';

-- 6c. Harus menampilkan seluruh kolom tabel calon_mahasiswa.
SHOW COLUMNS FROM `calon_mahasiswa`;

-- 6d. Harus menunjukkan 3. Kalau kurang, bagian 5 belum berjalan penuh.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` IN (
    '2026_12_10_000001_create_skema_downlines_table',
    '2026_12_10_000002_create_calon_mahasiswa_table',
    '2026_12_10_000003_drop_id_downline_from_downlines_table'
);


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- 1. Tarik kodenya (git pull)
--
-- 2. Hapus lewat cPanel File Manager:
--
--      bootstrap/cache/routes-v7.php    (WAJIB — ada route baru)
--      storage/framework/views/*.php    (semua berkas di dalamnya)
--
--    routes-v7.php wajib dibuang: ada empat route baru untuk downline dan
--    empat untuk skema, dan cache route yang lama tidak mengenalnya.
--
-- 3. Buat minimal SATU skema lebih dulu:
--      Panel > Skema Downline > Tambah Skema
--
--    Ini harus dikerjakan SEBELUM membuat downline baru. Skema wajib
--    dipilih saat membuat downline, jadi tanpa satu pun skema, formnya
--    tidak bisa disimpan.
--
-- 4. Downline yang SUDAH ADA sebelum ini belum punya skema, sehingga
--    pendapatannya terhitung Rp0 dan di halaman Performa Downline mereka
--    ditandai "Belum berskema". Buka form penggunanya satu per satu dan
--    pilihkan skemanya.
-- =====================================================================
