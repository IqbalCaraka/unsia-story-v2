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
            'kelompokBank' => PengajuanCashback::kelompokBank(),
            'bankLainnya' => PengajuanCashback::bankLainnya(),
            // Jalan keluar bagi mahasiswa yang tidak punya rekening atas nama
            // sendiri. Pesannya disiapkan di sini supaya yang tampil di tautan
            // dan yang terkirim ke admin pasti sama.
            'waCashback' => 'https://wa.me/' . config('kontak.cashback.wa') . '?text=' . rawurlencode(
                'Hai Admin UNSIA Story, saya tidak memiliki akun bank dengan atas nama '
                . 'pribadi saya, mohon kirimkan cashback pada e-wallet saya. Terima kasih.'
            ),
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

        $validated = $request->validate([
            // Dipilih dari daftar, bukan diketik bebas: nama bank yang ditulis
            // sendiri melahirkan "BCA", "bca", dan "Bank Central Asia" untuk
            // bank yang sama, dan admin harus menebaknya saat mentransfer.
            //
            // Daftarnya diambil dari config yang sama dengan dropdown-nya,
            // supaya pilihan yang dilihat mahasiswa tidak pernah berbeda dari
            // yang diterima server.
            'penyedia' => ['required', 'string', Rule::in(
                array_merge(PengajuanCashback::daftarBank(), [$lainnya])
            )],
            // Hanya wajib — dan hanya dipakai — saat banknya tidak ada di
            // daftar. Daftar bank mustahil lengkap selamanya, dan tanpa jalan
            // keluar ini mahasiswa yang banknya belum tercantum tidak bisa
            // mengajukan sama sekali.
            'penyedia_lain' => [
                Rule::requiredIf(fn () => $request->input('penyedia') === $lainnya),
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
            'nomor' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'penyedia.in' => 'Pilih nama bank dari daftar yang tersedia.',
            'penyedia_lain.required' => 'Tulis nama bank Anda.',
            'nomor.regex' => 'Nomor rekening hanya boleh berisi angka, 6 sampai 20 digit. '
                . 'Jangan dipisah dengan spasi atau tanda hubung.',
        ], [
            'penyedia' => 'nama bank',
            'penyedia_lain' => 'nama bank',
            'nomor' => 'nomor rekening',
        ]);

        // Nama yang diketik menggantikan penanda "Bank lainnya", jadi yang
        // tersimpan selalu nama bank sebenarnya. Kalau penandanya ikut
        // tersimpan, admin membaca "Bank lainnya" di riwayat dan tidak tahu
        // harus mentransfer ke mana.
        if ($validated['penyedia'] === $lainnya) {
            $validated['penyedia'] = trim($validated['penyedia_lain']);
        }

        unset($validated['penyedia_lain']);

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
            // Hanya transfer bank yang dilayani, jadi tidak ditanyakan.
            'metode' => PengajuanCashback::METODE,
            // Diambil dari data mahasiswa, tidak diketik olehnya dan tidak
            // diterima dari form. Rekening wajib atas nama mahasiswa sendiri,
            // jadi menanyakannya hanya membuka peluang salah tulis — dan,
            // kalau diambil dari kiriman form, peluang dipalsukan.
            'atas_nama' => $user->nama_lengkap,
            // Nominal dibekukan saat pengajuan dibuat.
            'jumlah' => $periode->nominal_cashback,
        ]);

        LogCashback::catat(
            $pengajuan, 'diajukan', $user->id, null, 'menunggu',
            $pengajuan->tujuan,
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
