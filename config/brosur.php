<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brosur
    |--------------------------------------------------------------------------
    |
    | Satu-satunya sumber berkas brosur. Sebelumnya nama berkasnya ditulis ulang
    | di tiga tempat — beranda, menu navbar, dan tombol melayang di footer —
    | sehingga mengganti brosur tahun depan menuntut tiga suntingan, dan satu
    | saja yang terlewat akan menunjuk berkas yang sudah tidak ada.
    |
    | Nama berkasnya mengandung SPASI dan huruf kapital semua. Dibiarkan apa
    | adanya supaya cocok dengan berkas yang sudah ada di server; asset() yang
    | mengurus penyandiannya menjadi %20 saat dijadikan URL.
    |
    */

    'berkas' => 'assets/document/BROSUR UNSIA TERBARU 2026.pdf',

    /*
    | Nama berkas yang diterima pengunjung saat mengunduh.
    |
    | Tanpa ini peramban memakai nama aslinya — berspasi dan berhuruf kapital
    | semua — yang di folder unduhan orang terlihat seperti berkas sampah.
    */
    'nama_unduhan' => 'Brosur-UNSIA-2026.pdf',

    /*
    | Nama yang tampil di judul halaman, hero, dan remah roti.
    |
    | Tanpa tahun. Tahunnya tetap ada di nama berkas unduhan, tetapi di judul
    | halaman ia hanya membuat alamat yang dibagikan orang terlihat kedaluwarsa
    | begitu tahun berganti — padahal brosurnya sendiri sudah diperbarui.
    */
    'judul' => 'Brosur UNSIA',

    /*
    | Pustaka penampil PDF.
    |
    | PDF.js, BUKAN <iframe> atau <embed>. Peramban ponsel tidak bisa
    | diandalkan menampilkan PDF di dalam halaman: Samsung Internet — yang
    | pemakainya banyak di Indonesia — tidak menampilkannya sama sekali, dan
    | pada sebagian peramban Android lain embed-nya berubah menjadi unduhan
    | atau membuka aplikasi lain. Padahal justru di ponsel brosur ini paling
    | sering dibuka.
    |
    | PDF.js menggambar tiap halaman ke canvas, jadi hasilnya tidak bergantung
    | pada dukungan PDF bawaan peramban sama sekali.
    |
    | Versinya dikunci persis. Memakai "latest" berarti tampilan brosur bisa
    | berubah atau rusak oleh rilis pustaka yang tidak pernah kita minta.
    */
    'pdfjs' => [
        'skrip' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
        'pekerja' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js',
    ],

];
