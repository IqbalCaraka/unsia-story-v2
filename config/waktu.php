<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zona waktu tampilan
    |--------------------------------------------------------------------------
    |
    | Waktu disimpan dalam UTC — itu bawaan Laravel dan sengaja dibiarkan,
    | sebab UTC tidak pernah berganti dan tidak kenal daylight saving, jadi
    | tidak ada baris lama yang maknanya bergeser kalau suatu saat server
    | pindah negara.
    |
    | Yang diubah hanya cara menampilkannya. Mengganti config('app.timezone')
    | menjadi Asia/Jakarta akan membuat SELURUH baris lama terbaca tujuh jam
    | lebih awal daripada kejadian sebenarnya, karena baris-baris itu ditulis
    | sebagai UTC — jadi jangan ditempuh.
    |
    | Lihat App\Support\Waktu untuk pemakaiannya.
    |
    */

    'zona' => env('WAKTU_ZONA', 'Asia/Jakarta'),

    // Dicantumkan di belakang jam supaya tidak ada yang bertanya-tanya waktu
    // siapa yang sedang dibaca — terutama saat selisih menit jadi penting,
    // misalnya menilai pengajuan mana yang lebih dulu masuk.
    'label' => env('WAKTU_LABEL', 'WIB'),

    // Nama bulan mengikuti bahasa situs. Tanpa ini Carbon selalu memulangkan
    // nama Inggris, sehingga "Des" tertulis "Dec" di tengah halaman yang
    // seluruhnya berbahasa Indonesia.
    'lokal' => env('WAKTU_LOKAL', 'id'),

];
