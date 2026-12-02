-- =====================================================================
-- Migrasi produksi 2 Desember 2026
--
-- Dua kolom baru pada tabel `log_cashback`: `bukti_path` dan `bukti_nama`.
--
-- KENAPA PERLU
-- Sebelumnya hanya pengajuan yang menyimpan bukti transfer, dan hanya
-- SATU: bukti terakhir. Saat admin mengganti bukti yang salah unggah,
-- berkas lamanya dihapus dari disk — sehingga justru berkas yang paling
-- perlu diperiksa kalau penggantiannya yang dipersoalkan, yaitu bukti
-- yang semula dilampirkan, tidak ada lagi. Lognya menyebutkan nama
-- berkasnya, tetapi nama tanpa berkasnya bukan bukti apa pun.
--
-- Dengan kolom ini tiap peristiwa menunjuk bukti yang berlaku saat itu,
-- dan penghapusan berkas lama dibuang dari kode. Rantainya jadi utuh:
-- bukti awal tetap tersimpan dan tetap bisa dibuka dari halaman Log
-- Cashback, walau pengajuannya kini memakai bukti pengganti.
--
-- CATATAN DATA LAMA
-- Peristiwa yang sudah tercatat sebelum hari ini kolom buktinya kosong,
-- dan itu memang tidak bisa diperbaiki: berkas yang sudah terhapus tidak
-- bisa dikembalikan. Halaman Log Cashback menampilkan baris itu apa
-- adanya, tanpa tombol bukti.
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
-- 1. Kolom log_cashback.bukti_path
--
-- Lewat prepared statement, bukan ALTER TABLE langsung: MySQL tidak punya
-- "ADD COLUMN IF NOT EXISTS", jadi menjalankan berkas ini dua kali akan
-- menimbulkan galat kalau tidak dijaga lebih dulu.
--
-- Cabang "tidak perlu diubah" memakai DO 0, bukan SELECT: DO tidak
-- memulangkan apa pun, sehingga tidak ada tabel hasil yang menyelip di
-- tengah berkas dan membingungkan saat dibaca di phpMyAdmin.
-- ---------------------------------------------------------------------
SET @ada_path := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'log_cashback'
      AND column_name = 'bukti_path'
);

SET @sql := IF(
    @ada_path = 0,
    'ALTER TABLE `log_cashback`
       ADD COLUMN `bukti_path` VARCHAR(255) NULL DEFAULT NULL AFTER `catatan`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Kolom log_cashback.bukti_nama
--
-- Diperiksa sendiri, tidak digabung dengan yang di atas: kalau berkas ini
-- pernah terhenti di tengah, salah satu kolom bisa sudah ada sementara
-- yang lain belum.
-- ---------------------------------------------------------------------
SET @ada_nama := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'log_cashback'
      AND column_name = 'bukti_nama'
);

SET @sql := IF(
    @ada_nama = 0,
    'ALTER TABLE `log_cashback`
       ADD COLUMN `bukti_nama` VARCHAR(255) NULL DEFAULT NULL AFTER `bukti_path`',
    'DO 0'
);

PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 3. Catat migrasinya supaya `artisan migrate` tidak mengulanginya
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
    SELECT '2026_12_02_000001_add_bukti_to_log_cashback_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- ---------------------------------------------------------------------
-- 4. Periksa hasilnya
--
-- Pernyataan terakhir di berkas ini sengaja menunjuk tabel biasa di basis
-- data sendiri, bukan information_schema: phpMyAdmin menambahkan LIMIT
-- sendiri pada SELECT terakhir lalu menjalankannya ulang, dan basis data
-- yang ia pakai disimpulkan dari klausa FROM pertama. Berkas 29 November
-- pernah gagal dengan "#1109 Unknown table 'migrations' in
-- information_schema" persis karena itu.
-- ---------------------------------------------------------------------

-- 4a. Harus muncul DUA baris: bukti_path dan bukti_nama,
--     keduanya varchar(255), Null = YES.
SHOW COLUMNS FROM `log_cashback` LIKE 'bukti%';

-- 4b. Harus menunjukkan 1. Kalau 0, bagian 3 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_02_000001_add_bukti_to_log_cashback_table';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- Hapus lewat cPanel File Manager:
--
--   bootstrap/cache/config.php       (kalau ada)
--   bootstrap/cache/routes-v7.php    (WAJIB kali ini — ada route baru)
--   storage/framework/views/*.php    (semua berkas di dalamnya)
--
-- routes-v7.php wajib dibuang: halaman /admin/cashback/log beserta route
-- berkas buktinya baru ditambahkan, dan cache route yang lama tidak
-- mengenalnya sama sekali.
-- =====================================================================
