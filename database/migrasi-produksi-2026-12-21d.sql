/* =====================================================================
   Migrasi produksi 21 Desember 2026 (bagian keempat)

   Notifikasi permintaan callback lewat GRUP Telegram.

   Yang dikerjakan berkas ini:
     1. Membuang tabel Telegram versi lama, kalau ada
     2. Tabel baru `telegram_grup`
     3. Tabel baru `telegram_pesan_callback`
     4. Pencatatan migrasinya di tabel `migrations`

   BERKAS INI MENGGANTIKAN SEMUA VERSI SEBELUMNYA, termasuk berkas perbaikan
   yang terpisah. Jalankan yang ini saja; tidak perlu menjalankan yang lain
   lebih dulu, dan tidak masalah kalau yang lain sudah pernah dijalankan.

   TIDAK ADA TABEL LAIN YANG DISENTUH. `callback_requests` beserta seluruh
   isinya aman.

   HATI-HATI KALAU MENJALANKANNYA ULANG
   Kedua tabelnya dibuang lebih dulu, jadi menjalankan ulang berkas ini
   MENGHAPUS persetujuan grup yang sudah diberikan. Tidak ada data pengunjung
   yang hilang - grup tinggal ditambahkan dan disetujui lagi - tetapi jangan
   dijalankan ulang tanpa alasan.

   KENAPA GRUP, BUKAN DAFTAR NOMOR PER ORANG
   Timnya bekerja dari satu grup, dan notifikasi yang masuk ke grup terlihat
   semua orang sekaligus - termasuk siapa yang sudah menekan "Sudah dihubungi".

   Konsekuensinya disadari: hak aksesnya jadi setara keanggotaan grup, bukan
   per orang. Siapa pun di dalam grup bisa membaca nama dan nomor telepon
   seluruh prospek lewat perintah /belum. Jaga daftar anggota grupnya seperti
   menjaga akses panel.

   Konfirmasi lewat nomor HP tidak mungkin di grup: tombol "Bagikan nomor"
   hanya berlaku di chat pribadi. Karena itu persetujuannya ada di panel,
   tempat yang memang hanya bisa dibuka Super Admin.

   KENAPA GRUP BARU TIDAK LANGSUNG AKTIF
   Kolom `aktif` bernilai 0 untuk grup yang baru menambahkan bot. Botnya
   publik dan username-nya mudah ditebak, jadi siapa pun bisa menambahkannya
   ke grupnya sendiri. Kalau yang baru menambahkan langsung aktif, satu orang
   asing cukup menambahkan botnya lalu mengetik /belum untuk membaca nama dan
   nomor telepon seluruh prospek.

   Hanya SATU grup yang boleh aktif. Grup kedua yang menambahkan bot ditolak
   dan botnya keluar sendiri.

   KENAPA ADA TABEL SALINAN PESAN
   `message_id`-lah yang memungkinkan kartu permintaan DISUNTING saat tombolnya
   ditekan. Tanpa itu, kartu yang sudah ditandai tetap memperlihatkan tombol
   "Sudah dihubungi" yang seakan masih perlu ditekan, dan orang kedua di grup
   menghubungi orang yang sama.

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
   ===================================================================== */

/* 1. Buang bentuk lama. Tabel salinan pesan lebih dulu, sebab ia memegang
      kunci asing dan harus lepas sebelum yang lain dibuang.
      `telegram_penerima` adalah nama tabel pada versi terdahulu, saat
      penerimanya masih orang per orang. */
DROP TABLE IF EXISTS `telegram_pesan_callback`;
DROP TABLE IF EXISTS `telegram_penerima`;
DROP TABLE IF EXISTS `telegram_grup`;

/* 2. Grup penerima.
      chat_id grup selalu negatif dan panjang (-100 diikuti belasan digit).
      Disimpan sebagai teks, bukan bilangan: sebagai teks ia tidak mungkin
      terpotong diam-diam, dan perbandingannya tetap persis sebab nilainya
      tidak pernah dihitung.
      aktif DEFAULT 0 - grup baru selalu menunggu persetujuan. */
