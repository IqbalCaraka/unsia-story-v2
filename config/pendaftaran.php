<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Periode Pendaftaran Mahasiswa Baru
    |--------------------------------------------------------------------------
    |
    | Satu-satunya sumber info gelombang pendaftaran. Sebelumnya gelombang dan
    | tanggalnya ditulis terpisah di beranda dan di FAQ, sehingga saat salah
    | satu diperbarui yang lain tertinggal — FAQ pernah menyebut gelombang dan
    | bulan yang sudah lewat sementara beranda sudah ganti.
    |
    | Setiap kali gelombang berganti, ubah di sini saja. Format tanggal dan
    | status buka/tutup dihitung oleh App\Support\Pendaftaran.
    |
    */

    'gelombang' => 'Gelombang 4',
    'jalur' => 'Jalur Reguler',

    // Gelombang tertinggi yang boleh dicatat pada data mahasiswa.
    //
    // 255 adalah kapasitas kolom users.gelombang yang bertipe tinyint unsigned
    // — jadi ini batas nyata penyimpanannya, bukan aturan bisnis. Angka ini
    // pernah disetel 10 berdasarkan dugaan, dan itu menolak data gelombang 12
    // yang sebenarnya sah. Jangan diturunkan tanpa alasan yang pasti.
    'gelombang_maksimal' => 255,

    // Banyaknya pilihan yang disiapkan pada dropdown template Excel. Hanya
    // demi kenyamanan mengisi: angka di luar daftar tetap boleh diketik,
    // karena dropdown-nya memakai peringatan, bukan penolakan.
    'gelombang_dropdown' => 30,

    // Jalur masuk mahasiswa, dicatat pada data tiap mahasiswa dan diisi lewat
    // impor massal maupun form admin.
    //
    // Daftar tertutup, berbeda dari gelombang: jalur masuk ditetapkan kampus
    // dan jumlahnya memang terbatas, jadi isian bebas hanya akan melahirkan
    // "Alih Jenjang", "alih jenjang", dan "Alih jenjang" untuk hal yang sama.
    // Menambah jalur cukup di sini — dropdown template Excel, form admin, dan
    // aturan validasinya semua membacanya dari daftar ini.
    //
    // Urutannya bukan alfabetis melainkan menurut banyaknya pemakai, supaya
    // yang paling sering dipilih berada paling atas.
    'jalur_masuk' => [
        'Reguler',
        'Alih Jenjang dan Transfer',
        'Beasiswa',
    ],

    // Jalur masuk yang TIDAK berhak mengajukan cashback.
    //
    // Cashback adalah pengembalian sebagian biaya yang dibayar mahasiswa saat
    // mendaftar lewat kode referal. Penerima beasiswa tidak membayar biaya itu,
    // jadi tidak ada yang bisa dikembalikan — menampilkan formulirnya hanya
    // membuat ia mengisi sesuatu yang pasti ditolak.
    //
    // Berupa daftar, bukan satu nilai, supaya jalur bebas-biaya berikutnya
    // cukup ditambahkan di sini. Nilainya harus sama persis dengan yang ada di
    // 'jalur_masuk' di atas; kecocokannya dijaga oleh tests/Feature/JalurMasukTest.php.
    //
    // Mahasiswa yang jalur masuknya BELUM terisi tidak termasuk di sini, dan
    // itu memang disengaja: data lama jalur masuknya kosong, dan menutup
    // cashback atas dasar data yang tidak pernah dicatat akan menolak orang
    // yang sebenarnya berhak.
    'jalur_tanpa_cashback' => [
        'Beasiswa',
    ],

    // Tanggal dalam format Y-m-d. Hari terakhir ikut terhitung sebagai buka.
    //
    // PERIODE INI MELEWATI PERGANTIAN TAHUN. Perhatikan tahun pada 'selesai':
    // 2027, bukan 2026. Salah tahun di sini tidak memunculkan galat apa pun —
    // bannernya hanya diam-diam mengaku "Pendaftaran Ditutup" sejak hari
    // pertama, sebab 7 Januari 2026 sudah lewat.
    'mulai' => '2026-12-25',
    'selesai' => '2027-01-07',

    'biaya' => 175000,

    'portal' => 'https://pmb.unsia.ac.id',

];
