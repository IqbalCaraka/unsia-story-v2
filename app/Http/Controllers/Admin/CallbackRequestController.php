<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CallbackRequestController extends Controller
{
    /** Pilihan rentang siap pakai, dalam jumlah hari ke belakang. */
    public const RENTANG = [
        '30' => '30 hari',
        '90' => '90 hari',
        '365' => '12 bulan',
        'semua' => 'Semua',
    ];

    /**
     * Tab status pada daftar. Kuncinya harus sama dengan isi kolom status.
     *
     * 'wa_not_found' ada karena tanpanya admin dipaksa memilih di antara dua
     * kebohongan untuk nomor yang ternyata tidak terdaftar di WhatsApp:
     * menandainya terhubungi padahal tidak pernah tersambung, atau
     * membiarkannya menggantung selamanya sehingga daftar kerja tidak pernah
     * habis dan orang yang sama dicoba berulang kali.
     */
    public const STATUS = [
        'pending' => 'Belum ditindaklanjuti',
        'contacted' => 'Sudah dihubungi',
        'wa_not_found' => 'WA tidak ditemukan',
    ];

    /**
     * Nilai khusus untuk tab "Semua".
     *
     * Dulu tab itu diwakili oleh KETIADAAN parameter, justru supaya tidak perlu
     * ada nilai khusus seperti ini. Itu tidak lagi mungkin sejak tab bawaannya
     * menjadi "Belum ditindaklanjuti": ketiadaan parameter kini berarti daftar
     * kerja, sehingga "semua" perlu cara menyebut dirinya sendiri.
     *
     * Dipisahkan sebagai tetapan, bukan ditulis sebagai teks di beberapa
     * tempat — nilai khusus yang tersebar adalah hal yang paling mudah
     * terlewat saat ada status baru ditambahkan.
     */
    public const SEMUA = 'semua';

    /**
     * Panjang maksimal kata kunci pencarian.
     *
     * Dipotong, bukan ditolak dengan pesan galat. Penyaring di panel ini
     * dikendalikan lewat alamat URL, dan URL bisa diketik, disalin, atau
     * terbawa dari tautan lama — menggagalkan permintaan karena kata kuncinya
     * kepanjangan hanya membuat halaman tidak bisa dibuka sama sekali.
     */
    private const MAKS_CARI = 100;

    public function index(Request $request)
    {
        [$dari, $sampai] = $this->batasWaktu($request);
        $cari = $this->kataKunci($request);

        // Satu penyaringan dipakai ulang untuk daftar, ringkasan, dan kedua
        // grafik — supaya semuanya bicara tentang potongan waktu yang sama.
        // Grafik yang memakai potongan berbeda dari daftar di bawahnya adalah
        // cara paling halus membuat orang salah simpulan.
        //
        // Pencarian pun ikut menyaring semuanya, dengan alasan yang sama:
        // kartu bertuliskan 1.200 permintaan di atas daftar berisi satu baris
        // akan dibaca sebagai dua kenyataan yang berbeda.
        $dasar = fn () => CallbackRequest::query()
            ->when($dari, fn ($q) => $q->where('created_at', '>=', $dari))
            ->when($sampai, fn ($q) => $q->where('created_at', '<=', $sampai))
            ->when($cari !== null, fn ($q) => $this->saringPencarian($q, $cari));

        $status = $this->status($request);

        // STATUS MENYARING DAFTARNYA SAJA, BUKAN RINGKASAN DAN GRAFIK.
        //
        // Ini sengaja berbeda dari rentang dan pencarian, yang menyaring
        // segalanya. Alasannya ada pada isi ringkasan itu sendiri: tiga dari
        // empat kartunya — sudah dihubungi, belum dihubungi, dan persentase
        // terhubungi — adalah perbandingan ANTAR status. Menyaringnya menurut
        // status berarti membuang pembandingnya, sehingga tab "Belum" akan
        // menampilkan "Sudah dihubungi: 0" dan "Terhubungi: 0%" untuk data
        // yang sebenarnya sehat. Grafik bulanannya pun bertumpuk dua warna
        // menurut status; disaring, ia tinggal satu warna dan kehilangan
        // seluruh maksudnya.
        //
        // Karena itu tabnya diletakkan DI DALAM kartu daftar, bukan di baris
        // penyaring bersama rentang dan pencarian — supaya terlihat bahwa
        // cakupannya memang hanya daftar di bawahnya.
        $callbacks = $dasar()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.callback.index', [
            'callbacks' => $callbacks,
            'rentang' => $request->input('rentang', 'semua'),
            'dari' => $request->input('dari'),
            'sampai' => $request->input('sampai'),
            'cari' => $cari,
            'status' => $status,
            'ringkasan' => $this->ringkasan($dasar()),
            'bulanan' => $this->bulanan($dasar(), $dari, $sampai),
            'perWaktu' => $this->perWaktu($dasar()),
        ]);
    }

    /**
     * Tab status yang sedang dibuka, atau null untuk semua.
     *
     * TANPA PARAMETER BERARTI "BELUM DITINDAKLANJUTI", bukan "semua".
     *
     * Itu tab yang hampir selalu dicari saat panel ini dibuka — pertanyaannya
     * adalah "siapa yang belum saya hubungi", bukan "siapa saja yang pernah
     * mengisi". Membuka pada daftar bercampur memaksa admin menekan satu tab
     * lebih dulu setiap kali, dan yang lupa menekannya akan membaca daftar
     * sebagai antrean kerja padahal sebagian besar isinya sudah selesai.
     *
     * Nilai di luar daftar juga jatuh ke sana, bukan ditolak dengan galat.
     * Alamat panel ini bisa diketik, disalin, atau terbawa dari tautan lama —
     * dan halaman yang tidak bisa dibuka lebih merepotkan daripada tab yang
     * meleset. Alasannya sama dengan pemotongan kata kunci pencarian.
     *
     * Nilainya tidak pernah masuk ke SQL sebagai teks: ia hanya lolos kalau
     * cocok persis dengan kunci di self::STATUS, lalu dikirim sebagai parameter
     * terikat.
     */
    private function status(Request $request): ?string
    {
        $status = (string) $request->input('status', '');

        if ($status === self::SEMUA) {
            return null;
        }

        return array_key_exists($status, self::STATUS) ? $status : 'pending';
    }

    /** Kata kunci pencarian yang sudah dirapikan, atau null kalau kosong. */
    private function kataKunci(Request $request): ?string
    {
        $cari = trim((string) $request->input('cari', ''));

        if ($cari === '') {
            return null;
        }

        return mb_substr($cari, 0, self::MAKS_CARI);
    }

    /**
     * Mencari nama, nomor telepon, atau email.
     *
     * DIBUNGKUS SATU where() TERSENDIRI. Tanpa kurung itu, orWhere di dalamnya
     * akan berdiri sejajar dengan penyaring tanggal di luar, sehingga satu
     * nama yang cocok membatalkan batas waktunya — daftar "30 hari" lalu
     * memuat baris dari tahun lalu.
     *
     * NOMORNYA DICOCOKKAN PADA BENTUK BAKUNYA, BUKAN PADA TEKS ASLINYA.
     * Admin menyalin nomor dari WhatsApp sebagai "+62 813-3333-1686",
     * sedangkan pengunjung menuliskannya "081333331686". Mencocokkan teks apa
     * adanya membuat pencarian nomor nyaris selalu gagal, padahal justru nomor
     * yang paling sering dicari. Karena itu angkanya diambil saja, awalan 0
     * atau 62 dibuang, lalu dicocokkan ke kolom kontak_normal yang isinya
     * sudah dibakukan.
     *
     * Soal keamanan: seluruh nilai di sini dikirim sebagai parameter terikat
     * oleh Eloquent, tidak pernah disambung ke dalam teks SQL. Tanda kutip,
     * titik koma, atau "OR 1=1" di dalam kata kunci diperlakukan sebagai huruf
     * biasa yang dicari, bukan sebagai perintah. Tanda % dan _ memang masih
     * berlaku sebagai jokernya LIKE, tetapi itu hanya membuat hasilnya lebih
     * luas — bukan lubang keamanan, dan sengaja tidak dilarikan karena lambang
     * pelariannya sendiri berbeda antara MySQL dan SQLite.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function saringPencarian($query, string $cari)
    {
        $digit = $this->digitInti($cari);

        return $query->where(function ($q) use ($cari, $digit) {
            $q->where('nama', 'like', '%'.$cari.'%')
                ->orWhere('kontak', 'like', '%'.$cari.'%')
                ->orWhere('email', 'like', '%'.$cari.'%');

            if ($digit !== null) {
                $q->orWhere('kontak_normal', 'like', '%'.$digit.'%');
            }
        });
    }

    /**
     * Inti angka dari kata kunci: hanya digitnya, tanpa awalan 0 atau 62.
     *
     * "0813-3333-1686", "+62 813 3333 1686", dan "813 3333 1686" menunjuk satu
     * nomor yang sama. Ketiganya disempitkan menjadi "8133331686", yang cocok
     * dengan bentuk baku "628133331686" lewat pencocokan sebagian.
     *
     * Memulangkan null kalau tidak ada angka tersisa — kata kunci "0" atau
     * "62" saja akan cocok dengan hampir semua nomor, dan itu bukan pencarian.
     */
    private function digitInti(string $cari): ?string
    {
        $digit = preg_replace('/[^0-9]/', '', $cari);

        if ($digit === '') {
            return null;
        }

        $digit = preg_replace('/^(?:62|0)/', '', $digit);

        return $digit === '' ? null : $digit;
    }

    /** Zona waktu pembacanya. Waktu di basis data tersimpan dalam UTC. */
    private function zona(): string
    {
        return config('waktu.zona', 'Asia/Jakarta');
    }

    /**
     * Batas bawah dan atas waktu, dari pilihan siap pakai atau tanggal sendiri.
     *
     * Tanggal yang diisi sendiri menang atas pilihan siap pakai: kalau orang
     * repot mengetik tanggal, itulah yang ia maksud.
     *
     * TANGGALNYA DIBACA SEBAGAI WIB, LALU DIUBAH KE UTC.
     *
     * Admin yang mengetik "1 Desember" maksudnya pukul 00:00 WIB, bukan 00:00
     * UTC — dan keduanya berjarak tujuh jam. Tanpa penerjemahan ini,
     * menyaring sejak 1 Desember ikut menyeret permintaan yang masuk pada
     * sore 30 November, dan tidak ada yang kelihatan salah di layar.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function batasWaktu(Request $request): array
    {
        $zona = $this->zona();

        if ($request->filled('dari') || $request->filled('sampai')) {
            return [
                $request->filled('dari')
                    ? Carbon::parse($request->dari, $zona)->startOfDay()->utc()
                    : null,
                // endOfDay, bukan tengah malam. Tanpa itu, menyaring "sampai
                // hari ini" justru membuang permintaan hari ini sendiri —
                // kesalahan yang diam-diam menyembunyikan data terbaru.
                $request->filled('sampai')
                    ? Carbon::parse($request->sampai, $zona)->endOfDay()->utc()
                    : null,
            ];
        }

        $rentang = $request->input('rentang', 'semua');

        if (! array_key_exists($rentang, self::RENTANG) || $rentang === 'semua') {
            return [null, null];
        }

        return [
            Carbon::now($zona)->subDays((int) $rentang)->startOfDay()->utc(),
            Carbon::now($zona)->endOfDay()->utc(),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function ringkasan($query): array
    {
        $perStatus = $query->selectRaw('status, COUNT(*) AS n')
            ->groupBy('status')->pluck('n', 'status');

        $sudah = (int) ($perStatus['contacted'] ?? 0);
        $belum = (int) ($perStatus['pending'] ?? 0);
        $waTidakAda = (int) ($perStatus['wa_not_found'] ?? 0);

        // Dijumlah dari SELURUH status, bukan sudah + belum. Penjumlahan dua
        // status itu benar selama statusnya memang cuma dua; begitu yang ketiga
        // ada, totalnya diam-diam lebih kecil daripada isi tabelnya — dan
        // selisihnya persis sebanyak baris yang paling baru ditandai.
        $total = (int) $perStatus->sum();

        // Persentase dihitung terhadap nomor yang MUNGKIN dihubungi saja.
        //
        // Nomor yang tidak terdaftar di WhatsApp bukan kegagalan menghubungi —
        // ia tidak pernah bisa dihubungi sejak awal. Memasukkannya ke penyebut
        // menahan angka ini di bawah tanpa sebab yang bisa diperbaiki, dan
        // membuat satu-satunya cara menaikkannya adalah menandai nomor mati
        // sebagai terhubungi.
        $bisaDihubungi = $sudah + $belum;

        return [
            'total' => $total,
            'sudah' => $sudah,
            'belum' => $belum,
            'wa_tidak_ada' => $waTidakAda,
            'bisa_dihubungi' => $bisaDihubungi,
            'persen_sudah' => $bisaDihubungi > 0 ? (int) round($sudah / $bisaDihubungi * 100) : 0,
        ];
    }

    /**
     * Jumlah permintaan per bulan, dipecah menurut sudah atau belum dihubungi.
     *
     * Pengelompokan bulannya dikerjakan di PHP, bukan di SQL. Alasannya satu:
     * memotong tanggal menjadi "tahun-bulan" ditulis berbeda di tiap mesin
     * basis data — DATE_FORMAT di MySQL, strftime di SQLite. Bercabang menurut
     * mesin berarti jalur MySQL tidak pernah ikut diuji, sebab tesnya berjalan
     * di SQLite. Dengan dikerjakan di PHP, yang diuji persis yang berjalan di
     * server. Volume halaman ini kecil — satu formulir prospek, bukan catatan
     * transaksi — jadi harganya tidak terasa. Kalau suatu saat barisnya sampai
     * puluhan ribu, barulah ini perlu dipindah ke SQL.
     *
     * Bulan kosong tetap dimunculkan. Melompati bulan tanpa data membuat jeda
     * sepi terbaca seolah tidak pernah ada, padahal justru itu yang perlu
     * dilihat.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function bulanan($query, ?Carbon $dari, ?Carbon $sampai): array
    {
        $zona = $this->zona();
        $lokal = config('waktu.lokal', 'id');

        $baris = $query->get(['created_at', 'status']);

        $terkumpul = [];
        foreach ($baris as $b) {
            // Diubah ke WIB dulu. Permintaan yang masuk pukul 02:00 WIB
            // tanggal 1 Desember tersimpan sebagai 19:00 UTC 30 November —
            // dikelompokkan apa adanya, ia jatuh ke bulan yang salah.
            $kunci = $b->created_at->copy()->timezone($zona)->format('Y-m');
            $terkumpul[$kunci] ??= ['sudah' => 0, 'belum' => 0, 'wa_tidak_ada' => 0];
            $terkumpul[$kunci][match ($b->status) {
                'contacted' => 'sudah',
                'wa_not_found' => 'wa_tidak_ada',
                // Status yang tidak dikenali ikut dihitung sebagai belum
                // ditindaklanjuti, bukan dibuang. Baris yang hilang dari grafik
                // membuat bulan yang ramai tampak sepi tanpa ada yang tahu.
                default => 'belum',
            }]++;
        }

        if ($terkumpul === [] && ($dari === null || $sampai === null)) {
            return [];
        }

        $kunci = array_keys($terkumpul);
        sort($kunci);

        $mulai = $dari
            ? $dari->copy()->timezone($zona)->startOfMonth()
            : Carbon::createFromFormat('Y-m-d H:i:s', reset($kunci) . '-01 00:00:00', $zona)->startOfMonth();

        $akhir = $sampai
            ? $sampai->copy()->timezone($zona)->startOfMonth()
            : Carbon::createFromFormat('Y-m-d H:i:s', end($kunci) . '-01 00:00:00', $zona)->startOfMonth();

        $hasil = [];
        for ($bulan = $mulai->copy(); $bulan->lte($akhir); $bulan->addMonth()) {
            $k = $bulan->format('Y-m');
            $sudah = $terkumpul[$k]['sudah'] ?? 0;
            $belum = $terkumpul[$k]['belum'] ?? 0;
            $waTidakAda = $terkumpul[$k]['wa_tidak_ada'] ?? 0;

            $hasil[] = [
                'kunci' => $k,
                // translatedFormat, bukan format: format() selalu memulangkan
                // nama bulan dalam bahasa Inggris, sehingga "Des" tertulis
                // "Dec" di tengah panel yang seluruhnya berbahasa Indonesia.
                'label' => $bulan->locale($lokal)->translatedFormat('M'),
                'tahun' => $bulan->format('Y'),
                'label_penuh' => $bulan->locale($lokal)->translatedFormat('F Y'),
                'sudah' => $sudah,
                'belum' => $belum,
                'wa_tidak_ada' => $waTidakAda,
                'total' => $sudah + $belum + $waTidakAda,
            ];
        }

        return $hasil;
    }

    /**
     * Sebaran rentang waktu yang dipilih pemohon.
     *
     * Daftarnya diambil dari config, bukan dari data. Rentang yang belum
     * pernah dipilih siapa pun tetap muncul dengan nilai nol — dan justru itu
     * temuannya: jam yang tidak pernah diminta sama berartinya dengan jam yang
     * paling ramai.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function perWaktu($query): array
    {
        $terkumpul = $query->selectRaw('waktu_hubungi, COUNT(*) AS n')
            ->groupBy('waktu_hubungi')->pluck('n', 'waktu_hubungi');

        $hasil = [];
        foreach (config('kontak.rentang_waktu', []) as $rentang) {
            $hasil[] = ['label' => $rentang, 'jumlah' => (int) ($terkumpul[$rentang] ?? 0)];
        }

        // Nilai di luar daftar config — misalnya dari pilihan lama yang sudah
        // dibuang. Dimunculkan, bukan dibuang diam-diam, supaya jumlah di
        // grafik ini selalu sama dengan jumlah di kartu ringkasan.
        foreach ($terkumpul as $label => $n) {
            if ($label !== null && ! in_array($label, config('kontak.rentang_waktu', []), true)) {
                $hasil[] = ['label' => $label, 'jumlah' => (int) $n];
            }
        }

        return $hasil;
    }

    public function markContacted(string $id)
    {
        return $this->ubahStatus($id, 'contacted', 'Ditandai sudah dihubungi.');
    }

    /**
     * Mengembalikan status ke 'pending'.
     *
     * Tombol centang mudah salah klik, dan sebelumnya tidak ada jalan pulang:
     * sekali ditandai, satu-satunya cara membatalkan adalah menghapus barisnya,
     * yang sekaligus membuang nama dan nomor pengunjung yang belum dihubungi.
     */
    public function markPending(string $id)
    {
        return $this->ubahStatus($id, 'pending', 'Tanda dibatalkan, kembali ke Pending.');
    }

    /**
     * Nomornya tidak terdaftar di WhatsApp.
     *
     * Dipisahkan dari 'contacted' karena keduanya menjawab pertanyaan yang
     * sangat berbeda. Yang satu artinya "sudah saya hubungi", yang ini
     * "tidak akan pernah bisa dihubungi lewat nomor ini" — dan menyatukan
     * keduanya membuat persentase terhubungi berhenti berarti apa pun.
     *
     * Barisnya TIDAK dihapus. Nama, email, dan rentang waktu yang dipilihnya
     * tetap berguna: emailnya mungkin masih bisa dipakai, dan nomor mati yang
     * terus terkumpul adalah tanda bahwa ada yang salah di formulirnya sendiri.
     */
    public function markWaNotFound(string $id)
    {
        return $this->ubahStatus($id, 'wa_not_found', 'Ditandai nomor WhatsApp tidak ditemukan.');
    }

    private function ubahStatus(string $id, string $status, string $pesan)
    {
        $callback = CallbackRequest::findOrFail($id);
        $callback->update(['status' => $status]);

        return redirect()->route('admin.callback.index', $this->penyaringAktif())
            ->with('success', $pesan);
    }

    public function destroy(string $id)
    {
        $callback = CallbackRequest::findOrFail($id);
        $callback->delete();

        return redirect()->route('admin.callback.index', $this->penyaringAktif())
            ->with('success', 'Permintaan callback berhasil dihapus.');
    }

    /**
     * Penyaring yang sedang dipakai, untuk dibawa kembali setelah suatu
     * tombol ditekan.
     *
     * Tanpa ini, menandai satu permintaan membuang penyaring dan halamannya —
     * admin yang sedang menelusuri bulan tertentu terlempar ke halaman satu
     * tanpa penyaring, lalu harus mengatur ulang tiap kali menekan satu tombol.
     *
     * array_filter membuang yang kosong, sehingga saat tidak ada penyaring
     * aktif alamat tujuannya tetap polos seperti sebelumnya.
     *
     * 'status' ikut dibawa supaya admin tetap berada di tab yang sama. Tanpa
     * itu, menandai satu baris dari tab "Belum ditindaklanjuti" melemparkannya
     * ke daftar campuran — persis keluhan yang membuat tab ini dibuat.
     */
    private function penyaringAktif(): array
    {
        return array_filter(request()->only(['rentang', 'dari', 'sampai', 'cari', 'status', 'page']));
    }
}
