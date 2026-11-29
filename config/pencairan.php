<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pencairan cashback
    |--------------------------------------------------------------------------
    |
    | Jalur utamanya transfer bank. E-wallet hanya untuk mahasiswa yang tidak
    | punya rekening atas nama sendiri, dan pencairannya diurus manual lewat
    | WhatsApp — karena itu daftarnya pendek dan terpisah.
    |
    | Dipakai dropdown di halaman cashback sekaligus jadi aturan validasinya,
    | supaya daftar yang dilihat mahasiswa dan daftar yang diterima server
    | tidak pernah berbeda.
    |
    | Urutannya sengaja tidak alfabetis: bank yang paling banyak dipakai
    | ditaruh di atas supaya langsung terlihat tanpa menggulir. Sisanya
    | menyusul, dan bank daerah di bagian akhir karena jarang dicari.
    | Dropdown-nya bisa dicari, jadi urutan ini hanya soal yang terlihat
    | lebih dulu, bukan satu-satunya cara menemukan bank.
    |
    | Menambah bank: sisipkan namanya pada posisi yang sesuai, memakai nama
    | yang dikenal pengguna — bukan nama hukumnya. "BRI" lebih dikenal
    | daripada "Bank Rakyat Indonesia (Persero) Tbk", dan nama inilah yang
    | tampil di riwayat pengajuan serta dibaca admin saat mentransfer.
    |
    */

    // E-wallet yang dilayani untuk pencairan manual. Pendek dengan sengaja:
    // tiap pengajuan e-wallet ditangani admin satu per satu lewat WhatsApp,
    // jadi menambah pilihan berarti menambah pekerjaan manual.
    'ewallet' => ['GoPay', 'DANA'],

    // Pilihan terakhir di dropdown bank. Mahasiswa yang banknya tidak
    // tercantum mengetik sendiri namanya, jadi daftar di bawah tidak perlu
    // lengkap sempurna untuk tetap bisa dipakai semua orang.
    'bank_lainnya' => 'Bank lainnya',

    'bank' => [

        // Paling banyak dipakai.
        'Mandiri',
        'BRI',
        'BCA',
        'BNI',
        'BTN',
        'BSI',

        // Swasta & asing.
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

        // Bank digital.
        'Seabank',
        'Bank Jago',
        'blu by BCA Digital',
        'Allo Bank',
        'Superbank',
        'Bank Neo Commerce',
        'Krom Bank',
        'Bank Saqu',
        'LINE Bank',

        // Bank pembangunan daerah.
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

];
