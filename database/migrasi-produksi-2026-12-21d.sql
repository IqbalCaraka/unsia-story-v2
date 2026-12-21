/* =====================================================================
   Migrasi produksi 21 Desember 2026 (bagian keempat)

   Notifikasi permintaan callback lewat Telegram.

   Yang dikerjakan berkas ini:
     1. Tabel baru `telegram_penerima`
     2. Tabel baru `telegram_pesan_callback`
     3. Pencatatan migrasinya di tabel `migrations`

   TIDAK ADA DATA LAMA YANG DISENTUH. Kedua tabelnya baru dan kosong.
   Selama TELEGRAM_BOT_TOKEN belum diisi di .env, seluruh fiturnya diam:
   tidak ada permintaan keluar, dan formulir callback berjalan persis seperti
   sebelumnya.

   KENAPA ADA TABEL PENERIMA
   Bot Telegram TIDAK BISA mengirim pesan ke nomor telepon. Pengirimannya
   selalu ke "chat id", dan chat id baru ada sesudah orangnya membuka botnya
   sendiri lalu menekan Start. Itu aturan Telegram: tanpanya, siapa pun yang
   tahu nomor seseorang bisa mengirimi dia pesan dari bot mana pun.

   Karena itu pendaftarannya dibalik - calon penerima mengirim "/daftar <kode>"
   ke botnya, lalu chat id-nya tersimpan di tabel ini. Tidak ada yang perlu
   mencari chat id-nya sendiri.

   KENAPA ADA TABEL SALINAN PESAN
   Satu permintaan callback dikirim ke semua penerima aktif, jadi pesan yang
   sama ada di beberapa ponsel. Saat salah satu menekan "Sudah dihubungi",
   Telegram hanya memberi tahu salinan MANA yang ditekan - salinan di ponsel
   lain tetap memperlihatkan tombol yang seakan masih perlu ditekan, dan dua
   orang lalu menghubungi orang yang sama. Dengan nomor pesannya tersimpan,
   satu penekanan memperbarui seluruh salinannya sekaligus.

   URUTAN
   Bergantung pada tabel `callback_requests` yang sudah ada sejak lama.
   Tidak bergantung pada berkas migrasi mana pun yang belum dijalankan.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok dan setiap perintahnya muat dalam satu
   baris, jadi tetap berjalan benar walau ganti barisnya hilang saat disalin.

   Aman dijalankan ulang: kedua tabelnya memakai CREATE TABLE IF NOT EXISTS,
   dan pencatatan migrasinya diperiksa dulu sebelum disisipkan.
   ===================================================================== */

/* 1. Daftar chat Telegram yang berhak menerima notifikasi.
      chat_id bertipe teks, bukan bilangan: chat id grup berbentuk -100 diikuti
      belasan digit, dan sebagai teks ia tidak mungkin terpotong diam-diam. */
CREATE TABLE IF NOT EXISTS `telegram_penerima` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `chat_id` varchar(32) NOT NULL, `nama` varchar(100) DEFAULT NULL, `username` varchar(100) DEFAULT NULL, `aktif` tinyint(1) NOT NULL DEFAULT 1, `terakhir_kirim_pada` timestamp NULL DEFAULT NULL, `galat_terakhir` text DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_penerima_chat_id_unique` (`chat_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 2. Catatan salinan pesan yang sudah terkirim, supaya satu penekanan tombol
      bisa memperbarui pesan di seluruh ponsel penerima.
      ON DELETE CASCADE: baris yang menunjuk permintaan yang sudah dihapus hanya
      akan membuat penyuntingan gagal berulang kali tanpa ada yang bisa
      memperbaikinya. */
CREATE TABLE IF NOT EXISTS `telegram_pesan_callback` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `callback_request_id` bigint(20) UNSIGNED NOT NULL, `chat_id` varchar(32) NOT NULL, `message_id` bigint(20) UNSIGNED NOT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_pesan_unik` (`callback_request_id`,`chat_id`), CONSTRAINT `telegram_pesan_callback_callback_request_id_foreign` FOREIGN KEY (`callback_request_id`) REFERENCES `callback_requests` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 3. Catat migrasinya supaya Laravel tidak mencoba membuat tabel yang sudah
      ada kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000004_create_telegram_tables' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan dua baris:

     SHOW TABLES LIKE 'telegram%';

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_21_000004_create_telegram_tables';

   Harus menunjukkan 0 - belum ada yang mendaftar:

     SELECT COUNT(*) AS penerima FROM `telegram_penerima`;

   Harus memunculkan satu baris dengan CONSTRAINT ... FOREIGN KEY di dalamnya.
   Kalau kunci asingnya tidak ada, salinan pesan tidak akan ikut terhapus saat
   permintaannya dihapus:

     SHOW CREATE TABLE `telegram_pesan_callback`;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Buat botnya di Telegram:

        a. Buka @BotFather
        b. Kirim /newbot
        c. Isi nama bot, lalu username bot (harus berakhiran "bot")
        d. BotFather membalas dengan tokennya - bentuknya seperti
           123456789:AAG9xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

      TOKEN ITU SETARA PASSWORD BOT. Siapa pun yang memegangnya bisa membaca
      dan mengirim pesan atas nama bot itu. Jangan dikirim lewat chat yang
      sama dengan tempat bot ini nanti bekerja.

   2. cPanel > File Manager, buka berkas `.env` di akar aplikasi, tambahkan
      satu baris:

        TELEGRAM_BOT_TOKEN=123456789:AAG9xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

   3. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   4. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php       (WAJIB - ada berkas config baru)
        storage/framework/views/*.php    (semua berkas di dalamnya)

   5. Masuk sebagai Super Admin, buka menu baru "Notifikasi Telegram".
      Di sana ada kode pendaftaran dan tombol "Pasang webhook".

   6. Tekan "Pasang webhook" SEKALI. Tanpa langkah ini notifikasinya tetap
      terkirim, tetapi tombol dan perintah /belum tidak akan menjawab apa pun.

   7. Buka botnya di Telegram, tekan Start, lalu kirim:

        /daftar KODE

      Kodenya disalin dari halaman panel di langkah 5.

   8. Tekan "Kirim pesan uji" di panel untuk membuktikan jalurnya hidup.

   KALAU SUATU SAAT APP_URL ATAU APP_KEY BERGANTI
   Rahasia webhook dan kode pendaftaran diturunkan dari APP_KEY, dan alamat
   webhook dari APP_URL. Kalau salah satunya berganti, tekan "Pasang webhook"
   sekali lagi - kalau tidak, Telegram akan terus mengirim ke alamat lama atau
   dengan rahasia yang sudah tidak cocok, dan tombolnya berhenti menjawab
   tanpa pesan galat apa pun di layar.
   ===================================================================== */
