-- =====================================================================
-- Migrasi produksi 19 Desember 2026
--
-- Penanda sudah atau belum dichat pada prospek Konversi Mata Kuliah.
--
-- Yang dikerjakan berkas ini:
--   1. Kolom baru `rpl_leads`.`status`
--   2. Indeks pada kolom itu
--   3. Pencatatan migrasinya di tabel `migrations`
--
-- KENAPA KOLOM INI ADA
-- Panel /admin/konversi semula hanya bisa dibaca. Tanpa penanda ini tidak
-- ada cara membedakan prospek yang sudah ditindaklanjuti dari yang belum,
-- sehingga daftarnya bercampur dan orang yang sama dihubungi berulang kali
-- — persis keadaan yang pernah terjadi di panel Callback sebelum tab
-- statusnya ada.
--
-- Nilai dan namanya sengaja SAMA PERSIS dengan callback_requests.status:
-- 'pending' dan 'contacted'. Dua tabel yang menjawab pertanyaan yang sama
-- tidak boleh memakai dua kosakata berbeda.
--
-- SELURUH BARIS YANG SUDAH ADA menjadi 'pending'. Itu disengaja: mereka
-- memang belum pernah ditandai, dan menganggapnya sudah dihubungi akan
-- menyembunyikan seluruh prospek yang terkumpul sejak September dari daftar
-- kerja, sejak hari pertama fitur ini hidup.
--
-- URUTAN
-- Berdiri sendiri. Tidak bergantung pada berkas migrasi lain, dan boleh
-- dijalankan sebelum maupun sesudah berkas tertanggal 15 Desember.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--      Jangan dilewati: kalau yang terpilih masih information_schema atau
--      belum ada yang terpilih, tabel-tabelnya tidak akan ditemukan.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil ketiga pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: setiap perubahan diperiksa dulu sebelum dikerjakan.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Kolom rpl_leads.status
--
-- MySQL tidak punya "ADD COLUMN IF NOT EXISTS", jadi keberadaannya
-- diperiksa lewat information_schema dan perintahnya dirakit sebagai teks.
-- Kalau kolomnya sudah ada, yang dijalankan adalah DO 0 — perintah sah
-- yang tidak mengerjakan apa pun.
-- ---------------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'rpl_leads'
      AND COLUMN_NAME = 'status'
);

SET @sql := IF(@ada = 0,
    'ALTER TABLE `rpl_leads` ADD COLUMN `status` ENUM(''pending'',''contacted'') NOT NULL DEFAULT ''pending'' AFTER `jenis_rpl`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Indeks pada kolom itu.
--
-- Daftar kerjanya hampir selalu dibuka pada satu status saja, dan itulah
-- kueri yang paling sering dijalankan halaman ini.
--
-- Nama indeksnya mengikuti bentukan Laravel, supaya `php artisan migrate`
-- dan berkas ini tidak membuat dua indeks berbeda untuk hal yang sama.
-- ---------------------------------------------------------------------
SET @ada_indeks := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'rpl_leads'
      AND INDEX_NAME = 'rpl_leads_status_index'
);

SET @sql := IF(@ada_indeks = 0,
    'ALTER TABLE `rpl_leads` ADD INDEX `rpl_leads_status_index` (`status`)',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 3. Catat migrasinya supaya Laravel tidak mencoba menambah kolom yang
--    sudah ada kalau suatu saat `php artisan migrate` dijalankan.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_19_000001_add_status_to_rpl_leads_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- =====================================================================
-- PEMERIKSAAN
-- =====================================================================

-- 4a. Harus muncul satu baris: status, enum('pending','contacted'),
--     Null = NO, Default = pending.
SHOW COLUMNS FROM `rpl_leads` LIKE 'status';

-- 4b. Harus menunjukkan 1.
SELECT COUNT(*) AS indeks_terpasang
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'rpl_leads'
  AND INDEX_NAME = 'rpl_leads_status_index';

-- 4c. Harus menunjukkan 1. Kalau 0, bagian 3 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_19_000001_add_status_to_rpl_leads_table';

-- 4d. Sekadar memastikan: seluruh prospek yang ada sekarang berstatus
--     pending. Angka 'contacted' harus 0 sebelum ada yang ditandai.
SELECT `status`, COUNT(*) AS jumlah FROM `rpl_leads` GROUP BY `status`;


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- 1. Tarik kodenya (Git Version Control > Update from Remote >
--    Deploy HEAD Commit)
--
-- 2. Hapus lewat cPanel File Manager:
--
--      bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
--      bootstrap/cache/config.php
--      storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- 3. Buka Panel > Konversi MK.
--
--    Seluruh prospek akan berada di tab "Belum dichat". Itu memang
--    seharusnya: tidak ada catatan siapa saja yang pernah dihubungi
--    sebelum hari ini, dan menebaknya hanya akan menyembunyikan orang
--    yang sebenarnya belum pernah dihubungi.
--
--    Tandai manual yang memang sudah pernah dichat, lalu tab "Belum
--    dichat" menjadi daftar kerja yang bisa dipercaya.
-- =====================================================================
