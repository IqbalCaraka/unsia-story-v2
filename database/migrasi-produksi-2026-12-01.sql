-- =====================================================================
-- Migrasi produksi 1 Desember 2026
--
-- Satu perubahan: kolom baru `users.jalur_masuk`, menandai lewat jalur
-- apa seorang mahasiswa mendaftar — Reguler, Alih Jenjang dan Transfer,
-- atau Beasiswa.
--
-- Disimpan sebagai VARCHAR, bukan ENUM, meski pilihannya tertutup.
-- Daftar jalur ditetapkan kampus dan bisa bertambah; dengan ENUM,
-- menambah satu pilihan menuntut ALTER TABLE di produksi — dan tanpa
-- Terminal, itu berarti menempel SQL lagi hanya untuk menambah satu
-- kata. Daftarnya tetap ditegakkan lewat config/pendaftaran.php.
--
-- Boleh kosong, sebab mahasiswa yang sudah diimpor sebelum kolom ini ada
-- jalur masuknya memang tidak pernah dicatat. Memaksanya terisi akan
-- menuntut seseorang menebak-nebak ratusan baris.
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
-- 1. Kolom baru users.jalur_masuk
--
-- Dikerjakan lewat prepared statement, bukan ALTER TABLE langsung:
-- MySQL tidak punya "ADD COLUMN IF NOT EXISTS", jadi menjalankan berkas
-- ini dua kali akan menimbulkan galat kalau tidak dijaga lebih dulu.
--
-- Cabang "tidak perlu diubah" memakai DO 0, bukan SELECT: DO tidak
-- memulangkan apa pun, sehingga tidak ada tabel hasil yang menyelip di
-- tengah berkas dan membingungkan saat dibaca di phpMyAdmin.
-- ---------------------------------------------------------------------
SET @sudah_ada := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'jalur_masuk'
);

SET @sql := IF(
    @sudah_ada = 0,
    'ALTER TABLE `users`
       ADD COLUMN `jalur_masuk` VARCHAR(50) NULL DEFAULT NULL AFTER `gelombang`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Catat migrasinya supaya `artisan migrate` tidak mengulanginya
--
-- Batch-nya dihitung lebih dulu ke dalam peubah. Menghitungnya langsung
-- di dalam INSERT ... SELECT akan memakai MAX() tanpa GROUP BY, dan
-- query beragregat semacam itu selalu memulangkan satu baris — bahkan
-- ketika WHERE-nya menyaring habis. Akibatnya penjaga NOT EXISTS-nya
-- tidak pernah berlaku dan barisnya tersisip ulang tiap kali berkas ini
-- dijalankan.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_01_000001_add_jalur_masuk_to_users_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- ---------------------------------------------------------------------
-- 3. Periksa hasilnya
--
-- Pernyataan terakhir di berkas ini sengaja menunjuk tabel biasa di
-- basis data sendiri, bukan information_schema: phpMyAdmin menambahkan
-- LIMIT sendiri pada SELECT terakhir lalu menjalankannya ulang, dan
-- basis data yang ia pakai disimpulkan dari klausa FROM pertama. Berkas
-- sebelumnya pernah gagal dengan "#1109 Unknown table 'migrations' in
-- information_schema" persis karena itu.
-- ---------------------------------------------------------------------

-- 3a. Harus muncul satu baris: jalur_masuk, varchar(50), Null = YES.
SHOW COLUMNS FROM `users` LIKE 'jalur_masuk';

-- 3b. Harus menunjukkan 1. Kalau 0, bagian 2 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_01_000001_add_jalur_masuk_to_users_table';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- Hapus lewat cPanel File Manager:
--
--   bootstrap/cache/config.php       (kalau ada)
--   bootstrap/cache/routes-v7.php    (kalau ada)
--   storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- Daftar jalur masuk ada di config/pendaftaran.php, jadi cache config
-- yang lama akan membuat dropdown-nya kosong.
--
-- CATATAN DATA LAMA
-- Mahasiswa yang sudah ada jalur_masuk-nya kosong. Isi lewat
-- /admin/users > Edit, atau biarkan kosong kalau datanya memang tidak
-- diketahui — kolomnya boleh kosong dan tidak menghalangi apa pun.
-- =====================================================================
