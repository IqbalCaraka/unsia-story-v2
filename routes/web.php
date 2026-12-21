<?php

use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CashbackController as AdminCashbackController;
use App\Http\Controllers\Admin\CashbackLogController;
use App\Http\Controllers\Admin\CallbackRequestController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownlineController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\KirimPasswordController;
use App\Http\Controllers\Admin\KalenderAkademikController;
use App\Http\Controllers\Admin\LogEmailController;
use App\Http\Controllers\Admin\SkemaDownlineController;
use App\Http\Controllers\Admin\StatusAkunController;
use App\Http\Controllers\Downline\CalonMahasiswaController as DownlineCalonMahasiswaController;
use App\Http\Controllers\Admin\PengajuanBantuanController;
use App\Http\Controllers\Admin\RplLeadController;
use App\Http\Controllers\Admin\TahunAjarController;
use App\Http\Controllers\Admin\TelegramController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserImportController;
use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\Api\ImageUploadController;
use App\Http\Controllers\Api\MataKuliahController;
use App\Http\Controllers\Auth\BuatAkunController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\BantuanPendanaanController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CashbackController;
use App\Http\Controllers\KonversiController;
use App\Http\Controllers\MintaDihubungiController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Pages
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'index'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/tentang-kode-referral', [PageController::class, 'referral'])->name('referral');
Route::get('/kode-referral-unsia-tubel', [PageController::class, 'referralTubel'])->name('referral.tubel');
Route::get('/bantuan-pendidikan', [PageController::class, 'bantuanPendidikan'])->name('bantuan-pendidikan');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
// Halaman baca brosur. Tombol brosur mengarah ke sini, bukan langsung mengunduh
// berkasnya — pengunjung yang cuma ingin melihat isinya tidak perlu mengunduh
// 1,4 MB lebih dulu lalu membukanya di aplikasi lain.
Route::get('/brosur-unsia', [PageController::class, 'brosur'])->name('brosur');
// Kalender akademik. Berkasnya diunggah Super Admin per tahun ajar, dan hanya
// yang ditandai tayang yang muncul di sini.
Route::get('/kalender-akademik-unsia', [PageController::class, 'kalenderAkademik'])->name('kalender-akademik');
Route::get('/kebijakan-privasi', [PageController::class, 'kebijakanPrivasi'])->name('kebijakan-privasi');

// Minta Dihubungi. Halaman tersendiri, di samping form yang sudah ada di
// beranda — form itu tetap berjalan dan tidak diubah.
Route::get('/minta-dihubungi', [MintaDihubungiController::class, 'index'])->name('minta-dihubungi');
Route::post('/minta-dihubungi', [MintaDihubungiController::class, 'store'])->name('minta-dihubungi.store');
Route::get('/prodi/{slug}', [PageController::class, 'prodi'])->name('prodi');

/*
|--------------------------------------------------------------------------
| Konversi Mata Kuliah (RPL)
|--------------------------------------------------------------------------
*/

Route::get('/konversi-mata-kuliah', [KonversiController::class, 'index'])->name('konversi');
Route::post('/konversi-mata-kuliah', [KonversiController::class, 'process'])->name('konversi.process');
Route::get('/konversi-mata-kuliah/laporan', [KonversiController::class, 'laporan'])->name('konversi.laporan');

/*
|--------------------------------------------------------------------------
| Bantuan Pendanaan
|--------------------------------------------------------------------------
*/

// Seluruh konten Bantuan Pendanaan disembunyikan dari situs publik.
// Controller, view, model, data pemohon, dan panel /admin/bantuan TIDAK
// dihapus — hanya route publiknya yang dimatikan, supaya program ini bisa
// ditayangkan kembali hanya dengan mengaktifkan satu baris di bawah.
//
// URL lamanya di-301 ke beranda lewat public/.htaccess, bukan dibiarkan 404,
// karena sudah terindeks dengan kata kunci seperti "beasiswa unsia".
//
// Route::get('/bantuan-pendanaan', [BantuanPendanaanController::class, 'index'])->name('bantuan');

