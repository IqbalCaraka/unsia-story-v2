-- =====================================================================
-- Migrasi produksi 29 November 2026
--
-- Satu perubahan saja: kolom `nomor` di tabel pengajuan_cashback boleh
-- kosong. Pengajuan lewat e-wallet tidak punya nomor tujuan — nomornya
-- ditanyakan admin lewat WhatsApp — dan memaksa kolom ini terisi hanya
-- akan membuat jalur itu menyimpan nilai palsu seperti "0" atau "-",
-- yang nanti terbaca admin seolah-olah nomor sungguhan.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--      Jangan dilewati: kalau yang terpilih masih information_schema atau
--      belum ada yang terpilih, tabel-tabelnya tidak akan ditemukan.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil kedua pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: perubahannya diperiksa dulu sebelum dikerjakan,
-- jadi menjalankannya dua kali tidak menimbulkan galat.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. pengajuan_cashback.nomor jadi boleh kosong
--
-- Dikerjakan lewat prepared statement, bukan ALTER TABLE langsung:
-- MySQL tidak punya "MODIFY COLUMN IF ...", jadi menjalankan berkas ini
-- dua kali akan sia-sia tetapi tidak merusak apa pun.
-- ---------------------------------------------------------------------
SET @sudah_nullable := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'pengajuan_cashback'
      AND column_name = 'nomor'
      AND is_nullable = 'YES'
);

-- Cabang "tidak perlu diubah" memakai DO 0, bukan SELECT: DO tidak
-- memulangkan apa pun, sehingga tidak ada tabel hasil yang menyelip di
-- tengah berkas dan membingungkan saat dibaca di phpMyAdmin.
SET @sql := IF(
    @sudah_nullable = 0,
    'ALTER TABLE `pengajuan_cashback` MODIFY `nomor` VARCHAR(50) NULL',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Catat migrasinya supaya `artisan migrate` tidak mengulanginya
--
-- Nomor batch-nya diambil dari batch tertinggi yang ada ditambah satu,
-- sama seperti yang dilakukan Laravel sendiri.
-- ---------------------------------------------------------------------
-- Batch-nya dihitung lebih dulu ke dalam peubah. Menghitungnya langsung di
-- dalam INSERT ... SELECT akan memakai MAX() tanpa GROUP BY, dan query
-- beragregat semacam itu selalu memulangkan satu baris — bahkan ketika
-- WHERE-nya menyaring habis. Akibatnya penjaga NOT EXISTS-nya tidak pernah
-- berlaku dan barisnya tersisip ulang tiap kali berkas ini dijalankan.
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_11_29_000001_make_nomor_nullable_on_pengajuan_cashback' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- ---------------------------------------------------------------------
-- 3. Periksa hasilnya
--
-- Dua pernyataan terpisah, bukan satu UNION, dan tanpa menyentuh
-- information_schema.
--
-- Versi sebelumnya menggabungkan keduanya dengan UNION dan gagal dengan
-- "#1109 Unknown table 'migrations' in information_schema". Penyebabnya
-- bukan datanya: phpMyAdmin menambahkan LIMIT sendiri pada SELECT
-- terakhir lalu menjalankannya ulang, dan basis data yang ia pakai
-- disimpulkan dari klausa FROM pertama — yaitu information_schema, tempat
-- tabel `migrations` memang tidak ada.
--
-- Karena itu pernyataan terakhir di berkas ini harus menunjuk tabel biasa
-- di basis data sendiri. Jangan digabung lagi dengan information_schema.
-- ---------------------------------------------------------------------

-- 3a. Kolom `nomor` harus menunjukkan Null = YES.
SHOW COLUMNS FROM `pengajuan_cashback` LIKE 'nomor';

-- 3b. Harus menunjukkan 1. Kalau 0, bagian 2 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_11_29_000001_make_nomor_nullable_on_pengajuan_cashback';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- WAJIB dibersihkan kali ini, bukan sekadar dianjurkan: berkas config
-- berganti nama dari config/bank.php menjadi config/pencairan.php.
-- Kalau cache config lama masih ada, daftar banknya terbaca kosong dan
-- dropdown-nya tidak menampilkan apa pun.
--
-- Lewat cPanel File Manager, hapus:
--
--   bootstrap/cache/config.php       (kalau ada)
--   bootstrap/cache/routes-v7.php    (kalau ada)
--   storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- Berkas-berkas itu dibuat ulang otomatis saat situs diakses.
-- =====================================================================
