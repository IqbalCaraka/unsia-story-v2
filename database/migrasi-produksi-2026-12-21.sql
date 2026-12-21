/* =====================================================================
   Migrasi produksi 21 Desember 2026

   Memperlebar `rpl_leads`.`whatsapp` supaya muat menampung nomor terenkripsi.

   Yang dikerjakan berkas ini:
     1. Mengubah kolom `rpl_leads`.`whatsapp` dari VARCHAR(20) menjadi TEXT
     2. Pencatatan migrasinya di tabel `migrations`

   KENAPA HARUS DIPERLEBAR
   Nomor polos seperti "081234567890" cukup 12 aksara. Hasil enkripsinya
   sekitar 250 aksara: muatan Laravel berisi IV, nilai, dan MAC yang dibungkus
   JSON lalu disandikan base64.

   Tanpa pelebaran ini MySQL akan MEMOTONG ciphertext-nya di aksara ke-20, dan
   nomor yang terpotong tidak bisa didekripsi lagi selamanya. Pada mode
   non-strict ia dipotong DIAM-DIAM, tanpa galat apa pun: penyimpanan tampak
   berhasil, dan kerusakannya baru ketahuan saat ada yang membuka panelnya.

   JALANKAN SQL INI SEBELUM KODENYA NAIK. Urutannya penting - kalau kodenya
   lebih dulu, setiap kiriman formulir Konversi Mata Kuliah akan menyimpan
   nomor yang terpotong, dan nomor itu hilang untuk selamanya.

   TEXT, bukan VARCHAR(255): ukuran muatan bisa bertambah kalau Laravel suatu
   saat mengganti algoritma atau menambah ruas pada bungkusnya, dan batas yang
   pas-pasan hari ini akan memotong diam-diam di kemudian hari.

   ISINYA TIDAK DIUBAH DI SINI. Baris lama tetap tersimpan polos, dan itu
   memang tidak bisa dikerjakan SQL: kuncinya ada di APP_KEY milik Laravel,
   bukan di MySQL. Sesudah kodenya naik, buka Panel > Konversi MK - di sana
   ada peringatan berisi jumlah nomor polos beserta tombol untuk
   mengenkripsinya sekali tekan.

   PERINGATAN APP_KEY
   Nilai APP_KEY di .env server adalah SATU-SATUNYA kunci. Kalau ia hilang atau
   berganti, seluruh nomor yang sudah terenkripsi tidak bisa dibaca lagi oleh
   siapa pun. Salin nilainya ke pengelola kata sandi sebelum menekan tombol
   enkripsi.

   URUTAN
   Berdiri sendiri. Tidak bergantung pada berkas migrasi mana pun.

   CARA MENJALANKAN (tanpa Terminal)
     1. cPanel > phpMyAdmin
     2. KLIK nama basis data unsia.my.id di panel kiri lebih dulu.
     3. Tab "SQL", tempel SELURUH isi berkas ini, tekan "Go"
     4. Jalankan pemeriksaan di bagian akhir SATU PER SATU

   BERKAS INI TAHAN TEMPEL
   Komentarnya memakai bentuk blok dan setiap perintahnya muat dalam satu
   baris, jadi tetap berjalan benar walau ganti barisnya hilang saat disalin.

   Aman dijalankan ulang: perubahannya diperiksa dulu sebelum dikerjakan.
   ===================================================================== */

/* 1. Ubah kolomnya jadi TEXT, kalau belum. Diperiksa dari DATA_TYPE supaya
      menjalankan berkas ini dua kali tidak mengubah apa pun. */
SET @sudah := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rpl_leads' AND COLUMN_NAME = 'whatsapp' AND DATA_TYPE = 'text');
SET @sql := IF(@sudah = 0, 'ALTER TABLE `rpl_leads` MODIFY COLUMN `whatsapp` TEXT NOT NULL', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 2. Catat migrasinya supaya Laravel tidak mencoba mengubah kolom yang sudah
      benar kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000001_perlebar_whatsapp_rpl_leads_untuk_enkripsi' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Tipenya harus "text", bukan varchar(20):

     SHOW COLUMNS FROM `rpl_leads` LIKE 'whatsapp';

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_21_000001_perlebar_whatsapp_rpl_leads_untuk_enkripsi';

   Berapa nomor yang masih polos. Angka ini yang nanti muncul di peringatan
   panel, dan harus menjadi 0 sesudah tombolnya ditekan:

     SELECT COUNT(*) AS masih_polos FROM `rpl_leads` WHERE LENGTH(`whatsapp`) < 60;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. SALIN APP_KEY dari .env server ke pengelola kata sandi. Ini syarat,
      bukan saran - tanpa kunci itu nomor yang sudah terenkripsi tidak bisa
      dibaca lagi oleh siapa pun.

   2. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   3. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   4. Buka Panel > Konversi MK.

      Akan muncul peringatan kuning berisi jumlah nomor yang masih polos,
      beserta tombol "Enkripsi sekarang". Tekan sekali, dan peringatannya
      hilang dengan sendirinya begitu semuanya terenkripsi.

      Nomornya tetap TAMPIL ASLI di panel - yang berubah cuma bentuk
      simpanannya di basis data. Tombol Follow up, pengelompokan per orang,
      dan pencarian nomor semuanya tetap bekerja seperti sebelumnya.

   5. Periksa dari phpMyAdmin bahwa nomornya memang tidak lagi terbaca:

        SELECT `whatsapp` FROM `rpl_leads` LIMIT 5;

      Yang muncul harus deretan aksara acak, bukan nomor telepon.
   ===================================================================== */