/*
|--------------------------------------------------------------------------
| Blog
|--------------------------------------------------------------------------
*/

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
|
| DULU DITULIS "no CSRF", DAN ITU TIDAK PERNAH BENAR.
|
| Grup ini memakai withoutMiddleware(ValidateCsrfToken::class), yang diam-diam
| tidak berbuat apa-apa: grup `web` memuat PreventRequestForgery, bukan
| ValidateCsrfToken, sehingga nama kelasnya tidak pernah cocok. Ketahuan saat
| webhook Telegram memakai pola yang sama lalu menerima 419 pada setiap
| permintaan masuk.
|
| Pengecualiannya dibuang, BUKAN diperbaiki. Ketiga alamat ini sudah berjalan
| dengan CSRF menyala selama ini — pemanggilnya memang peramban yang mengirim
| token dari meta tag. Membebaskannya sekarang justru akan MENCABUT
| perlindungan yang sudah ada: api/upload-image bisa dipakai situs lain untuk
| mengunggah berkas atas nama admin yang sedang masuk.
*/

Route::prefix('api')->group(function () {
    Route::post('/callback', [CallbackController::class, 'store'])->name('api.callback');
    Route::post('/upload-image', [ImageUploadController::class, 'store'])->name('api.upload-image');
    Route::get('/mata-kuliah', [MataKuliahController::class, 'search'])->name('api.mata-kuliah');
});

/*
|--------------------------------------------------------------------------
| Webhook Telegram
|--------------------------------------------------------------------------
|
| Terbuka untuk umum dan tanpa token CSRF — Telegram tidak bisa memenuhi
| keduanya. Yang menjaganya adalah header X-Telegram-Bot-Api-Secret-Token,
| diperiksa paling awal di controllernya, ditambah keharusan chat pengirimnya
| terdaftar sebagai penerima aktif.
|
| Diletakkan di luar prefix api/ supaya alamatnya tidak ikut terbaca sebagai
| endpoint publik lain, dan supaya jelas bahwa yang boleh memanggilnya hanya
| satu pihak.
|
| PEMBEBASAN CSRF-NYA ADA DI bootstrap/app.php, bukan di sini. Keterangan
| lengkapnya ada di sana; ringkasnya, withoutMiddleware() dengan nama kelas
| tidak berlaku di aplikasi ini dan gagal tanpa suara.
*/
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->name('telegram.webhook');

/*
|--------------------------------------------------------------------------
| Sitemap
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/admin/login', [LoginController::class, 'login']);
Route::post('/admin/logout', [LoginController::class, 'logout'])->name('logout');

/*
| Verifikasi dua langkah.
|
| Tantangannya SENGAJA di luar middleware auth: pada tahap ini password
| memang sudah benar, tetapi orangnya belum masuk. Yang menjaganya adalah
| penanda login tertunda di session, diperiksa controllernya sendiri.
*/
Route::get('/admin/otp', [OtpController::class, 'tampilkanTantangan'])->name('otp.tantangan');
Route::post('/admin/otp', [OtpController::class, 'verifikasiTantangan']);
Route::post('/admin/otp/batal', [OtpController::class, 'batalkanTantangan'])->name('otp.batal');

// Pengaturannya menuntut sudah masuk DAN berperan Super Admin.
Route::middleware(['auth', 'superadmin'])->group(function () {
    Route::get('/admin/keamanan', [OtpController::class, 'tampilkanPengaturan'])->name('otp.pengaturan');
    Route::post('/admin/keamanan/pasang', [OtpController::class, 'pasang'])->name('otp.pasang');
    Route::post('/admin/keamanan/konfirmasi', [OtpController::class, 'konfirmasi'])->name('otp.konfirmasi');
    Route::post('/admin/keamanan/pemulihan', [OtpController::class, 'buatUlangPemulihan'])->name('otp.pemulihan');
    Route::delete('/admin/keamanan', [OtpController::class, 'matikan'])->name('otp.matikan');
});