CREATE TABLE `telegram_grup` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `chat_id` varchar(32) NOT NULL, `judul` varchar(150) DEFAULT NULL, `aktif` tinyint(1) NOT NULL DEFAULT 0, `terakhir_kirim_pada` timestamp NULL DEFAULT NULL, `galat_terakhir` text DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_grup_chat_id_unique` (`chat_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 3. Catatan salinan pesan terkirim.
      ON DELETE CASCADE: baris yang menunjuk permintaan yang sudah dihapus
      hanya akan membuat penyuntingan gagal berulang kali tanpa ada yang bisa
      memperbaikinya. */
CREATE TABLE `telegram_pesan_callback` (`id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `callback_request_id` bigint(20) UNSIGNED NOT NULL, `chat_id` varchar(32) NOT NULL, `message_id` bigint(20) UNSIGNED NOT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL, UNIQUE KEY `telegram_pesan_unik` (`callback_request_id`,`chat_id`), CONSTRAINT `telegram_pesan_callback_callback_request_id_foreign` FOREIGN KEY (`callback_request_id`) REFERENCES `callback_requests` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* 4. Catat migrasinya supaya Laravel tidak mencoba membuat tabel yang sudah
      ada kalau suatu saat `php artisan migrate` dijalankan. Biasanya sudah
      tercatat dari menjalankan versi terdahulu, dan itu tidak apa-apa: nama
      migrasinya sama. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000004_create_telegram_tables' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Harus memunculkan DUA baris: telegram_grup dan telegram_pesan_callback.
   Kalau masih ada telegram_penerima, berkas ini belum berjalan utuh:

     SHOW TABLES LIKE 'telegram%';

   Harus memunculkan kolom `chat_id`, `judul`, dan `aktif`:

     SHOW COLUMNS FROM `telegram_grup`;

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_21_000004_create_telegram_tables';

   Harus memunculkan satu baris dengan CONSTRAINT ... FOREIGN KEY di dalamnya:

     SHOW CREATE TABLE `telegram_pesan_callback`;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. Buat botnya di Telegram, kalau belum:

        a. Buka @BotFather
        b. Kirim /newbot
        c. Isi nama bot, lalu username bot (harus berakhiran "bot")
        d. BotFather membalas dengan tokennya - bentuknya seperti
           123456789:AAG9xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

      TOKEN ITU SETARA PASSWORD BOT. Siapa pun yang memegangnya bisa membaca
      dan mengirim pesan atas nama bot itu.

   2. cPanel > File Manager, buka berkas `.env` di akar aplikasi, tambahkan
      satu baris:

        TELEGRAM_BOT_TOKEN=123456789:AAG9xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

   3. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   4. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php       (WAJIB - ada berkas config baru)
        storage/framework/views/*.php    (semua berkas di dalamnya)

   5. Masuk sebagai Super Admin, buka menu "Notifikasi Telegram". Baris
      pertama kartu Kesiapan harus hijau dan menyebut nama botnya. Kalau
      tidak, beresi itu dulu - keterangannya ada di halaman itu sendiri.

   6. Tekan "Pasang webhook" SEKALI.

      LANGKAH INI HARUS SEBELUM LANGKAH 7. Tanpa webhook, bot tidak akan tahu
      kalau dimasukkan ke grup, dan grupnya tidak akan pernah muncul di panel.

   7. Tambahkan botnya ke grup tim:

        Buka grupnya > ketuk nama grup > Add Members > cari username botnya

      BOT TIDAK BISA MASUK LEWAT LINK UNDANGAN. Link t.me/+... hanya berlaku
      untuk orang.

   8. Bot mengirim pesan bahwa grup itu menunggu persetujuan, dan grupnya
      muncul di panel.

   9. Tekan "Setujui" di panel, lalu "Kirim pesan uji" untuk membuktikan
      jalurnya hidup.

   KALAU SUATU SAAT APP_URL ATAU APP_KEY BERGANTI
   Rahasia webhook diturunkan dari APP_KEY, dan alamat webhook dari APP_URL.
   Kalau salah satunya berganti, tekan "Pasang webhook" sekali lagi - kalau
   tidak, Telegram akan terus mengirim ke alamat lama atau dengan rahasia yang
   sudah tidak cocok, dan tombolnya berhenti menjawab tanpa pesan galat apa pun
   di layar. Persetujuan grupnya tidak terpengaruh.
   ===================================================================== */
