-- =====================================================================
-- Migrasi produksi 2 Desember 2026 (berkas kedua)
--
-- Satu kolom baru: `callback_requests`.`email`.
--
-- KENAPA PERLU
-- Form di beranda hanya menanyakan satu isian kontak — "No. WhatsApp atau
-- Email" — sehingga yang tersimpan bisa salah satunya saja, dan admin
-- tidak punya jalan kedua kalau yang satu itu tidak bisa dihubungi.
--
-- Halaman baru /minta-dihubungi menanyakan keduanya terpisah: nomornya
-- masuk ke kolom `kontak` seperti sebelumnya, emailnya ke kolom ini.
--
-- Boleh kosong, sebab permintaan dari form beranda memang tidak pernah
-- menyertakannya — termasuk seluruh permintaan yang sudah tersimpan.
--
-- URUTAN
-- Jalankan SETELAH migrasi-produksi-2026-12-02.sql. Keduanya tidak saling
-- bergantung, tetapi nomor batch-nya akan lebih mudah dibaca begitu.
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
-- 1. Kolom callback_requests.email
--
-- Lewat prepared statement, bukan ALTER TABLE langsung: MySQL tidak punya
-- "ADD COLUMN IF NOT EXISTS", jadi menjalankan berkas ini dua kali akan
-- menimbulkan galat kalau tidak dijaga lebih dulu.
--
-- Cabang "tidak perlu diubah" memakai DO 0, bukan SELECT: DO tidak
-- memulangkan apa pun, sehingga tidak ada tabel hasil yang menyelip di
-- tengah berkas dan membingungkan saat dibaca di phpMyAdmin.
-- ---------------------------------------------------------------------
SET @ada_email := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'callback_requests'
      AND column_name = 'email'
);

SET @sql := IF(
    @ada_email = 0,
    'ALTER TABLE `callback_requests`
       ADD COLUMN `email` VARCHAR(100) NULL DEFAULT NULL AFTER `kontak`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Catat migrasinya supaya `artisan migrate` tidak mengulanginya
--
-- Batch-nya dihitung lebih dulu ke dalam peubah. Menghitungnya langsung
-- di dalam INSERT ... SELECT akan memakai MAX() tanpa GROUP BY, dan query
-- beragregat semacam itu selalu memulangkan satu baris — bahkan ketika
-- WHERE-nya menyaring habis. Akibatnya penjaga NOT EXISTS-nya tidak
-- pernah berlaku dan barisnya tersisip ulang tiap kali berkas ini
-- dijalankan.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_02_000002_add_email_to_callback_requests_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- ---------------------------------------------------------------------
-- 3. Periksa hasilnya
--
-- Pernyataan terakhir di berkas ini sengaja menunjuk tabel biasa di basis
-- data sendiri, bukan information_schema: phpMyAdmin menambahkan LIMIT
-- sendiri pada SELECT terakhir lalu menjalankannya ulang, dan basis data
-- yang ia pakai disimpulkan dari klausa FROM pertama.
-- ---------------------------------------------------------------------

-- 3a. Harus muncul satu baris: email, varchar(100), Null = YES.
SHOW COLUMNS FROM `callback_requests` LIKE 'email';

-- 3b. Harus menunjukkan 1. Kalau 0, bagian 2 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_02_000002_add_email_to_callback_requests_table';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- Hapus lewat cPanel File Manager:
--
--   bootstrap/cache/config.php       (WAJIB — config/kontak.php berubah)
--   bootstrap/cache/routes-v7.php    (WAJIB — ada route baru)
--   storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- config.php wajib dibuang: daftar rentang waktu kini dibaca dari
-- config/kontak.php, dan cache lama akan membuat dropdown-nya kosong
-- sekaligus menolak setiap kiriman sebagai rentang yang tidak dikenal.
--
-- routes-v7.php wajib dibuang: halaman /minta-dihubungi baru
-- ditambahkan, dan cache route yang lama tidak mengenalnya.
-- =====================================================================