// Mahasiswa yang datanya sudah didaftarkan admin membuat password awalnya
// sendiri. Akunnya tidak dibuat di sini — yang belum ada hanya passwordnya.
Route::get('/buat-akun', [BuatAkunController::class, 'form'])->name('buat-akun');
Route::post('/buat-akun', [BuatAkunController::class, 'kirim'])->name('buat-akun.kirim');

/*
|--------------------------------------------------------------------------
| Profil akun sendiri (admin maupun mahasiswa)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::delete('/profil/foto', [ProfilController::class, 'hapusFoto'])->name('profil.foto.hapus');

    // Pengajuan cashback oleh mahasiswa
    Route::get('/cashback', [CashbackController::class, 'index'])->name('cashback.index');
    Route::post('/cashback', [CashbackController::class, 'store'])->name('cashback.store');
    Route::delete('/cashback/{cashback}', [CashbackController::class, 'batal'])->name('cashback.batal');
    Route::get('/cashback/{cashback}/bukti', [CashbackController::class, 'bukti'])->name('cashback.bukti');
});

/*
|--------------------------------------------------------------------------
| Downline
|--------------------------------------------------------------------------
|
| Downline bukan pengelola: ia tidak punya akses panel admin sama sekali,
| hanya halamannya sendiri untuk mendata calon mahasiswa dampingannya.
*/

Route::prefix('downline')->middleware('downline')->name('downline.')->group(function () {
    Route::get('/calon', [DownlineCalonMahasiswaController::class, 'index'])->name('calon.index');
    Route::post('/calon', [DownlineCalonMahasiswaController::class, 'store'])->name('calon.store');
    Route::put('/calon/{calon}', [DownlineCalonMahasiswaController::class, 'update'])->name('calon.update');
    Route::delete('/calon/{calon}', [DownlineCalonMahasiswaController::class, 'destroy'])->name('calon.destroy');
});

