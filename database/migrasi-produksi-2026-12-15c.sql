-- =====================================================================
-- Migrasi produksi 15 Desember 2026 (bagian ketiga)
--
-- Menolak permintaan ganda di halaman Minta Dihubungi.
--
-- Yang dikerjakan berkas ini:
--   1. Kolom baru `callback_requests`.`kontak_normal` dan `email_normal`
--   2. Pembakuan baris yang sudah ada
--   3. Pencatatan migrasinya di tabel `migrations`
--   4. (opsional, lihat bagian 5) pemeriksaan duplikat yang sudah terlanjur
--
-- KENAPA PERLU KOLOM TERSENDIRI
-- Orang menulis nomornya dengan beragam cara: "0813-3333-1686",
-- "+62 813 3333 1686", "62 813 3333 1686". Ketiganya nomor yang sama tetapi
-- tersimpan sebagai tiga teks berbeda. Mencocokkan kolom `kontak` apa adanya
-- akan melewatkan hampir semua pengulangan - pemeriksaan yang bisa ditembus
-- hanya dengan menambah satu tanda hubung bukan pemeriksaan sama sekali.
--
-- Bentuk bakunya disimpan tersendiri supaya pencocokannya memakai indeks,
-- bukan membaca seluruh tabel setiap kali ada yang mengirim formulir.
--
-- URUTAN
-- Jalankan SETELAH migrasi-produksi-2026-12-15b.sql.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: perubahannya diperiksa dulu sebelum dikerjakan,
-- dan pembakuan di bagian 2 menghasilkan nilai yang sama berapa kali pun
-- dijalankan.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Dua kolom baru
--
-- MySQL tidak punya "ADD COLUMN IF NOT EXISTS", jadi keberadaannya
-- diperiksa lewat information_schema dan perintahnya dirakit sebagai teks.
-- Kalau kolomnya sudah ada, yang dijalankan adalah DO 0 - perintah sah
-- yang tidak mengerjakan apa pun.
--
-- Indeksnya biasa, BUKAN unique. Data yang sudah ada belum tentu bersih,
-- dan indeks unique yang gagal dipasang akan menggagalkan seluruh berkas
-- ini. Bagian 5 menyediakan jalan memasangnya setelah datanya diperiksa.
-- ---------------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'callback_requests'
      AND COLUMN_NAME = 'kontak_normal'
);
SET @sql := IF(@ada = 0,
    'ALTER TABLE `callback_requests`
       ADD COLUMN `kontak_normal` VARCHAR(20) NULL DEFAULT NULL AFTER `kontak`,
       ADD INDEX `callback_requests_kontak_normal_index` (`kontak_normal`)',
    'DO 0'
);
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


SET @ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'callback_requests'
      AND COLUMN_NAME = 'email_normal'
);
SET @sql := IF(@ada = 0,
    'ALTER TABLE `callback_requests`
       ADD COLUMN `email_normal` VARCHAR(100) NULL DEFAULT NULL AFTER `email`,
       ADD INDEX `callback_requests_email_normal_index` (`email_normal`)',
    'DO 0'
);
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;


-- ---------------------------------------------------------------------
-- 2. Membakukan baris yang sudah ada
--
-- Tanpa bagian ini, permintaan dari sebelum hari ini tidak akan pernah
-- terdeteksi sebagai ganda - orang yang sama masih bisa mengirim sekali
-- lagi.
--
-- ATURANNYA HARUS SAMA PERSIS dengan App\Support\Telepon::internasional():
--   a. buang semua yang bukan angka
--   b. "0..."   -> ganti nol di depan dengan 62
--      "62..."  -> biarkan
--      selain itu -> tambahkan 62 di depan
--   c. hasil di luar 11-15 digit dianggap bukan nomor -> NULL
--
-- REGEXP_REPLACE tersedia sejak MySQL 8.0; server ini memakai MySQL 8.4.
--
-- DIKERJAKAN BERTAHAP, TIGA PERINTAH, BUKAN SATU.
--
-- Versi sebelumnya menyusunnya bertingkat supaya hasil REGEXP_REPLACE tidak
-- perlu ditulis berkali-kali. Itu tidak sah: tabel turunan - subquery di
-- dalam FROM - TIDAK BOLEH menyebut kolom dari UPDATE di luarnya, dan MySQL
-- menolaknya dengan "Unknown column 'callback_requests.kontak' in 'field
-- list'".
--
-- Tiga perintah di bawah ini memakai kolom tujuannya sendiri sebagai tempat
-- singgah, jadi tidak ada tingkatan sama sekali. Tetap aman dijalankan
-- ulang: perintah (a) selalu menghitung ulang dari kolom `kontak`.
-- ---------------------------------------------------------------------

-- (a) Ambil angkanya saja. LEFT(...,20) menjaga agar isian lama yang
--     kepanjangan tidak menolak masuk ke kolom VARCHAR(20) - nilai sepanjang
--     itu toh akan dibuang di langkah (c) karena bukan nomor mana pun.
UPDATE `callback_requests`
SET `kontak_normal` = LEFT(REGEXP_REPLACE(COALESCE(`kontak`, ''), '[^0-9]', ''), 20);

