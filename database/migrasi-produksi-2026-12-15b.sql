-- =====================================================================
-- Migrasi produksi 15 Desember 2026 (bagian kedua)
--
-- Status Akun: penanda kapan password akun terakhir dikirim.
--
-- Yang dikerjakan berkas ini:
--   1. Kolom baru `users`.`password_dikirim_pada`
--   2. Pencatatan migrasinya di tabel `migrations`
--
-- KENAPA KOLOM INI ADA
-- Tidak ada cara mengetahui akun mana yang sudah mengambil passwordnya.
-- Kolom `password` SELALU terisi — akun hasil impor massal pun diberi hash
-- buangan yang tidak cocok dengan password mana pun — sehingga "sudah punya
-- password" dan "belum" tampak sama persis dari basis data.
--
-- Log Email bisa menjawabnya, tetapi hanya untuk kejadian setelah tabel itu
-- dibuat kemarin. Kolom ini menyimpan jawabannya pada baris penggunanya
-- sendiri, jadi tetap ada selama akunnya ada dan bisa dihitung dengan satu
-- query.
--
-- URUTAN
-- Jalankan SETELAH migrasi-produksi-2026-12-15.sql.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--      Jangan dilewati: kalau yang terpilih masih information_schema atau
--      belum ada yang terpilih, tabel-tabelnya tidak akan ditemukan.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil kedua pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: perubahannya diperiksa dulu sebelum dikerjakan.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Kolom users.password_dikirim_pada
--
-- MySQL tidak punya "ADD COLUMN IF NOT EXISTS", jadi keberadaannya
-- diperiksa lewat information_schema dan perintahnya dirakit sebagai teks.
-- Kalau kolomnya sudah ada, yang dijalankan adalah DO 0 — perintah sah
-- yang tidak mengerjakan apa pun.
--
-- Dibiarkan NULL untuk semua akun yang sudah ada. Nilainya TIDAK ditebak
-- dari terakhir_login_pada: dua hal itu berbeda, dan mengisinya berarti
-- mengarang tanggal pengiriman yang tidak pernah tercatat. Panel Status
-- Akun menanganinya sendiri — akun yang pernah masuk ditandai "Sebelum
-- dicatat", bukan diberi tanggal palsu.
-- ---------------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'password_dikirim_pada'
);

SET @sql := IF(@ada = 0,
    'ALTER TABLE `users` ADD COLUMN `password_dikirim_pada` TIMESTAMP NULL DEFAULT NULL AFTER `terakhir_login_pada`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Catat migrasinya supaya Laravel tidak mencoba menambah kolom yang
--    sudah ada kalau suatu saat `php artisan migrate` dijalankan.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_15_000002_add_password_dikirim_pada_to_users_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- =====================================================================
-- PEMERIKSAAN
-- =====================================================================

-- 3a. Harus muncul satu baris: password_dikirim_pada, timestamp, Null = YES.
SHOW COLUMNS FROM `users` LIKE 'password_dikirim_pada';

-- 3b. Harus menunjukkan 1. Kalau 0, bagian 2 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_15_000002_add_password_dikirim_pada_to_users_table';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- 1. Tarik kodenya (git pull)
--
-- 2. Hapus lewat cPanel File Manager:
--
--      bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
--      storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- 3. Buka Panel > Status Akun (menu khusus Super Admin).
--
--    YANG AKAN KAMU LIHAT DI AWAL: angka "Sudah dikirimi password" masih
--    kecil atau nol, dan hampir semua mahasiswa masuk kelompok "Belum ada
--    tanda". Itu BUKAN berarti mereka belum pernah menerima password -
--    pengiriman sebelum hari ini memang tidak meninggalkan jejak apa pun.
--
--    Yang bisa dipercaya sejak hari pertama adalah kolom "Terakhir masuk".
--    Mahasiswa yang pernah masuk sudah pasti pernah menerima passwordnya,
--    dan di kolom "Password dikirim" mereka ditandai "Sebelum dicatat".
--
--    Jadi yang benar-benar perlu ditindaklanjuti adalah mereka yang belum
--    pernah masuk DAN belum ada tandanya. Angkanya akan menjadi makin
--    akurat seiring waktu.
-- =====================================================================