/*
|--------------------------------------------------------------------------
| Admin (authenticated)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->middleware('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Blog CRUD
    // parameters() menyelaraskan nama penanda rute dengan nama argumen di
    // BlogPostController, yaitu $blogPost. Tanpa itu penandanya menjadi {blog},
    // dan Laravel BERHENTI DIAM-DIAM: pengikatan model tidak terjadi, lalu
    // controller menerima baris kosong, bukan galat. Akibatnya edit gagal,
    // update tidak mengubah apa pun, dan hapus tidak menghapus apa pun —
    // semuanya tanpa satu pun pesan kesalahan. Dijaga BlogAdminTest.
    Route::resource('blog', BlogPostController::class)
        ->except(['show'])
        ->parameters(['blog' => 'blogPost'])
        ->names([
        'index' => 'blog.index',
        'create' => 'blog.create',
        'store' => 'blog.store',
        'edit' => 'blog.edit',
        'update' => 'blog.update',
        'destroy' => 'blog.destroy',
    ]);

    // Callback requests
    Route::get('/callback', [CallbackRequestController::class, 'index'])->name('callback.index');
    Route::patch('/callback/{id}/contacted', [CallbackRequestController::class, 'markContacted'])->name('callback.contacted');
    // Jalan kembali kalau tombol centang tadi salah klik. Tanpa ini statusnya
    // terkunci di 'contacted' dan satu-satunya cara membatalkan adalah menghapus
    // barisnya — yang juga membuang nama dan nomor pengunjungnya.
    Route::patch('/callback/{id}/pending', [CallbackRequestController::class, 'markPending'])->name('callback.pending');
    // Nomor yang tidak terdaftar di WhatsApp. Terpisah dari 'contacted' supaya
    // persentase terhubungi tidak dinaikkan oleh nomor yang tidak pernah
    // tersambung.
    Route::patch('/callback/{id}/wa-tidak-ada', [CallbackRequestController::class, 'markWaNotFound'])->name('callback.wa-tidak-ada');
    Route::delete('/callback/{id}', [CallbackRequestController::class, 'destroy'])->name('callback.destroy');

    // Prospek dari halaman Konversi Mata Kuliah. Isinya dibuat pengunjung;
    // yang bisa diubah admin hanya penanda sudah atau belum dichat.
    Route::get('/konversi', [RplLeadController::class, 'index'])->name('rpl.index');
    Route::patch('/konversi/{id}/dichat', [RplLeadController::class, 'markContacted'])->name('rpl.contacted');
    // Jalan kembali kalau tombolnya salah klik. Tanpa ini satu-satunya cara
    // membatalkan adalah mengubah statusnya langsung di basis data.
    Route::patch('/konversi/{id}/belum', [RplLeadController::class, 'markPending'])->name('rpl.pending');

    // Mengenkripsi nomor yang masih tersimpan polos. Dijalankan dari panel,
    // bukan perintah artisan: hosting yang dipakai tidak punya akses Terminal.
    Route::post('/konversi/enkripsi-nomor', [RplLeadController::class, 'enkripsiNomorLama'])
        ->name('rpl.enkripsi-nomor');

    // Pengajuan bantuan pendanaan
    Route::get('/bantuan', [PengajuanBantuanController::class, 'index'])->name('bantuan.index');
    Route::get('/bantuan/{id}/berkas/{jenis}', [PengajuanBantuanController::class, 'berkas'])->name('bantuan.berkas');
    Route::patch('/bantuan/{id}/status', [PengajuanBantuanController::class, 'updateStatus'])->name('bantuan.status');
    Route::delete('/bantuan/{id}', [PengajuanBantuanController::class, 'destroy'])->name('bantuan.destroy');

    // Cashback: verifikasi, pembayaran, penolakan
    Route::get('/cashback', [AdminCashbackController::class, 'index'])->name('cashback.index');
    // Mengenkripsi nomor rekening, nama pemilik, dan catatan log yang masih
    // tersimpan polos. Dijalankan dari panel, bukan perintah artisan: hosting
    // yang dipakai tidak punya akses Terminal.
    Route::post('/cashback/enkripsi-data-lama', [AdminCashbackController::class, 'enkripsiDataLama'])
        ->name('cashback.enkripsi-data-lama');

    // Jejak audit. Didaftarkan SEBELUM route ber-{cashback} supaya "log" tidak
    // pernah dibaca sebagai id pengajuan.
    Route::get('/cashback/log', [CashbackLogController::class, 'index'])->name('cashback.log');
    Route::get('/cashback/log/{log}/bukti', [CashbackLogController::class, 'bukti'])
        ->name('cashback.log.bukti');

    // Validasi dan pencatatan pembayaran jadi satu langkah, jadi tidak ada
    // lagi route verifikasi tersendiri. Pengajuan yang terlanjur berstatus
    // "diverifikasi" tetap bisa dituntaskan lewat route ini.
    Route::post('/cashback/{cashback}/bayar', [AdminCashbackController::class, 'bayar'])->name('cashback.bayar');
    Route::patch('/cashback/{cashback}/tolak', [AdminCashbackController::class, 'tolak'])->name('cashback.tolak');
    Route::get('/cashback/{cashback}/bukti', [AdminCashbackController::class, 'bukti'])->name('cashback.bukti');
    // Mengganti bukti yang terlanjur salah unggah. POST, bukan PATCH, sebab
    // isinya unggahan berkas — PATCH tidak mengirim multipart di peramban.
    Route::post('/cashback/{cashback}/bukti', [AdminCashbackController::class, 'gantiBukti'])->name('cashback.bukti.ganti');

    /*
     | Manajemen pengguna: khusus superadmin. Admin biasa tidak berwenang
     | membuat, mengubah, atau menghapus akun.
     */
    Route::middleware('superadmin')->group(function () {
        // Impor massal peserta (sebelum resource agar tidak tertangkap users/{user})
        Route::get('users/import', [UserImportController::class, 'form'])->name('users.import');
        Route::get('users/import/template', [UserImportController::class, 'template'])
            ->name('users.import.template');
        Route::post('users/import', [UserImportController::class, 'store'])->name('users.import.store');

        Route::resource('users', UserController::class)->except(['show']);

        // Membuatkan password baru lalu mengirimkannya. POST, bukan GET:
        // tindakan ini mengubah password seseorang, jadi tidak boleh terpicu
        // hanya karena alamatnya dibuka atau dirayapi.
        Route::post('users/{user}/kirim-password', KirimPasswordController::class)
            ->name('users.kirim-password');

        // Siapa yang sudah mengambil passwordnya dan siapa yang belum.
        // Didaftarkan di luar resource users supaya "status-akun" tidak
        // pernah terbaca sebagai id pengguna.
        Route::get('status-akun', [StatusAkunController::class, 'index'])
            ->name('status-akun.index');

        /*
         | Pemantauan downline dan skemanya.
         |
         | Ikut khusus superadmin: nominal di skema adalah uang yang dijanjikan
         | ke mitra, dan daftar calon memuat nama serta nomor orang yang belum
         | tentu tahu datanya dipegang siapa saja.
         */
        Route::get('downline', [DownlineController::class, 'index'])->name('downline.index');
        Route::get('downline/calon', [DownlineController::class, 'calon'])->name('downline.calon');

        /*
         | Riwayat permintaan email.
         |
         | Ikut khusus superadmin: isinya alamat email mahasiswa beserta pesan
         | galat mentah dari server email, dan sejalan dengan manajemen
         | pengguna yang juga dibatasi di sini.
         */
        Route::get('log-email', [LogEmailController::class, 'index'])->name('log-email.index');

        Route::get('skema-downline', [SkemaDownlineController::class, 'index'])->name('skema-downline.index');
        Route::post('skema-downline', [SkemaDownlineController::class, 'store'])->name('skema-downline.store');
        Route::put('skema-downline/{skemaDownline}', [SkemaDownlineController::class, 'update'])
            ->name('skema-downline.update');
        Route::delete('skema-downline/{skemaDownline}', [SkemaDownlineController::class, 'destroy'])
            ->name('skema-downline.destroy');

        // Kalender akademik. Tabel tersendiri, BUKAN kolom di tahun_ajar:
        // satu berkas memuat ganjil dan genap sekaligus, sementara tahun_ajar
        // justru memisahkan keduanya jadi dua baris.
        Route::resource('kalender', KalenderAkademikController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        /*
         | Notifikasi callback lewat Telegram.
         |
         | Ikut khusus superadmin karena di sinilah grup penerimanya disetujui —
         | dan persetujuan itulah yang berdiri antara orang asing dan nama
         | beserta nomor telepon seluruh prospek yang belum dihubungi. Botnya
         | publik dan username-nya mudah ditebak, jadi siapa pun bisa
         | menambahkannya ke grupnya sendiri; yang tidak bisa mereka lakukan
         | adalah menyetujuinya.
         */
        Route::get('telegram', [TelegramController::class, 'index'])->name('telegram.index');
        Route::post('telegram/webhook', [TelegramController::class, 'pasangWebhook'])
            ->name('telegram.pasang-webhook');
        Route::post('telegram/tes', [TelegramController::class, 'tes'])->name('telegram.tes');
        Route::patch('telegram/{grup}/setujui', [TelegramController::class, 'setujui'])
            ->name('telegram.setujui');
        Route::delete('telegram/{grup}', [TelegramController::class, 'hapus'])
            ->name('telegram.hapus');
    });

    // Manajemen tahun ajar (form tambah & edit lewat modal di halaman index)
    Route::resource('tahun-ajar', TahunAjarController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['tahun-ajar' => 'tahunAjar']);

    // Events CRUD
    Route::resource('events', EventController::class)->except(['show']);
    Route::get('/events/{id}/registrations', [EventController::class, 'registrations'])->name('events.registrations');
    Route::post('/events/{id}/send-zoom', [EventController::class, 'sendZoom'])->name('events.send-zoom');
    Route::post('/events/{id}/send-sertif', [EventController::class, 'sendSertif'])->name('events.send-sertif');
});
