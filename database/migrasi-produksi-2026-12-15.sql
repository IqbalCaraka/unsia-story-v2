-- =====================================================================
-- Migrasi produksi 15 Desember 2026
--
-- Log Email: riwayat setiap permintaan email, bukan hanya yang terkirim.
--
-- Yang dikerjakan berkas ini:
--   1. Tabel baru `log_email`
--   2. Pencatatan migrasinya di tabel `migrations`
--
-- KENAPA TABEL INI ADA
-- Sebelumnya satu-satunya jejak pengiriman email adalah Log::error ke
-- storage/logs/laravel.log, dan itu pun hanya saat gagal. Pengiriman yang
-- berhasil tidak tercatat di mana pun, begitu juga permintaan untuk alamat
-- yang tidak terdaftar. Akibatnya pertanyaan yang paling sering muncul —
-- "mahasiswa ini bilang tidak menerima emailnya, permintaannya masuk
-- tidak?" — tidak bisa dijawab sama sekali.
--
-- URUTAN
-- Jalankan SETELAH migrasi-produksi-2026-12-10.sql.
--
-- CARA MENJALANKAN (tanpa Terminal)
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
--      Jangan dilewati: kalau yang terpilih masih information_schema atau
--      belum ada yang terpilih, tabel-tabelnya tidak akan ditemukan.
--   3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
--   4. Periksa hasil kedua pemeriksaan di bagian akhir
--
-- Aman dijalankan ulang: setiap perubahan diperiksa dulu sebelum
-- dikerjakan.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Tabel log_email
--
-- `jenis` dan `status` sengaja VARCHAR, bukan ENUM. Daftar yang sah ada di
-- App\Models\LogEmail, jadi menambah jenis email baru tidak perlu migrasi
-- dan tidak ada risiko daftar di skema berbeda dari daftar di kode.
--
-- `user_id` boleh NULL: alamat yang diminta belum tentu terdaftar, dan
-- kalau akunnya kelak dihapus barisnya sendiri harus tetap ada. Karena itu
-- foreign key-nya ON DELETE SET NULL, bukan CASCADE.
--
-- Tidak ada `updated_at`: baris log tidak pernah diubah setelah ditulis.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `log_email` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tujuan`      VARCHAR(255) NOT NULL,
    `user_id`     BIGINT UNSIGNED NULL DEFAULT NULL,
    `jenis`       VARCHAR(40) NOT NULL,
    `status`      VARCHAR(20) NOT NULL,
    `keterangan`  TEXT NULL,
    `ip`          VARCHAR(45) NULL DEFAULT NULL,
    `created_at`  TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `log_email_status_created_at_index` (`status`, `created_at`),
    KEY `log_email_tujuan_index` (`tujuan`),
    KEY `log_email_user_id_foreign` (`user_id`),
    CONSTRAINT `log_email_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 2. Catat migrasinya supaya Laravel tidak mencoba membuat tabel yang
--    sudah ada kalau suatu saat `php artisan migrate` dijalankan.
--
-- Nomor batch diambil dari batch tertinggi yang sudah ada, ditambah satu.
-- Bentuknya sama persis dengan migrasi 10 Desember yang sudah terbukti
-- jalan di server ini.
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT baru.m, @batch FROM (
    SELECT '2026_12_15_000001_create_log_email_table' AS m
) AS baru
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m
);


-- =====================================================================
-- PEMERIKSAAN
-- =====================================================================

-- 3a. Harus menampilkan 8 kolom: id, tujuan, user_id, jenis, status,
--     keterangan, ip, created_at.
SHOW COLUMNS FROM `log_email`;

-- 3b. Harus menunjukkan 1. Kalau 0, bagian 2 belum berjalan.
SELECT COUNT(*) AS migrasi_tercatat
FROM `migrations`
WHERE `migration` = '2026_12_15_000001_create_log_email_table';


-- =====================================================================
-- SETELAH SQL INI BERHASIL
--
-- 1. Tarik kodenya (git pull)
--
-- 2. Hapus lewat cPanel File Manager:
--
--      bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
--      bootstrap/cache/config.php       (kalau ada)
--      storage/framework/views/*.php    (semua berkas di dalamnya)
--
--    routes-v7.php wajib dibuang: ada satu route baru untuk Log Email,
--    dan cache route yang lama tidak mengenalnya. Tanpa itu menunya
--    menjadi error, bukan sekadar tidak muncul.
--
-- 3. Periksa `.env` di server, pastikan ada barisnya:
--
--      MAIL_MAILER=smtp
--
--    Nilai bawaan di config/mail.php adalah `log`. Kalau barisnya tidak
--    ada, Laravel TIDAK mengirim email sama sekali - isinya hanya
--    dituliskan ke berkas log, dan aplikasi tetap menganggapnya berhasil.
--    Log Email pun akan menampilkannya sebagai "Terkirim", sebab dari
--    sudut pandang aplikasi memang tidak ada galat yang terjadi.
--
-- 4. Buka Panel > Log Email (menu khusus Super Admin).
--    Tabelnya masih kosong: yang tercatat hanya permintaan SETELAH ini.
--    Permintaan lama tidak bisa dimunculkan surut, sebab datanya memang
--    tidak pernah disimpan.
-- =====================================================================
