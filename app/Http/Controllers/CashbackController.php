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
            // Jalur masuk tertentu tidak berhak cashback. Halamannya tetap
            // dibuka, bukan dibalas 403: mahasiswa yang jalurnya baru diisi
            // belakangan masih perlu membaca riwayat pengajuannya sendiri.
            'jalurTanpaCashback' => $user->jalurTanpaCashback(),
            'jalurMasuk' => $user->jalur_masuk,
            'daftarBank' => PengajuanCashback::daftarBank(),
            'bankLainnya' => PengajuanCashback::bankLainnya(),
            'daftarEwallet' => PengajuanCashback::daftarEwallet(),
        ]);
    }


    public function store(Request $request)
    {
        $user = Auth::user();

        abort_unless($user->isMahasiswa(), 403);

        // Diperiksa paling awal, dan di server — bukan hanya dengan
        // menyembunyikan formulirnya. Formulir yang tersembunyi tetap bisa
        // dikirim langsung ke alamat ini, jadi kalau haknya hanya dijaga oleh
        // tampilan, penjagaannya tidak ada sama sekali.
        if ($user->jalurTanpaCashback()) {
            return back()->with('error',
                "Cashback tidak tersedia untuk mahasiswa jalur {$user->jalur_masuk}, "
                . 'karena biaya pendaftaran yang menjadi dasar cashback tidak Anda bayarkan. '
                . 'Hubungi admin bila jalur masuk pada data Anda keliru.');
        }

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

        // Jalurnya menentukan isian mana yang wajib dan bagaimana nomornya
        // diperiksa, jadi aturannya bercabang mulai dari sini.
        $lewatEwallet = $request->input('metode') === PengajuanCashback::METODE_EWALLET;

        $validated = $request->validate([
            'metode' => ['required', Rule::in(PengajuanCashback::daftarMetode())],

            // Dua isian terpisah, bukan satu yang dipakai bergantian.
            //
            // Keduanya selalu ikut terkirim — yang tidak terpakai hanya
            // disembunyikan skrip, dan tanpa skrip pun keduanya tetap ada.
            // Kalau namanya sama, isian yang tersembunyi akan menimpa yang
            // terpilih, dan mahasiswa mengajukan ke tujuan yang bukan ia
            // maksud. Server memilih berdasarkan metode, bukan berdasarkan
            // isian mana yang kebetulan datang belakangan.
            //
            // Bank dipilih dari daftar, bukan diketik bebas: nama yang ditulis
            // sendiri melahirkan "BCA", "bca", dan "Bank Central Asia" untuk
            // bank yang sama, dan admin harus menebaknya saat mentransfer.
            'penyedia' => [
                Rule::requiredIf(fn () => ! $lewatEwallet),
                'nullable', 'string',
                Rule::in(array_merge(PengajuanCashback::daftarBank(), [$lainnya])),
            ],

            'penyedia_ewallet' => [
                Rule::requiredIf(fn () => $lewatEwallet),
                'nullable', 'string',
                Rule::in(PengajuanCashback::daftarEwallet()),
            ],

            // Hanya wajib — dan hanya dipakai — saat banknya tidak ada di
            // daftar. Daftar bank mustahil lengkap selamanya, dan tanpa jalan
            // keluar ini mahasiswa yang banknya belum tercantum tidak bisa
            // mengajukan sama sekali.
            'penyedia_lain' => [
                Rule::requiredIf(fn () => ! $lewatEwallet && $request->input('penyedia') === $lainnya),
                'nullable', 'string', 'max:50',
            ],

            // Hanya angka — spasi, tanda hubung, dan pemisah lain ditolak,
            // tidak dibersihkan diam-diam, supaya aturannya tunggal dan sama
            // di mana pun nomornya masuk.
            //
            // Panjangnya berbeda menurut jalurnya: nomor rekening bank 6-20
            // digit karena tiap bank punya polanya sendiri, sedangkan nomor
            // telepon e-wallet 9-15 digit. Memakai satu rentang untuk keduanya
            // akan meloloskan nomor telepon yang jelas-jelas keliru.
            'nomor' => $lewatEwallet
                ? ['required', 'string', 'regex:/^[0-9]{9,15}$/']
                : ['required', 'string', 'regex:/^[0-9]{6,20}$/'],

            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'penyedia.required' => 'Pilih nama bank Anda.',
            'penyedia.in' => 'Pilih nama bank dari daftar yang tersedia.',
            'penyedia_ewallet.required' => 'Pilih e-wallet Anda.',
            'penyedia_ewallet.in' => 'Pilih e-wallet dari daftar yang tersedia.',
            'penyedia_lain.required' => 'Tulis nama bank Anda.',
            'nomor.regex' => $lewatEwallet
                ? 'Nomor telepon hanya boleh berisi angka, 9 sampai 15 digit. '
                    . 'Jangan dipisah dengan spasi atau tanda hubung.'
                : 'Nomor rekening hanya boleh berisi angka, 6 sampai 20 digit. '
                    . 'Jangan dipisah dengan spasi atau tanda hubung.',
        ], [
            'metode' => 'metode pencairan',
            'penyedia' => 'nama bank',
            'penyedia_ewallet' => 'e-wallet',
            'penyedia_lain' => 'nama bank',
            'nomor' => $lewatEwallet ? 'nomor telepon' : 'nomor rekening',
        ]);

        if ($lewatEwallet) {
            $validated['penyedia'] = $validated['penyedia_ewallet'];
        } elseif ($validated['penyedia'] === $lainnya) {
            // Nama yang diketik menggantikan penanda "Bank lainnya", jadi yang
            // tersimpan selalu nama bank sebenarnya. Kalau penandanya ikut
            // tersimpan, admin membaca "Bank lainnya" di riwayat dan tidak tahu
            // harus mentransfer ke mana.
            $validated['penyedia'] = trim($validated['penyedia_lain']);
        }

        unset($validated['penyedia_lain'], $validated['penyedia_ewallet']);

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

        // Jalur pencairannya ikut dicatat di log, bukan hanya di barisnya,
        // supaya riwayat tiap pengajuan bisa dibaca utuh tanpa menengok
        // barisnya — termasuk setelah barisnya berubah.
        LogCashback::catat(
            $pengajuan, 'diajukan', $user->id, null, 'menunggu',
            $pengajuan->metodeLabel() . ' — ' . $pengajuan->tujuan,
        );

        return redirect()->route('cashback.index')->with('success',
            'Pengajuan cashback terkirim dan menunggu verifikasi admin. '
            . 'Perlu diingat, biaya transfer ditanggung penerima sehingga jumlah yang masuk '
            . 'sedikit lebih kecil dari ' . $periode->nominal_rupiah . '.');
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