-- (b) Samakan awalannya menjadi 62.
UPDATE `callback_requests`
SET `kontak_normal` = CASE
    WHEN `kontak_normal` = ''         THEN NULL
    WHEN `kontak_normal` LIKE '0%'    THEN CONCAT('62', SUBSTRING(`kontak_normal`, 2))
    WHEN `kontak_normal` LIKE '62%'   THEN `kontak_normal`
    ELSE CONCAT('62', `kontak_normal`)
END;

-- (c) Buang yang panjangnya mustahil: 62 + 9 digit terpendek,
--     62 + 13 digit terpanjang.
UPDATE `callback_requests`
SET `kontak_normal` = NULL
WHERE `kontak_normal` IS NOT NULL
  AND CHAR_LENGTH(`kontak_normal`) NOT BETWEEN 11 AND 15;

-- Emailnya. Baris lama bisa menyimpan email di kolom `kontak`, bukan di
-- kolom `email`: form di beranda dulu menerima nomor MAUPUN email di satu
-- isian yang sama. Karena itu `kontak` dipakai sebagai cadangan, tetapi
-- hanya kalau isinya memang mengandung "@".
UPDATE `callback_requests`
SET `email_normal` = NULLIF(
    LOWER(TRIM(
        COALESCE(
            NULLIF(TRIM(COALESCE(`email`, '')), ''),
            CASE WHEN `kontak` LIKE '%@%' THEN `kontak` END,
            ''
        )
    )),
    ''
);


-- ---------------------------------------------------------------------
-- 3. Catat migrasinya
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_15_000003_add_kolom_normal_to_callback_requests_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- =====================================================================
-- PEMERIKSAAN
-- =====================================================================

-- 4a. Harus muncul dua baris: kontak_normal dan email_normal.
--     Polanya ditulis '%normal', bukan '%_normal': di dalam LIKE, garis
--     bawah berarti "satu huruf apa saja", bukan garis bawah itu sendiri.
SHOW COLUMNS FROM `callback_requests` LIKE '%normal';

-- 4b. Lihat hasil pembakuannya. Kolom kontak_normal harus berisi angka
--     berawalan 62 untuk setiap baris yang nomornya memang benar; yang
--     NULL berarti isinya bukan nomor telepon (biasanya email).
SELECT `id`, `kontak`, `kontak_normal`, `email`, `email_normal`
FROM `callback_requests`
ORDER BY `id` DESC
LIMIT 20;

-- 4c. DUPLIKAT YANG SUDAH TERLANJUR ADA.
--     Kalau hasilnya kosong, data Anda bersih. Kalau ada barisnya, itulah
--     permintaan kembar yang masuk sebelum penolakan ini dipasang - boleh
--     dibiarkan, atau dirapikan dari panel admin.
SELECT `kontak_normal`, COUNT(*) AS jumlah
FROM `callback_requests`
WHERE `kontak_normal` IS NOT NULL
GROUP BY `kontak_normal`
HAVING COUNT(*) > 1;

-- 4d. Harus menunjukkan 1.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_15_000003_add_kolom_normal_to_callback_requests_table';


-- =====================================================================
-- 5. OPSIONAL - penjaga paling kuat
--
-- Pemeriksaan ganda dikerjakan aplikasi SEBELUM menyimpan. Itu sudah
-- menangkap hampir semua kasus, termasuk orang yang menekan tombol kirim
-- dua kali. Yang tidak tertangkap hanyalah dua kiriman yang tiba pada saat
-- yang benar-benar bersamaan: keduanya memeriksa, keduanya belum melihat
-- yang lain, keduanya lolos.
--
-- Indeks unique menutup celah itu di tingkat basis data. Tetapi ia HANYA
-- bisa dipasang kalau pemeriksaan 4c di atas kosong - kalau masih ada
-- duplikat, perintah ini akan ditolak.
--
-- Jadi: jalankan 4c dulu. Kalau hasilnya kosong, barulah hapus tanda
-- komentar di bawah ini dan jalankan.
--
-- ALTER TABLE `callback_requests`
--   DROP INDEX `callback_requests_kontak_normal_index`,
--   ADD UNIQUE INDEX `callback_requests_kontak_normal_unique` (`kontak_normal`);
--
-- Catatan: nilai NULL tidak ikut dibatasi indeks unique di MySQL, jadi
-- baris yang isinya bukan nomor telepon tetap boleh berjumlah berapa pun.
-- =====================================================================


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- 1. Tarik kodenya (git pull)
--
-- 2. Hapus lewat cPanel File Manager:
--      storage/framework/views/*.php    (semua berkas di dalamnya)
--
--    routes-v7.php tidak perlu dibuang kali ini: tidak ada route baru.
--
-- 3. Coba sendiri di https://unsia.my.id/minta-dihubungi
--    Kirim satu permintaan, lalu kirim lagi dengan nomor yang sama tetapi
--    ditulis berbeda - misalnya pakai +62 dan spasi. Keduanya harus
--    ditolak dengan pesan yang sama.
--
-- 4. YANG PERLU ANDA KETAHUI SEHARI-HARI:
--    Orang yang nomornya sudah terdaftar TIDAK BISA mengirim lagi,
--    selamanya, sampai barisnya dihapus dari panel. Kalau ada yang
--    mengeluh "tidak bisa kirim", kemungkinan besar itu sebabnya - cari
--    nomornya di Panel > Callback, dan hapus barisnya kalau memang perlu
--    mengirim ulang.
-- =====================================================================
