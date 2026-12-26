<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kode Referal & Nilai Manfaatnya
    |--------------------------------------------------------------------------
    |
    | Dipakai oleh simulasi biaya di beranda, yang menghitung angkanya alih-alih
    | menuliskannya. Angka yang sama masih ditulis sebagai prosa di beberapa
    | halaman; tests/Feature/SimulasiBiayaTest.php memeriksa bahwa prosa itu
    | tetap sesuai dengan nilai di sini, supaya keduanya tidak bisa menyimpang
    | diam-diam seperti yang pernah terjadi.
    |
    */

    'kode' => 'unsia.my.id',

    /*
    |--------------------------------------------------------------------------
    | Kapan Kodenya Diisi, dan Kode Mana untuk Jalur Mana
    |--------------------------------------------------------------------------
    |
    | DITULIS SEKALI DI SINI karena pernah salah di LIMA halaman sekaligus.
    | Kelimanya menyebut "sebelum membayar UKT", padahal kolom referralnya baru
    | muncul saat melengkapi biodata — yang terjadi SESUDAH biaya pendaftaran
    | dibayar, jauh sebelum UKT.
    |
    | Salahnya mahal dan tidak kelihatan. Calon mahasiswa yang menunggu sampai
    | tagihan UKT muncul akan melewatkan kolomnya sama sekali, kehilangan
    | potongan dan cashback Rp600.000, dan tidak ada yang bisa memperbaikinya
    | setelah pendaftarannya terkunci. Tidak ada galat, tidak ada keluhan —
    | yang ada hanya cashback yang tidak pernah diajukan.
    |
    | tests/Feature/ReferralTest.php menolak kalimat "sebelum membayar UKT"
    | muncul lagi di berkas Blade mana pun.
    |
    */
    'waktu_isi' => 'saat melengkapi biodata, setelah membayar biaya pendaftaran',

    // Kode mana untuk jalur mana. Kuncinya adalah kodenya sendiri.
    //
    // unsia.my.id BUKAN "semua jalur", meski sempat ditulis begitu: ASN, TNI,
    // dan Polri yang masuk lewat Alih Jenjang memakai kode yang berbeda, dan
    // yang memakai kode keliru tidak mendapat apa-apa.
    'jalur' => [
        'unsia.my.id' => 'PMB Jalur Reguler dan Alih Jenjang/Transfer Kuliah (Umum/Swasta)',
        'unsia.tubel' => 'PMB Jalur Alih Jenjang (Khusus ASN/TNI/Polri)',
    ],

    'ukt' => 3_000_000,

    // Potongan UKT dari UNSIA.
    'potongan' => 500_000,

    // Cashback dari UNSIA Story — pihak yang membayarnya berbeda dari potongan
    // di atas, jadi keduanya tidak boleh digabung jadi satu angka.
    'cashback' => 100_000,

    'cicilan' => [
        'jumlah' => 3,

        // Pada skema cicilan, potongan dan cashback sama-sama baru diproses di
        // cicilan terakhir — bukan dibagi rata ke setiap cicilan.
        'diproses_pada' => 3,
    ],

];
