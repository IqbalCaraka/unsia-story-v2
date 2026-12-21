<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Token bot
    |--------------------------------------------------------------------------
    |
    | Didapat dari @BotFather di Telegram. Tanpa token, seluruh fitur ini diam:
    | tidak ada permintaan keluar, tidak ada galat, dan formulir callback tetap
    | berjalan seperti biasa. Itu yang membuatnya aman dipasang lebih dulu dan
    | dinyalakan belakangan.
    |
    | TOKEN INI SETARA PASSWORD BOT. Siapa pun yang memegangnya bisa membaca
    | dan mengirim pesan atas nama bot, jadi ia hanya tinggal di .env — tidak
    | pernah di repositori.
    |
    */

    'token' => env('TELEGRAM_BOT_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Saklar pengiriman
    |--------------------------------------------------------------------------
    |
    | Dipisahkan dari ketiadaan token supaya notifikasinya bisa dimatikan
    | sementara — misalnya saat uji coba atau saat ada gangguan — tanpa
    | mencabut token dan kehilangan daftar penerimanya.
    |
    */

    'aktif' => env('TELEGRAM_AKTIF', true),

    /*
    |--------------------------------------------------------------------------
    | Kode pendaftaran penerima
    |--------------------------------------------------------------------------
    |
    | BOT TELEGRAM TIDAK BISA MENGIRIM PESAN KE NOMOR TELEPON. Pengirimannya
    | selalu ke "chat id", dan chat id baru ada setelah orangnya membuka bot
    | itu sendiri lalu menekan Start. Itu aturan Telegram, bukan batasan di
    | sini: tanpanya, siapa pun yang tahu nomor seseorang bisa mengirimi dia
    | pesan dari bot mana pun.
    |
    | Karena itu pendaftarannya dibalik: calon penerima mengirim
    | "/daftar <kode>" ke botnya, dan kodenya yang menentukan apakah ia berhak.
    | Dengan begitu tidak ada yang perlu mencari chat id-nya sendiri — bagian
    | yang paling sering membuat orang menyerah saat memasang bot Telegram.
    |
    | Diturunkan dari APP_KEY supaya tidak ada satu pengaturan lagi yang harus
    | diisi, tetapi tetap bisa ditimpa lewat .env kalau kodenya perlu diganti
    | karena terlanjur tersebar.
    |
    */

    'kode_daftar' => env('TELEGRAM_KODE_DAFTAR'),

    /*
    |--------------------------------------------------------------------------
    | Rahasia webhook
    |--------------------------------------------------------------------------
    |
    | Telegram mengirimkannya kembali di header X-Telegram-Bot-Api-Secret-Token
    | pada setiap permintaan masuk. Tanpa pemeriksaan ini, alamat webhook-nya
    | adalah tombol terbuka: siapa pun yang menebaknya bisa menandai permintaan
    | callback sebagai sudah dihubungi, dan daftar kerjanya jadi bohong.
    |
    | Ikut diturunkan dari APP_KEY, dengan konteks berbeda dari kode pendaftaran
    | supaya bocornya yang satu tidak membocorkan yang lain.
    |
    */

    'rahasia_webhook' => env('TELEGRAM_RAHASIA_WEBHOOK'),

    /*
    |--------------------------------------------------------------------------
    | Batas isi daftar "/belum"
    |--------------------------------------------------------------------------
    |
    | Telegram menolak pesan di atas 4096 aksara, dan satu permintaan callback
    | memakan sekitar 150 aksara beserta tombolnya. Dipotong di angka ini, lalu
    | sisanya disebut sebagai jumlah — daftar yang gagal terkirim sama sekali
    | lebih buruk daripada daftar yang dipotong.
    |
    */

    'maks_daftar' => 10,

    /*
    |--------------------------------------------------------------------------
    | Batas waktu permintaan keluar
    |--------------------------------------------------------------------------
    |
    | Pengirimannya menumpang pada permintaan HTTP pengunjung yang baru saja
    | mengisi formulir, sebab server ini tidak punya pekerja antrean. Jadi
    | batasnya harus pendek: Telegram yang sedang lambat tidak boleh membuat
    | pengunjung menunggu di halaman yang seakan menggantung.
    |
    */

    'batas_detik' => 5,
    'batas_sambung_detik' => 3,

];
