<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar bank untuk pencairan cashback
    |--------------------------------------------------------------------------
    |
    | Dipakai dropdown di halaman cashback sekaligus jadi aturan validasinya,
    | supaya daftar yang dilihat mahasiswa dan daftar yang diterima server
    | tidak pernah berbeda.
    |
    | Urutannya sengaja tidak alfabetis: bank yang paling banyak dipakai
    | ditaruh di atas supaya mahasiswa tidak perlu menggulir jauh. Di bawahnya
    | bank daerah, yang panjang daftarnya tetapi jarang dicari.
    |
    | Menambah bank: tulis namanya di kelompok yang sesuai, sesuai nama yang
    | dikenal pengguna — bukan nama hukumnya. "BRI" lebih dikenal daripada
    | "Bank Rakyat Indonesia (Persero) Tbk", dan nama inilah yang tampil di
    | riwayat pengajuan serta dibaca admin saat mentransfer.
    |
    */

    // Pilihan terakhir di dropdown. Mahasiswa yang banknya tidak tercantum
    // mengetik sendiri namanya, jadi daftar ini tidak perlu lengkap sempurna
    // untuk tetap bisa dipakai semua orang.
    'lainnya' => 'Bank lainnya',

    'kelompok' => [

        'Bank terbesar' => [
            'Mandiri',
            'BRI',
            'BCA',
            'BNI',
            'BTN',
            'BSI',
        ],

        'Bank swasta & asing' => [
            'CIMB Niaga',
            'Danamon',
            'Permata',
            'Panin',
            'OCBC',
            'Maybank',
            'Mega',
            'UOB',
            'Sinarmas',
            'BTPN',
            'KB Bank (Bukopin)',
            'Muamalat',
            'Mega Syariah',
            'HSBC',
            'Commonwealth',
            'Bank Jasa Jakarta',
            'Bank Victoria',
            'Bank Artha Graha',
            'Bank Ganesha',
            'Bank Mayapada',
        ],

        'Bank digital' => [
            'Seabank',
            'Bank Jago',
            'blu by BCA Digital',
            'Allo Bank',
            'Superbank',
            'Bank Neo Commerce',
            'Krom Bank',
            'Bank Saqu',
            'LINE Bank',
        ],

        'Bank daerah (BPD)' => [
            'Bank DKI',
            'bank bjb',
            'Bank Jateng',
            'Bank Jatim',
            'Bank BPD DIY',
            'Bank Banten',
            'Bank Aceh Syariah',
            'Bank Sumut',
            'Bank Nagari (Sumbar)',
            'Bank Riau Kepri Syariah',
            'Bank Jambi',
            'Bank Sumsel Babel',
            'Bank Bengkulu',
            'Bank Lampung',
            'Bank BPD Bali',
            'Bank NTB Syariah',
            'Bank NTT',
            'Bank Kalbar',
            'Bank Kalselindo',
            'Bank Kalteng',
            'Bank Kaltimtara',
            'Bank Sulselbar',
            'Bank SulutGo',
            'Bank Sulteng',
            'Bank Sultra',
            'Bank Maluku Malut',
            'Bank Papua',
        ],

    ],

];
