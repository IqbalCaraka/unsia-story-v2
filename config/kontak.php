<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kontak
    |--------------------------------------------------------------------------
    |
    | Satu-satunya sumber data kontak yang tampil di situs. Sebelumnya nilai
    | ini ditulis ulang di sembilan berkas Blade, dan nomor yang ditampilkan
    | ke pengunjung sempat beda satu digit dari nomor di dalam tautan wa.me
    | selama berbulan-bulan tanpa terdeteksi. Ubah di sini saja, jangan lagi
    | langsung di Blade.
    |
    */

    // Penanggung jawab usaha. Nomor ini TIDAK dipakai untuk tombol WhatsApp.
    'bisnis' => [
        'nama' => 'Dianto Adwoko Sudarwono',
        'email' => 'info@unsia.my.id',
        'telepon' => '+62 811-2014-086',
    ],

    // Layanan pelanggan. SEMUA tombol dan tautan WhatsApp di situs mengarah
    // ke nomor ini.
    //
    // 'telepon' -> untuk dibaca pengunjung
    // 'wa'      -> untuk tautan wa.me: kode negara tanpa "+", tanpa "0", tanpa pemisah
    //
    // Keduanya harus merujuk satu nomor yang sama. Kalau salah satu diubah,
    // ubah juga yang lain; kecocokannya dijaga oleh tests/Feature/KontakTest.php.
    'cs' => [
        'nama' => 'Lia',
        'telepon' => '+62 813-333-1686',
        'wa' => '628133331686',
    ],

    // Khusus urusan pencairan cashback, dan hanya dipakai di halaman cashback.
    //
    // Nomornya sengaja terpisah dari CS: yang menghubungi ke sini adalah
    // mahasiswa yang cashback-nya sudah ditandai dibayar tetapi uangnya tidak
    // kunjung masuk. Aduan itu perlu ditangani orang yang memegang pembayaran
    // dan bisa memeriksa bukti transfernya — bukan ikut mengantre bersama
    // pertanyaan calon mahasiswa.
    //
    // Aturan 'telepon' dan 'wa' sama seperti di atas: satu nomor, dua bentuk.
    'cashback' => [
        'telepon' => '+62 852-2126-9336',
        'wa' => '6285221269336',
    ],


    // Rentang waktu yang bisa dipilih pengunjung saat minta dihubungi.
    //
    // Dipakai bersama oleh form di beranda, halaman Minta Dihubungi, dan
    // aturan validasinya. Sebelumnya daftar ini ditulis langsung di Blade
    // beranda dan tidak diperiksa sama sekali di server, sehingga nilai apa
    // pun yang dikirim akan tersimpan apa adanya — termasuk jam yang tidak
    // pernah ditawarkan.
    'rentang_waktu' => [
        '08:00 - 10:00',
        '10:00 - 12:00',
        '12:00 - 14:00',
        '14:00 - 16:00',
        '16:00 - 18:00',
        '18:00 - 20:00',
        '20:00 - 22:00',
    ],

    // Pesan pembuka tombol "Follow up" di /admin/konversi.
    //
    // Penanda :nama, :cs, dan :prodi diganti dengan data prospeknya. Ditaruh di
    // sini, bukan di Blade, supaya kalimatnya bisa diubah tanpa menyentuh kode —
    // ini teks pemasaran, dan yang paling sering mengubahnya bukan pemrogram.
    //
    // DUA BENTUK, bukan satu dengan prodi yang mungkin kosong. Prospek yang
    // mata kuliahnya tidak ketemu padanan tidak punya prodi untuk disebut, dan
    // kalimat berisi "cocok ke prodi ." terbaca seperti pesan salah kirim —
    // justru ke orang yang paling perlu diyakinkan.
    'follow_up_konversi' => [
        'ada_prodi' => 'Halo :nama, saya :cs dari UNSIA Story. Terima kasih sudah mencoba cek konversi mata kuliah di unsia.my.id. Dari mata kuliah yang Anda isi, hasilnya paling cocok ke prodi :prodi. Boleh saya bantu jelaskan langkah pendaftaran dan perkiraan SKS yang bisa dikonversi?',
        'tanpa_prodi' => 'Halo :nama, saya :cs dari UNSIA Story. Terima kasih sudah mencoba cek konversi mata kuliah di unsia.my.id. Mata kuliah yang Anda isi belum ketemu padanannya di sistem kami, tapi itu belum tentu berarti tidak bisa dikonversi. Boleh saya bantu periksa satu per satu?',
    ],

    // 'baris' dipakai saat alamat ditampilkan bertingkat (halaman Tentang),
    // 'satu_baris' saat harus memadat dalam satu kalimat (footer, disclaimer).
    'alamat' => [
        'baris' => [
            'PERUM WAHANA PONDOK GEDE BLOK Q. 1 NO. 32',
            'Desa/Kelurahan Jatisari, Kecamatan Jatiasih',
            'Kota Bekasi, Provinsi Jawa Barat',
        ],
        'satu_baris' => 'PERUM WAHANA PONDOK GEDE BLOK Q. 1 NO. 32, Desa/Kelurahan Jatisari, Kecamatan Jatiasih, Kota Bekasi, Provinsi Jawa Barat',
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Permintaan Form Minta Dihubungi
    |--------------------------------------------------------------------------
    |
    | Berapa kali satu alamat IP boleh mengirim form dalam satu jam.
    |
    | Isi 0 di .env untuk MEMATIKANNYA sementara — berguna saat menguji
    | pelacakan konversi iklan, yang menuntut pengiriman berkali-kali:
    |
    |     MINTA_DIHUBUNGI_BATAS=0
    |
    | Hapus baris itu dari .env untuk kembali ke lima per jam. Jangan
    | dibiarkan 0 setelah pengujian selesai: form ini terbuka tanpa login,
    | dan tanpa pembatas satu orang bisa memenuhi daftar kerja admin dengan
    | ratusan baris dalam hitungan menit.
    |
    */
    'batas_minta_dihubungi' => env('MINTA_DIHUBUNGI_BATAS', 5),

];
