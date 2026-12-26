<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bantuan Pendidikan — UNSIA Story Support
    |--------------------------------------------------------------------------
    |
    | Satu-satunya sumber isi halaman /bantuan-pendidikan. Teks tanya-jawab di
    | bawah disalin apa adanya dari "FAQ Final.xlsx" milik pemilik situs, tanpa
    | diubah susunan kalimatnya — berkas itulah yang berlaku kalau suatu saat
    | ada beda bunyi antara halaman ini dan jawaban tim.
    |
    | Besaran bantuan dan jumlah penerima SENGAJA tidak disebut di mana pun.
    | Keduanya baru diumumkan saat periode dibuka, dan FAQ nomor 3 serta 28
    | menyatakannya sendiri. Jangan menambahkannya ke halaman ini.
    |
    */

    // Dipakai di judul halaman dan penyebutan resminya.
    'nama' => 'Bantuan Pendidikan — UNSIA Story Support',
    'nama_pendek' => 'Bantuan Pendidikan',

    // Syarat nilai. Ditulis di satu tempat supaya prosa di halaman tidak bisa
    // menyimpang dari angka yang dipakai FAQ.
    'ips_minimal' => '3,50',
    'skala_nilai' => '4,00',

    // Kode referral yang berhak ikut.
    'kode' => ['unsia.my.id', 'unsia.tubel'],

    /*
    | Tahapan program, dari sisi mahasiswa. Dipakai menggambar alur di
    | halaman. Urutannya mengikuti FAQ nomor 16, 19, 26, 30, 36, dan 38.
    */
    'tahapan' => [
        [
            'judul' => 'Daftar pakai kode referral',
            // unsia.tubel punya dua syarat, bukan satu. Kalimat ini sempat
            // menyebut keaparaturan saja, sehingga ASN jalur Reguler terbaca
            // berhak memakainya - padahal kode itu hanya berlaku di jalur
            // Alih Jenjang dan Transfer, dan kode yang tidak terpakai baru
            // ketahuan setelah UKT dibayar.
            // "Saat melengkapi biodata", bukan "saat mendaftar". Kolomnya baru
            // muncul di tahap itu - sesudah biaya pendaftaran dibayar - dan
            // kalimat yang longgar membuat orang mencarinya di layar pertama
            // lalu menyimpulkan kolomnya tidak ada. Kalimat utuhnya ada di
            // config/referral.php; di sini ditulis menyatu dengan kalimatnya
            // sendiri karena berkas ini dibaca sebagai teks jadi, bukan Blade.
            'teks' => 'Di pmb.unsia.ac.id, isi kolom kode referral dengan unsia.my.id saat melengkapi biodata, setelah membayar biaya pendaftaran. Khusus ASN, TNI, dan Polri yang masuk lewat jalur Alih Jenjang dan Transfer, pakai unsia.tubel.',
            'ikon' => 'fa-ticket',
        ],
        [
            'judul' => 'Jalani semester 1',
            'teks' => 'Kumpulkan Indeks Prestasi Semester minimal 3,50 dari skala 4,00. Nilai inilah yang menjadi syarat utamanya.',
            'ikon' => 'fa-book-open',
        ],
        [
            'judul' => 'Ajukan di semester 2',
            'teks' => 'Begitu periode dibuka, menu pengajuan muncul di akun unsia.my.id. Isi nilai IPS dan unggah tangkapan layar KHS semester 1.',
            'ikon' => 'fa-file-arrow-up',
        ],
        [
            'judul' => 'Berkas diperiksa',
            'teks' => 'Kelengkapan dan keabsahannya diperiksa, lalu dicocokkan dengan data pendaftaran Anda.',
            'ikon' => 'fa-magnifying-glass',
        ],
        [
            'judul' => 'Wawancara singkat',
            'teks' => 'Panggilan video 10 sampai 15 menit. Anda membuka sendiri portal kampus untuk menunjukkan nilai aslinya. Bukan tes pengetahuan.',
            'ikon' => 'fa-video',
        ],
        [
            'judul' => 'Penetapan dan penyaluran',
            'teks' => 'Hasilnya disampaikan lewat akun Anda, baik yang ditetapkan maupun tidak. Penerima mendapat bantuan untuk meringankan biaya kuliah.',
            'ikon' => 'fa-hand-holding-heart',
        ],
    ],

    /*
    | Tanya-jawab, disalin dari FAQ Final.xlsx dan dikelompokkan menurut
    | nomornya. Pengelompokan hanya untuk tampilan; nomor dan isinya tidak
    | diubah.
    */
    'faq' => [
        [
            'no' => 1,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Apa itu Bantuan Pendidikan UNSIA Story?',
            'jawab' => 'UNSIA Story Support merupakan Bantuan Dana Pendidikan dari UNSIA Story untuk mahasiswa Universitas Siber Asia yang mendaftar menggunakan kode referral "unsia.my.id " dan "unsia.tubel" serta memenuhi syarat prestasi, diberikan satu kali pada semester 2 kak.',
        ],
        [
            'no' => 2,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Apakah ini program dari kampus?',
            'jawab' => 'UNSIA Story Support merupakan program internal UNSIA Story sendiri. Universitas Siber Asia tidak membiayai dan tidak ikut menentukan penerimanya walaupun UNSIA Story merupakan media pemasaran digital dari kampus kak.',
        ],
        [
            'no' => 3,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Berapa besar bantuannya?',
            'jawab' => 'Besaran bantuan dana pendidikan akan disampaikan menyusul pada saat periode program telah dibuka beserta syarat dan ketentuan yang berlaku ya kak.',
        ],
        [
            'no' => 4,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Uangnya dari mana?',
            'jawab' => 'Pendanaan berasal dari UNSIA Story',
        ],
        [
            'no' => 5,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Apa bedanya dengan cashback Rp100.000?',
            'jawab' => 'Cashback diberikan kepada semua pengguna kode referral tanpa syarat nilai dan tanpa seleksi. Sedangkan bantuan dana pendidikan memiliki syarat prestasi, diajukan sendiri oleh mahasiswa, dan diproses per periode program kak.',
        ],
        [
            'no' => 6,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Apakah saya bisa menerima keduanya?',
            'jawab' => 'Bisa kak tidak menjadi masalah, kedua program tersebut berjalan terpisah dan tidak saling menggugurkan ya kak.',
        ],
        [
            'no' => 7,
            'kelompok' => 'Tentang Program',
            'tanya' => 'Apakah program ini dibuka setiap periode?',
            'jawab' => 'Program bantuan dana pendidikan dibuka setiap periode tetapi hanya berlaku untuk membantu mahasiswa baru pengguna kode referal kami pada semester kedua saja kak.',
        ],
        [
            'no' => 8,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Siapa yang boleh mengajukan?',
            'jawab' => 'Program ini khusus untuk mahasiswa aktif Universitas Siber Asia yang tercatat mendaftar memakai kode referral unsia.my.id atau unsia.tubel, sedang menempuh semester 2, dan memiliki Indeks Prestasi semester 1 minimal 3,5 dari skala 4,0.',
        ],
        [
            'no' => 9,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Berapa nilai minimal yang disyaratkan?',
            'jawab' => 'IPS semester 1 minimal 3,50 dari skala 4,00.',
        ],
        [
            'no' => 10,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'IPS saya 3,49. Apakah masih bisa diajukan?',
            'jawab' => 'Belum memenuhi syarat. Batas minimal berlaku sama bagi seluruh pengaju dan tidak dibulatkan.',
        ],
        [
            'no' => 11,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Apa itu IPS, dan apa bedanya dengan IPK?',
            'jawab' => 'IPS adalah indeks prestasi satu semester, sedangkan IPK adalah rata-rata seluruh semester yang sudah ditempuh. Yang dipakai program ini adalah IPS semester 1. Bagi mahasiswa yang baru menyelesaikan satu semester, keduanya umumnya bernilai sama.',
        ],
        [
            'no' => 12,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Saya mendaftar tanpa kode referral UNSIA Story. Apakah bisa ikut?',
            'jawab' => 'Mohon maaf belum bisa bergabung dengan program bantuan dana pendidikan karena program ini khusus bagi mahasiswa yang mendaftar menggunakan kode referral UNSIA Story ya kak.',
        ],
        [
            'no' => 13,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Saya lupa apakah tercatat memakai kode referral. Bagaimana mengeceknya?',
            'jawab' => 'Kakak bisa login ke pmb.unsia.ac.id kemudian masuk ke menu biodata dan di scroll sampai bagian bawah, pada bagian kode referal/referensi bisa dilihat kode yang dimasukkan.',
        ],
        [
            'no' => 14,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Saya mahasiswa alih jenjang atau transfer. Apakah boleh ikut?',
            'jawab' => 'Boleh, sepanjang tercatat mendaftar memakai kode referral UNSIA Story, sedang menempuh semester 2 di UNSIA, dan telah memiliki IPS semester 1 dari UNSIA.',
        ],
        [
            'no' => 15,
            'kelompok' => 'Siapa yang Berhak',
            'tanya' => 'Saya sudah semester 3 atau lebih. Apakah masih bisa?',
            'jawab' => 'Tidak. Pengajuan hanya dibuka bagi mahasiswa yang sedang menempuh semester 2.',
        ],
        [
            'no' => 16,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Kapan saya bisa mengajukan?',
            'jawab' => 'Pada saat Anda menempuh semester 2, di dalam periode pengajuan yang diumumkan. Tanggal pastinya disampaikan sebelum periode dibuka.',
        ],
        [
            'no' => 17,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Di mana pengajuannya dilakukan?',
            'jawab' => 'Melalui akun Anda di unsia.my.id. Menu pengajuan muncul saat periode dibuka dan tertutup kembali setelah periode berakhir.',
        ],
        [
            'no' => 18,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Saya belum punya akun unsia.my.id. Bagaimana?',
            'jawab' => 'Buka halaman Buat Akun di unsia.my.id. Data Anda akan terdaftar ketika perkuliahan semester 1 telah berjalan',
        ],
        [
            'no' => 19,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Data apa saja yang harus saya isi dan unggah?',
            'jawab' => 'Anda mengisi nilai IPS semester 1, lalu mengunggah buktinya berupa tangkapan layar KHS semester 1 dari portal resmi UNSIA. Nomor WhatsApp aktif juga diminta agar kami dapat menghubungi Anda.',
        ],
        [
            'no' => 20,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Bukti seperti apa yang diterima?',
            'jawab' => 'Tangkapan layar KHS semester 1 dari portal resmi kampus, yang dalam satu gambar memperlihatkan nama, NIM, nilai IPS, serta nama atau alamat portalnya.',
        ],
        [
            'no' => 21,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Bolehkah gambarnya saya potong agar hanya nilainya yang terlihat?',
            'jawab' => 'Tidak. Bukti yang dipotong hingga identitas dan sumbernya tidak terlihat tidak dapat diverifikasi, dan Anda akan diminta mengunggah ulang.',
        ],
        [
            'no' => 22,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Format dan ukuran berkas apa yang diterima?',
            'jawab' => 'JPG, PNG, atau PDF, dengan ukuran maksimal 5 MB.',
        ],
        [
            'no' => 23,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Saya salah mengisi nilai. Apakah bisa diperbaiki?',
            'jawab' => 'Selama periode pengajuan masih berlangsung, Anda dapat memperbaikinya sendiri melalui akun. Setelah periode ditutup, hubungi UNSIA Story. Nilai yang berlaku adalah yang tertera pada bukti.',
        ],
        [
            'no' => 24,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Berkas saya diminta diperbaiki. Berapa lama batas waktunya?',
            'jawab' => '2x24 jam sejak pemberitahuan disampaikan. Apabila dalam tenggat itu tidak ada perbaikan, pengajuan dinyatakan tidak dapat diproses.',
        ],
        [
            'no' => 25,
            'kelompok' => 'Cara Mengajukan',
            'tanya' => 'Saya terlambat mengajukan. Apakah masih bisa?',
            'jawab' => 'Tidak. Penutupan periode berlaku sama bagi seluruh pengaju.',
        ],
        [
            'no' => 26,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Bagaimana pengajuan saya diproses?',
            'jawab' => 'Berkas Anda diperiksa kelengkapan dan keabsahannya, lalu dicocokkan dengan data pendaftaran Anda. Pengajuan yang lolos pemeriksaan itu dilanjutkan ke wawancara singkat untuk menunjukkan dokumen asli KHS semester 1, baru kemudian masuk ke tahap penetapan.',
        ],
        [
            'no' => 27,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Apakah memenuhi syarat berarti pasti menerima?',
            'jawab' => 'Tidak. Memenuhi syarat adalah tahap pertama. Penetapan penerima dilakukan setelah seluruh pengajuan pada periode tersebut selesai diperiksa, dengan mempertimbangkan keabsahan bukti dan ketersediaan dana pada periode berjalan.',
        ],
        [
            'no' => 28,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Berapa orang yang akan menerima?',
            'jawab' => 'Jumlah penerima tidak ditetapkan di muka dan dapat berbeda pada setiap periode. Yang ditetapkan di muka adalah syarat dan besaran bantuannya.',
        ],
        [
            'no' => 29,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Apakah nilai saya dibandingkan dengan pengaju lain?',
            'jawab' => 'Syarat IPS 3,50 berlaku sebagai batas minimal, bukan sebagai perlombaan. Meskipun demikian, nilai dapat menjadi salah satu pertimbangan dalam penetapan apabila diperlukan.',
        ],
        [
            'no' => 30,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Apakah saya akan diwawancara?',
            'jawab' => 'Ya. Pengaju yang berkasnya lolos pemeriksaan awal akan diminta mengikuti wawancara singkat untuk menunjukkan dokumen asli KHS semester 1. Wawancara dilakukan daring melalui panggilan video, dan Anda membuka sendiri portal resmi kampus pada saat itu agar nilainya dapat dipastikan keasliannya.',
        ],
        [
            'no' => 31,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Apa yang perlu saya siapkan untuk wawancara?',
            'jawab' => 'Cukup perangkat berkamera, jaringan yang memadai, dan akses ke akun portal resmi UNSIA milik Anda sendiri. Tidak ada materi yang perlu dipelajari; ini bukan tes pengetahuan, melainkan pemastian keaslian dokumen.',
        ],
        [
            'no' => 32,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Berapa lama wawancaranya?',
            'jawab' => 'Singkat, umumnya sekitar 10 sampai 15 menit.',
        ],
        [
            'no' => 33,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Jadwal wawancaranya ditentukan siapa?',
            'jawab' => 'Jadwal disampaikan kepada Anda melalui akun unsia.my.id dan WhatsApp, sekurang-kurangnya 2x24 jam sebelum pelaksanaan.',
        ],
        [
            'no' => 34,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Saya tidak bisa hadir pada jadwal yang diberikan. Bagaimana?',
            'jawab' => 'Sampaikan kepada kami sebelum jadwal tersebut, dan Anda akan dijadwalkan ulang satu kali. Ketidakhadiran tanpa pemberitahuan membuat pengajuan tidak dapat diproses lebih lanjut.',
        ],
        [
            'no' => 35,
            'kelompok' => 'Proses Seleksi',
            'tanya' => 'Siapa yang memutuskan?',
            'jawab' => 'Tim UNSIA Story. Setiap keputusan dicatat beserta pemeriksa dan waktunya.',
        ],
        [
            'no' => 36,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Kapan hasilnya diumumkan?',
            'jawab' => 'Pada tanggal yang diumumkan di awal periode. Seluruh pengaju diberi tahu melalui akun unsia.my.id, baik yang ditetapkan sebagai penerima maupun yang tidak.',
        ],
        [
            'no' => 37,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Bagaimana bantuannya disalurkan?',
            'jawab' => 'Disalurkan untuk meringankan biaya kuliah Anda. Mekanisme penyalurannya disampaikan kepada penerima pada saat penetapan.',
        ],
        [
            'no' => 38,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Kapan dananya cair?',
            'jawab' => 'Dalam rentang waktu yang diumumkan bersama hasil penetapan, setelah penerima melengkapi data yang diperlukan untuk penyaluran.',
        ],
        [
            'no' => 39,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Apakah nama saya akan diumumkan ke publik?',
            'jawab' => 'Tidak hasil penetapan hanya disampaikan kepada Anda sendiri.',
        ],
        [
            'no' => 40,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Apakah ada ikatan dinas, laporan, atau kewajiban lain?',
            'jawab' => 'Tidak ada. Bantuan ini diberikan tanpa ikatan dinas, tanpa kewajiban membuat laporan, dan tanpa syarat lanjutan apa pun setelah penyaluran.',
        ],
        [
            'no' => 41,
            'kelompok' => 'Hasil dan Penyaluran',
            'tanya' => 'Apakah ada biaya atau potongan yang harus saya bayar?',
            'jawab' => 'Tidak ada. UNSIA Story tidak memungut biaya apa pun, baik dalam proses pengajuan maupun penyaluran. Apabila ada pihak yang meminta pembayaran atas nama program ini, mohon laporkan kepada kami.',
        ],
        [
            'no' => 42,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Apa saja yang membuat pengajuan gugur?',
            'jawab' => 'Bukti yang diubah atau dipalsukan; nilai pada wawancara yang tidak sesuai dengan yang diajukan; identitas yang tidak cocok dengan data pendaftaran; berkas yang tidak diperbaiki dalam batas waktu; tidak hadir wawancara tanpa pemberitahuan; pengajuan di luar periode; serta tidak lagi berstatus mahasiswa aktif.',
        ],
        [
            'no' => 43,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Apa akibatnya apabila bukti saya terbukti diubah?',
            'jawab' => 'Pengajuan dinyatakan gugur, dan yang bersangkutan tidak dapat mengikuti program ini pada periode berikutnya.',
        ],
        [
            'no' => 44,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Saya cuti atau berhenti kuliah setelah ditetapkan. Bagaimana?',
            'jawab' => 'Penetapan dibatalkan apabila status mahasiswa aktif tidak lagi terpenuhi sebelum penyaluran dilakukan.',
        ],
        [
            'no' => 45,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Saya tidak ditetapkan sebagai penerima. Apakah saya diberi tahu alasannya?',
            'jawab' => 'Ya. Alasannya disampaikan melalui akun Anda di unsia.my.id.',
        ],
        [
            'no' => 46,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Bisakah saya mengajukan keberatan?',
            'jawab' => 'Bisa, melalui kanal kontak UNSIA Story, dalam batas waktu yang disampaikan bersama pengumuman. Keberatan yang disertai bukti baru akan diperiksa ulang.',
        ],
        [
            'no' => 47,
            'kelompok' => 'Pembatalan dan Keberatan',
            'tanya' => 'Apakah saya otomatis diikutkan pada periode berikutnya?',
            'jawab' => 'Tidak. Pengajuan perlu dilakukan kembali, sepanjang Anda masih memenuhi syarat.',
        ],
        [
            'no' => 48,
            'kelompok' => 'Data dan Kontak',
            'tanya' => 'Apakah data dan nilai saya aman?',
            'jawab' => 'Data yang Anda kirimkan hanya digunakan untuk memproses pengajuan ini dan tidak dibagikan kepada pihak lain di luar keperluan tersebut. Ketentuan selengkapnya tercantum pada halaman Kebijakan Privasi di unsia.my.id.',
        ],
        [
            'no' => 49,
            'kelompok' => 'Data dan Kontak',
            'tanya' => 'Berapa lama bukti yang saya unggah disimpan?',
            'jawab' => 'Berkas pengajuan disimpan sebagai arsip program selama jangka waktu yang disebutkan pada halaman Kebijakan Privasi.',
        ],
        [
            'no' => 51,
            'kelompok' => 'Data dan Kontak',
            'tanya' => 'Bagaimana cara menghubungi UNSIA Story?',
            'jawab' => 'Melalui WhatsApp dan halaman kontak di unsia.my.id.',
        ],
    ],

];
