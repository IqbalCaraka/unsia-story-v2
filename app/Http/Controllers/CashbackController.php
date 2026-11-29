<?php

namespace App\Http\Controllers;

use App\Models\LogCashback;
use App\Models\PengajuanCashback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashbackController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        abort_unless($user->isMahasiswa(), 403, 'Pengajuan cashback hanya untuk akun mahasiswa.');

        $pengajuan = $user->pengajuanCashback()
            ->with(['tahunAjar', 'verifikator', 'pembayar'])
            ->latest('id')
            ->get();

        // Cashback hanya bisa diterima sekali. Klaim yang sudah disetujui, atau
        // yang masih diproses, menutup pengajuan baru untuk periode mana pun.
        $klaimPengunci = $pengajuan
            ->whereIn('status', PengajuanCashback::STATUS_AKTIF)
            ->first();

        // Periode tidak dipilih mahasiswa, melainkan diambil dari periode
        // tempat ia terdaftar. Cashback melekat pada pemakaian kode referal
        // saat mendaftar, jadi periodenya sudah tertentu — membiarkan mahasiswa
        // memilih sendiri hanya membuka peluang salah pilih.
        $periode = $user->tahunAjar;

        return view('cashback.index', [
            'pengajuanList' => $pengajuan,
            'periode' => $periode,
            'periodeDibuka' => $periode?->cashbackDibuka() ?? false,
            'klaimPengunci' => $klaimPengunci,
            // Ditampilkan menonjol di formulir: mahasiswa perlu memastikan
            // rekening yang ia tulis memang atas nama ini, karena namanya
            // tidak lagi ia ketik sendiri.
            'namaPenerima' => $user->nama_lengkap,
            'daftarBank' => PengajuanCashback::daftarBank(),
            'bankLainnya' => PengajuanCashback::bankLainnya(),
            'daftarEwallet' => PengajuanCashback::daftarEwallet(),
            // Tautan WhatsApp untuk tiap e-wallet, disiapkan sejak halaman
            // dirender. Tombol di modal harus sudah memegangnya pada saat
            // ditekan: peramban memblokir jendela baru yang dibuka belakangan,
            // setelah halaman berpindah — jadi tidak bisa menunggu sampai
            // pengajuannya tersimpan.
            'tautanWaEwallet' => collect(PengajuanCashback::daftarEwallet())
                ->mapWithKeys(fn (string $e) => [
                    $e => PengajuanCashback::tautanWaUntuk($user, $e),
                ])
                ->all(),
        ]);
    }


    public function store(Request $request)
    {
        $user = Auth::user();

        abort_unless($user->isMahasiswa(), 403);

        // Periode diambil dari data mahasiswa, bukan dari kiriman form.
        // Dengan begitu tidak ada cara mengajukan atas nama periode lain,
        // sekalipun isian formnya dipalsukan.
        $periode = $user->tahunAjar;

        if (! $periode) {
            return back()->withInput()->with('error',
                'Data tahun ajar Anda belum terisi, sehingga cashback belum bisa diajukan. Hubungi admin.');
        }

        if (! $periode->cashbackDibuka()) {
            return back()->withInput()->with('error',
                "Cashback untuk periode {$periode->label} belum dibuka. Hubungi admin bila Anda merasa seharusnya sudah bisa mengajukan.");
        }

        $lainnya = PengajuanCashback::bankLainnya();

        // Jalur e-wallet hanya untuk mahasiswa yang tidak punya rekening atas
        // nama sendiri. Isian bank tidak ditanyakan padanya — ia memang tidak
        // punya jawabannya — jadi aturannya harus bercabang di sini.
        $lewatEwallet = $request->input('metode') === PengajuanCashback::METODE_EWALLET;

        $validated = $request->validate([
            'metode' => ['required', Rule::in(PengajuanCashback::daftarMetode())],

            // Satu kolom, dua daftar: bank untuk jalur biasa, e-wallet untuk
            // jalur manual. Daftarnya diambil dari config yang sama dengan
            // dropdown-nya, supaya pilihan yang dilihat mahasiswa tidak pernah
            // berbeda dari yang diterima server.
            //
            // Bank dipilih dari daftar, bukan diketik bebas: nama yang ditulis
            // sendiri melahirkan "BCA", "bca", dan "Bank Central Asia" untuk
            // bank yang sama, dan admin harus menebaknya saat mentransfer.
            'penyedia' => ['required', 'string', Rule::in($lewatEwallet
                ? PengajuanCashback::daftarEwallet()
                : array_merge(PengajuanCashback::daftarBank(), [$lainnya])
            )],

            // Hanya wajib — dan hanya dipakai — saat banknya tidak ada di
            // daftar. Daftar bank mustahil lengkap selamanya, dan tanpa jalan
            // keluar ini mahasiswa yang banknya belum tercantum tidak bisa
            // mengajukan sama sekali.
            'penyedia_lain' => [
                Rule::requiredIf(fn () => ! $lewatEwallet && $request->input('penyedia') === $lainnya),
                'nullable', 'string', 'max:50',
            ],

            // Hanya angka — spasi, tanda hubung, dan pemisah lain ditolak,
            // tidak dibersihkan diam-diam. Sebelumnya pemisah itu dirapikan
            // sendiri oleh server; sekarang aturannya tunggal dan sama di mana
            // pun nomornya masuk, jadi tidak ada lagi dua perilaku berbeda
            // antara yang diketik di formulir dan yang dikirim langsung.
            //
            // Batas 6-20 digit menjaring salah ketik yang kentara tanpa
            // memaksakan pola tertentu, karena panjang nomor rekening berbeda
            // antarbank dan nomor yang sah tidak boleh ikut tertolak.
            //
            // Pada jalur e-wallet nomornya tidak ditanyakan: admin menanyakan
            // sendiri lewat WhatsApp, dan isian itu tidak ditampilkan.
            'nomor' => $lewatEwallet
                ? ['nullable']
                : ['required', 'string', 'regex:/^[0-9]{6,20}$/'],

            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'penyedia.in' => $lewatEwallet
                ? 'Pilih e-wallet dari daftar yang tersedia.'
                : 'Pilih nama bank dari daftar yang tersedia.',
            'penyedia_lain.required' => 'Tulis nama bank Anda.',
            'nomor.regex' => 'Nomor rekening hanya boleh berisi angka, 6 sampai 20 digit. '
                . 'Jangan dipisah dengan spasi atau tanda hubung.',
        ], [
            'penyedia' => $lewatEwallet ? 'e-wallet' : 'nama bank',
            'penyedia_lain' => 'nama bank',
            'nomor' => 'nomor rekening',
        ]);

        // Nama yang diketik menggantikan penanda "Bank lainnya", jadi yang
        // tersimpan selalu nama bank sebenarnya. Kalau penandanya ikut
        // tersimpan, admin membaca "Bank lainnya" di riwayat dan tidak tahu
        // harus mentransfer ke mana.
        if (! $lewatEwallet && $validated['penyedia'] === $lainnya) {
            $validated['penyedia'] = trim($validated['penyedia_lain']);
        }

        unset($validated['penyedia_lain']);

        // Dikosongkan, bukan dibiarkan apa adanya: tanpa ini isian nomor
        // rekening yang sempat terisi sebelum mahasiswa beralih ke jalur
        // e-wallet akan ikut tersimpan, dan admin membacanya sebagai nomor
        // e-wallet yang bukan pernah diberikan siapa pun.
        if ($lewatEwallet) {
            $validated['nomor'] = null;
        }

        // Dikunci menyeluruh, bukan per periode: cashback melekat pada
        // pemakaian kode referal saat mendaftar, yang terjadi satu kali.
        if (PengajuanCashback::sudahPernahDisetujui($user->id)) {
            return back()->withInput()
                ->with('error', 'Cashback Anda sudah disetujui sebelumnya. Cashback hanya dapat diterima satu kali.');
        }

        if (PengajuanCashback::adaKlaimBerjalan($user->id)) {
            return back()->withInput()
                ->with('error', 'Masih ada pengajuan cashback Anda yang sedang diproses. Tunggu keputusan admin dulu.');
        }

        $pengajuan = PengajuanCashback::create($validated + [
            'user_id' => $user->id,
            'tahun_ajar_id' => $periode->id,
            // Diambil dari data mahasiswa, tidak diketik olehnya dan tidak
            // diterima dari form. Rekening wajib atas nama mahasiswa sendiri,
            // jadi menanyakannya hanya membuka peluang salah tulis — dan,
            // kalau diambil dari kiriman form, peluang dipalsukan.
            'atas_nama' => $user->nama_lengkap,
            // Nominal dibekukan saat pengajuan dibuat.
            'jumlah' => $periode->nominal_cashback,
        ]);

        // Jalur pencairannya ikut dicatat di log, bukan hanya di barisnya:
        // kalau nanti ada yang bertanya mengapa satu pengajuan diurus manual,
        // jawabannya terbaca di riwayatnya sendiri.
        LogCashback::catat(
            $pengajuan, 'diajukan', $user->id, null, 'menunggu',
            $pengajuan->metodeLabel() . ' — ' . $pengajuan->tujuan,
        );

        if ($pengajuan->isEwallet()) {
            // Tombolnya sudah membuka WhatsApp di tab lain sebelum formulir
            // ini terkirim, dan mengabarkannya lewat isian tersembunyi. Tanpa
            // kabar itu pembukaannya tidak terlacak sama sekali, sebab yang
            // terjadi di tab WhatsApp tidak pernah sampai ke server.
            if ($request->boolean('wa_dibuka')) {
                $this->tandaiWaDibuka($pengajuan);

                return redirect()->route('cashback.index')
                    ->with('success', 'Pengajuan cashback lewat ' . $pengajuan->penyedia
                        . ' sudah tercatat, dan chat WhatsApp sudah dibuka di tab lain. '
                        . 'Jangan lupa menekan kirim di WhatsApp — tanpa itu admin belum '
                        . 'menerima permintaan Anda.');
            }

            // Pengajuannya tetap tercatat, jadi admin tahu siapa yang meminta
            // lewat e-wallet walaupun chat-nya tidak pernah dibuka. Tautannya
            // dititipkan ke sesi supaya tombolnya bisa ditampilkan besar di
            // halaman berikutnya, bukan sekadar disebut di kalimat.
            return redirect()->route('cashback.index')
                ->with('success', 'Pengajuan cashback lewat ' . $pengajuan->penyedia
                    . ' sudah tercatat. Satu langkah lagi: kirim pesan ke admin lewat WhatsApp '
                    . 'agar nomor ' . $pengajuan->penyedia . ' Anda bisa ditanyakan.')
                ->with('waCashback', route('cashback.wa', $pengajuan->id));
        }

        return redirect()->route('cashback.index')->with('success',
            'Pengajuan cashback terkirim dan menunggu verifikasi admin. '
            . 'Perlu diingat, biaya transfer ditanggung penerima sehingga jumlah yang masuk '
            . 'sedikit lebih kecil dari ' . $periode->nominal_rupiah . '.');
    }

    /**
     * Menandai chat WhatsApp sudah dibuka, lalu meneruskan ke WhatsApp.
     *
     * Penandaannya dikerjakan di server, bukan dengan skrip di peramban,
     * supaya tombol ini tetap bekerja seutuhnya tanpa JavaScript — dan supaya
     * yang tercatat benar-benar permintaan yang sampai ke server, bukan
     * sekadar klik yang mungkin tidak berujung ke mana-mana.
     */
    public function bukaWa(PengajuanCashback $cashback)
    {
        abort_unless($cashback->user_id === Auth::id(), 403);
        abort_unless($cashback->isEwallet(), 404);

        $this->tandaiWaDibuka($cashback);

        // away(), bukan to(): tujuannya di luar situs ini, dan redirect
        // bawaan Laravel menolak host asing.
        return redirect()->away($cashback->tautanWa());
    }

    /**
     * Dicatat sekali saja, pada pembukaan pertama.
     *
     * Yang berguna bagi admin adalah "sejak kapan mahasiswa ini tahu harus
     * menghubungi", bukan kapan terakhir ia menekan tombolnya — menimpanya
     * tiap kali justru menghapus informasi itu.
     */
    private function tandaiWaDibuka(PengajuanCashback $cashback): void
    {
        if ($cashback->waSudahDibuka()) {
            return;
        }

        $cashback->forceFill(['wa_dibuka_pada' => now()])->save();

        LogCashback::catat(
            $cashback, 'wa_dibuka', $cashback->user_id,
            $cashback->status, $cashback->status,
            'Chat dibuka untuk pencairan lewat ' . $cashback->penyedia,
        );
    }

    public function batal(PengajuanCashback $cashback)
    {
        abort_unless($cashback->user_id === Auth::id(), 403);

        if (! $cashback->isMenunggu()) {
            return back()->with('error', 'Pengajuan yang sudah diproses admin tidak bisa dibatalkan.');
        }

        // Ditandai, bukan dihapus: menghapus barisnya akan menghapus lognya
        // juga lewat cascade, sehingga justru peristiwa pembatalan yang ingin
        // dicatat ikut hilang. Status "dibatalkan" tidak mengunci pengajuan
        // berikutnya.
        $cashback->update(['status' => 'dibatalkan']);

        LogCashback::catat($cashback, 'dibatalkan', Auth::id(), 'menunggu', 'dibatalkan');

        return redirect()->route('cashback.index')->with('success', 'Pengajuan dibatalkan.');
    }

    /**
     * Bukti transfer milik mahasiswa itu sendiri.
     *
     * Ditampilkan langsung di peramban, bukan dipaksa terunduh: mahasiswa
     * umumnya hanya ingin melihat sekilas bahwa transfernya benar, dan
     * memaksanya menyimpan berkas lebih dulu hanya menambah langkah serta
     * memenuhi folder unduhan.
     *
     * Dengan ?unduh=1 berkasnya tetap bisa disimpan.
     */
    public function bukti(Request $request, PengajuanCashback $cashback): StreamedResponse
    {
        abort_unless($cashback->user_id === Auth::id(), 403);
        abort_unless($cashback->bukti_path && Storage::disk('local')->exists($cashback->bukti_path), 404);

        $disk = Storage::disk('local');

        return $request->boolean('unduh')
            ? $disk->download($cashback->bukti_path, $cashback->bukti_nama)
            : $disk->response($cashback->bukti_path, $cashback->bukti_nama);
    }
}
