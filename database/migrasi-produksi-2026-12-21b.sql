/* =====================================================================
   Migrasi produksi 21 Desember 2026 (bagian kedua)

   Memperlebar kolom cashback supaya muat menampung nilai terenkripsi.

   Yang dikerjakan berkas ini:
     1. `pengajuan_cashback`.`nomor`      varchar(50)  -> TEXT
     2. `pengajuan_cashback`.`atas_nama`  varchar(150) -> TEXT
     3. Pencatatan migrasinya di tabel `migrations`

   `log_cashback`.`catatan` TIDAK diubah - kolomnya sudah TEXT sejak dibuat.

   KENAPA HARUS DIPERLEBAR
   Nomor rekening dan nama pemiliknya cukup belasan sampai puluhan aksara.
   Hasil enkripsinya sekitar 250 aksara: muatan Laravel berisi IV, nilai, dan
   MAC yang dibungkus JSON lalu disandikan base64.

   Tanpa pelebaran ini MySQL akan MEMOTONG ciphertext-nya, dan nilai yang
   terpotong tidak bisa didekripsi lagi selamanya. Pada mode non-strict ia
   dipotong DIAM-DIAM, tanpa galat apa pun.

   JALANKAN SQL INI SEBELUM KODENYA NAIK. Kalau kodenya lebih dulu, setiap
   pengajuan cashback baru akan menyimpan nomor rekening yang terpotong.

   KENAPA CATATAN LOG IKUT DIENKRIPSI (oleh kodenya, bukan berkas ini)
   Catatan log dirangkai dari nomor rekening dan nama pemiliknya -
   "{penyedia} {nomor} a.n. {nama}". Dari backup produksi 21 Desember terbaca
   49 dari 98 catatan memuat deretan angka panjang. Jadi mengenkripsi kolom
   nomor saja tidak menutup apa pun: nomornya tetap terbaca utuh di tabel log.

   ISINYA TIDAK DIUBAH DI SINI. Baris lama tetap tersimpan polos, dan itu
   memang tidak bisa dikerjakan SQL: kuncinya ada di APP_KEY milik Laravel,
   bukan di MySQL. Sesudah kodenya naik, buka Panel > Cashback - di sana ada
   peringatan berisi jumlah data polos beserta tombol untuk mengenkripsinya
   sekali tekan. Satu tombol mengerjakan KEDUA tabel sekaligus.

   PERINGATAN APP_KEY
   Nilai APP_KEY di .env server adalah SATU-SATUNYA kunci. Kalau ia hilang atau
   berganti, seluruh nomor rekening yang sudah terenkripsi tidak bisa dibaca
   lagi oleh siapa pun. Salin nilainya ke pengelola kata sandi SEBELUM menekan
   tombol enkripsi, dan ekspor dulu kedua tabel itu dari phpMyAdmin.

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

/* 1. Kolom nomor. Dibiarkan NULL-able seperti sebelumnya: pengajuan e-wallet
      yang nomornya belum diisi memang ada. */
SET @sudah := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengajuan_cashback' AND COLUMN_NAME = 'nomor' AND DATA_TYPE = 'text');
SET @sql := IF(@sudah = 0, 'ALTER TABLE `pengajuan_cashback` MODIFY COLUMN `nomor` TEXT NULL DEFAULT NULL', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 2. Kolom atas_nama. Tetap NOT NULL: namanya selalu terisi, diambil dari data
      mahasiswanya sendiri kalau tidak diketik. */
SET @sudah := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengajuan_cashback' AND COLUMN_NAME = 'atas_nama' AND DATA_TYPE = 'text');
SET @sql := IF(@sudah = 0, 'ALTER TABLE `pengajuan_cashback` MODIFY COLUMN `atas_nama` TEXT NOT NULL', 'DO 0');
PREPARE jalankan FROM @sql;
EXECUTE jalankan;
DEALLOCATE PREPARE jalankan;

/* 3. Catat migrasinya supaya Laravel tidak mencoba mengubah kolom yang sudah
      benar kalau suatu saat `php artisan migrate` dijalankan. */
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT baru.m, @batch FROM (SELECT '2026_12_21_000002_perlebar_kolom_cashback_untuk_enkripsi' AS m) AS baru WHERE NOT EXISTS (SELECT 1 FROM `migrations` AS m2 WHERE m2.`migration` = baru.m);

/* =====================================================================
   PEMERIKSAAN - jalankan satu per satu, sebab phpMyAdmin hanya menampilkan
   hasil perintah terakhir.
   =====================================================================

   Kedua tipenya harus "text", bukan varchar:

     SHOW COLUMNS FROM `pengajuan_cashback` WHERE `Field` IN ('nomor', 'atas_nama');

   Harus menunjukkan 1:

     SELECT COUNT(*) AS migrasi_tercatat FROM `migrations` WHERE `migration` = '2026_12_21_000002_perlebar_kolom_cashback_untuk_enkripsi';

   Berapa yang masih polos. Angka ini yang nanti muncul di peringatan panel,
   dan harus menjadi 0 sesudah tombolnya ditekan:

     SELECT COUNT(*) AS pengajuan_polos FROM `pengajuan_cashback` WHERE LENGTH(`nomor`) < 60;
     SELECT COUNT(*) AS log_polos FROM `log_cashback` WHERE `catatan` IS NOT NULL AND LENGTH(`catatan`) < 120;

   =====================================================================
   SETELAH SQL INI BERHASIL

   1. EKSPOR DULU kedua tabelnya dari phpMyAdmin (tab Export, pilih tabel
      `pengajuan_cashback` dan `log_cashback` saja). Pengacakan tidak bisa
      dibatalkan dari panel, dan ekspor itu satu-satunya jalan pulang.

   2. SALIN APP_KEY dari .env server ke pengelola kata sandi.

   3. Tarik kodenya (Git Version Control > Update from Remote >
      Deploy HEAD Commit)

   4. Hapus lewat cPanel File Manager:

        bootstrap/cache/routes-v7.php    (WAJIB - ada route baru)
        bootstrap/cache/config.php
        storage/framework/views/*.php    (semua berkas di dalamnya)

   5. Buka Panel > Cashback.

      Akan muncul peringatan kuning berisi jumlah pengajuan dan catatan log
      yang masih polos, beserta tombol "Enkripsi sekarang". Tekan sekali, dan
      peringatannya hilang dengan sendirinya begitu habis.

      Nomor rekening tetap TAMPIL ASLI di panel - admin masih bisa
      menyalinnya untuk transfer. Yang berubah cuma bentuk simpanannya di
      basis data.

   6. Periksa dari phpMyAdmin bahwa nomornya memang tidak lagi terbaca:

        SELECT `nomor`, `atas_nama` FROM `pengajuan_cashback` LIMIT 5;
        SELECT `catatan` FROM `log_cashback` LIMIT 5;

      Yang muncul harus deretan aksara acak, bukan nomor rekening dan nama.
   ===================================================================== */
