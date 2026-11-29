-- =====================================================================
-- Pemeriksaan keadaan produksi — 29 November 2026
--
-- Jalankan ini kalau migrasi-produksi-2026-11-29.sql berhenti dengan
-- galat, untuk mengetahui apa yang sudah berjalan dan apa yang belum.
--
-- Galat "#1109 Unknown table 'migrations' in information_schema" muncul
-- pada query verifikasi lama, BUKAN pada perubahan datanya. phpMyAdmin
-- menambahkan LIMIT sendiri pada SELECT terakhir lalu menjalankannya
-- ulang, dan basis data yang ia pakai disimpulkan dari klausa FROM
-- pertama. Karena itu perubahannya kemungkinan besar sudah berhasil.
--
-- CARA MENJALANKAN
--   1. cPanel > phpMyAdmin
--   2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu
--   3. Tab "SQL", tempel isi berkas ini, tekan "Go"
-- =====================================================================


-- 1. Kolom `nomor` harus menunjukkan Null = YES.
--
--    YES -> perubahannya sudah berhasil, tidak perlu diulang.
--    NO  -> belum; jalankan migrasi-produksi-2026-11-29.sql.
SHOW COLUMNS FROM `pengajuan_cashback` LIKE 'nomor';


-- 2. Kolom `wa_dibuka_pada` harus TIDAK muncul sama sekali.
--
--    Jalur WhatsApp sudah dihapus, jadi kolomnya ikut dibuang. Kalau ia
--    masih ada, jalankan migrasi-produksi-2026-11-29.sql versi terbaru.
SHOW COLUMNS FROM `pengajuan_cashback` LIKE 'wa_dibuka_pada';


-- 3. Migrasi yang sudah tercatat, lima terbaru.
--
--    Ketiga baris 2026_11_29_000001, 000002, dan 000003 harus ada, dan
--    masing-masing hanya SATU kali. Kalau ada yang muncul dua kali, hapus
--    salah satunya lewat tab Browse pada tabel `migrations`.
SELECT `id`, `migration`, `batch`
FROM `migrations`
ORDER BY `id` DESC
LIMIT 5;
