<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\KonversiController;
use App\Models\RplLead;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Prospek dari halaman Konversi Mata Kuliah.
 *
 * Data ini terkumpul sejak September tanpa pernah bisa dilihat dari mana pun —
 * tidak ada halaman, tidak ada menu, tidak ada ekspor. Satu-satunya cara
 * membacanya adalah membuka basis datanya langsung.
 *
 * Susunannya sengaja mengikuti panel Callback: penyaring rentang dan pencarian
 * menyaring SEMUANYA — ringkasan, kedua grafik, dan daftarnya — sedangkan tab
 * jenis hanya menyaring daftarnya saja. Alasan pembedaan itu ditulis di tempat
 * tabnya dipasang.
 */
class RplLeadController extends Controller
{
    /** Pilihan rentang siap pakai, dalam jumlah hari ke belakang. */
    public const RENTANG = [
        '30' => '30 hari',
        '90' => '90 hari',
        '365' => '12 bulan',
        'semua' => 'Semua',
    ];

    /**
     * Nama pendek jenis konversi untuk tab dan grafik.
     *
     * Label panjangnya ada di KonversiController::JENIS_LABEL dan itulah yang
     * tersimpan di basis data; yang di sini hanya untuk dibaca di layar sempit,
     * sebab "Transfer Kuliah Belum Selesai (S1)" tidak muat sebagai judul tab.
     *
     * KUNCINYA WAJIB SAMA dengan kunci di sana. Dijaga AdminRplLeadTest.
     */
    public const JENIS_PENDEK = [
        'pindahan' => 'Transfer S1',
        'alih_jenjang' => 'Alih Jenjang D3',
    ];

    /**
     * Tab status pada daftar. Kuncinya harus sama dengan isi kolom status.
     *
     * Tab tanpa pilihan — "Semua" — tidak ada di sini dengan sengaja: ia
     * diwakili oleh ketiadaan parameter, bukan oleh nilai khusus seperti
     * 'semua'. Nilai khusus semacam itu lama-lama harus diingat dan
     * dikecualikan di setiap tempat yang membandingkan status.
     *
     * Nilainya sama persis dengan CallbackRequestController::STATUS. Dua panel
     * yang menjawab pertanyaan yang sama tidak boleh memakai dua kosakata
     * berbeda.
     */
    public const STATUS = [
        'pending' => 'Belum dichat',
        'contacted' => 'Sudah dichat',
    ];

    /** Banyaknya prodi teratas yang digambar pada grafik sebaran. */
    private const PRODI_TERATAS = 8;

    /** Banyaknya ORANG per halaman daftar — bukan banyaknya pengisian. */
    private const PER_HALAMAN = 15;

    /**
     * Panjang maksimal kata kunci pencarian.
     *
     * Dipotong, bukan ditolak dengan galat. Penyaring panel ini dikendalikan
     * lewat alamat URL, dan URL bisa diketik, disalin, atau terbawa dari tautan
     * lama — menggagalkan permintaan karena kata kuncinya kepanjangan hanya
     * membuat halaman tidak bisa dibuka sama sekali.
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
        // SATU kueri untuk seluruh halaman. Ringkasan, kedua grafik, dan
        // daftarnya semua dihitung dari koleksi yang sama di PHP.
        //
        // Dikerjakan di PHP, bukan dengan beberapa kueri agregat, karena dua
        // hal yang dibutuhkan halaman ini memang tidak bisa dikerjakan SQL
        // dengan benar: pengelompokan per orang menuntut pembakuan nomor
        // telepon, dan pengelompokan per bulan harus memakai WIB sementara
        // waktunya tersimpan UTC. Volume halaman ini kecil — satu formulir
        // prospek, bukan catatan transaksi.
        $semua = RplLead::query()
            ->when($dari, fn ($q) => $q->where('created_at', '>=', $dari))
            ->when($sampai, fn ($q) => $q->where('created_at', '<=', $sampai))
            // id ikut diurutkan sebagai pemecah seri. Dua pengisian dari orang
            // yang sama bisa jatuh pada detik yang sama - orang menekan kirim
            // dua kali, atau mengulang segera sesudahnya - dan tanpa pemecah
            // ini urutannya tidak ditentukan. Wakil kelompok lalu bisa berubah
            // tiap kali halaman dimuat, menampilkan data lama di satu kunjungan
            // dan data baru di kunjungan berikutnya.
            ->latest()->orderByDesc('id')->get();

        // Pencarian disaring SESUDAH barisnya dibaca, bukan di dalam kueri:
        // nomornya tersimpan terenkripsi dan tidak bisa dicocokkan LIKE. Rentang
        // waktu tetap di SQL, sebab created_at memang tidak terenkripsi.
        if ($cari !== null) {
            $semua = $this->saringPencarian($semua, $cari);
        }

        $jenis = $this->jenis($request);

        // JENIS MENYARING DAFTARNYA SAJA, BUKAN RINGKASAN DAN GRAFIK.
        //
        // Sengaja berbeda dari rentang dan pencarian, yang menyaring segalanya.
        // Dua dari empat kartu ringkasan — jumlah per jenis — adalah
        // perbandingan ANTAR jenis. Menyaringnya menurut jenis berarti membuang
        // pembandingnya, sehingga tab "Transfer S1" akan melaporkan "Alih
        // Jenjang D3: 0" untuk data yang sebenarnya sehat. Grafik bulanannya
        // pun bertumpuk dua warna menurut jenis; disaring, ia tinggal satu
        // warna dan kehilangan seluruh maksudnya.
        //
        // Karena itu tabnya diletakkan DI DALAM kartu daftar, bukan di baris
        // penyaring — supaya terlihat bahwa cakupannya hanya daftar di bawahnya.
        $kelompokSemua = $this->kelompokkan($semua);
        $status = $this->status($request);

        // JENIS DAN STATUS MENYARING DAFTARNYA SAJA, BUKAN RINGKASAN DAN GRAFIK.
        //
        // Sengaja berbeda dari rentang dan pencarian, yang menyaring segalanya.
        // Alasannya ada pada isi ringkasan itu sendiri: tiga dari empat
        // kartunya — orang, sudah dichat, dan belum dichat — adalah
        // perbandingan ANTAR status. Menyaringnya menurut status berarti
        // membuang pembandingnya, sehingga tab "Belum dichat" akan menampilkan
        // "Sudah dichat: 0" untuk data yang sebenarnya sehat. Grafik bulanannya
        // pun bertumpuk dua warna menurut jenis; disaring menurut jenis, ia
        // tinggal satu warna dan kehilangan seluruh maksudnya.
        //
        // Karena itu keduanya diletakkan DI DALAM kartu daftar, bukan di baris
        // penyaring bersama rentang dan pencarian — supaya terlihat bahwa
        // cakupannya memang hanya daftar di bawahnya.
        $kelompok = $this->saringKelompok($kelompokSemua, $jenis, $status);
        $orang = $this->halaman($kelompok, $request);

        return view('admin.rpl.index', [
            'orang' => $orang,
            'rentang' => $request->input('rentang', 'semua'),
            'dari' => $request->input('dari'),
            'sampai' => $request->input('sampai'),
            'cari' => $cari,
            'jenis' => $request->input('jenis'),
            'status' => $status,
            'ringkasan' => $this->ringkasan($semua, $kelompokSemua),
            'bulanan' => $this->bulanan($semua, $dari, $sampai),
            'perProdi' => $this->perProdi($semua),
            'belumAda' => $this->belumAda($orang->items()),
            // Dihitung dari SELURUH tabel, bukan dari yang sedang tersaring:
            // nomor polos yang tersembunyi di luar rentang waktu yang sedang
            // dilihat tetap perlu diketahui dan dienkripsi.
            'nomorPolos' => RplLead::query()->get(['id', 'whatsapp'])
                ->filter(fn (RplLead $lead) => $lead->nomorMasihPolos())
                ->count(),
        ]);
    }

    /**
     * Mengenkripsi nomor yang masih tersimpan polos.
     *
     * DIJALANKAN DARI PANEL, bukan dari perintah artisan: hosting yang dipakai
     * tidak punya akses Terminal, jadi perintah apa pun tidak bisa dijalankan di
     * server. Tanpa tombol ini, baris yang terkumpul sejak September akan
     * selamanya tersimpan polos — dan enkripsi yang hanya berlaku untuk data
     * baru tidak melindungi apa pun yang sudah ada.
     *
     * Disimpan ulang satu per satu lewat save(), bukan dengan update massal:
     * penyandiannya dikerjakan cast model, dan update massal melewati cast sama
     * sekali — nomornya akan tersimpan apa adanya, tetap polos, sambil tampak
     * seolah sudah dikerjakan.
     */
    public function enkripsiNomorLama()
    {
        $jumlah = 0;

        // chunkById, bukan get(): jumlah barisnya tidak diketahui, dan membaca
        // seluruh tabel sekaligus di hosting bersama bisa kehabisan memori.
        RplLead::query()->chunkById(200, function ($baris) use (&$jumlah) {
            foreach ($baris as $lead) {
                if (! $lead->nomorMasihPolos()) {
                    continue;
                }

                // Dibaca lewat cast (memulangkan nomor polos apa adanya), lalu
                // ditulis lewat cast (menyandikannya).
                $lead->whatsapp = $lead->whatsapp;
                $lead->save();

                $jumlah++;
            }
        });

        return redirect()->route('admin.rpl.index', $this->penyaringAktif())
            ->with('success', $jumlah > 0
                ? "{$jumlah} nomor berhasil dienkripsi."
                : 'Tidak ada nomor polos yang tersisa — semuanya sudah terenkripsi.');
    }

    /**
     * Tab status yang sedang dibuka, atau null untuk semua.
     *
     * Nilai di luar daftar diperlakukan sebagai "semua", bukan ditolak dengan
     * galat — alasannya sama dengan pemotongan kata kunci pencarian.
     */
    private function status(Request $request): ?string
    {
        $status = (string) $request->input('status', '');

        return array_key_exists($status, self::STATUS) ? $status : null;
    }

    /**
     * Menyaring kelompok menurut jenis dan status.
     *
     * Status dibaca dari WAKIL kelompok, yaitu pengisian terakhirnya. Itu bukan
     * sekadar pilihan teknis: orang yang sudah dichat lalu mengisi formulir
     * lagi memang perlu ditindaklanjuti ulang, dan pengisian barunya masuk
     * sebagai 'pending' — sehingga ia kembali muncul di daftar kerja dengan
     * sendirinya.
     *
     * @param  list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>  $kelompok
     * @return list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>
     */
    private function saringKelompok(array $kelompok, ?string $jenis, ?string $status): array
    {
        return array_values(array_filter(
            $kelompok,
            fn (array $k) => ($jenis === null || $k['wakil']->jenis_rpl === $jenis)
                && ($status === null || $k['wakil']->status === $status)
        ));
    }

    public function markContacted(string $id)
    {
        return $this->ubahStatus($id, 'contacted', 'Ditandai sudah dichat.');
    }

    /**
     * Mengembalikan status ke 'pending'.
     *
     * Tombolnya mudah salah klik, dan tanpa jalan pulang satu-satunya cara
     * membatalkan adalah mengubahnya langsung di basis data.
     */
    public function markPending(string $id)
    {
        return $this->ubahStatus($id, 'pending', 'Tanda dibatalkan, kembali ke belum dichat.');
    }

    /**
     * Menandai SELURUH pengisian dari orang yang sama, bukan satu baris.
     *
     * Yang dihubungi adalah orangnya. Menandai satu baris saja membuat
     * pengisian lain dari nomor yang sama tetap tampak belum ditindaklanjuti —
     * dan karena daftarnya satu baris per orang, bedanya baru ketahuan saat
     * rinciannya dibuka.
     */
    private function ubahStatus(string $id, string $status, string $pesan)
    {
        $lead = RplLead::findOrFail($id);
        $saudara = $lead->saudaraSatuNomor();

        RplLead::whereIn('id', $saudara->pluck('id'))->update(['status' => $status]);

        $jumlah = $saudara->count();

        return redirect()->route('admin.rpl.index', $this->penyaringAktif())
            ->with('success', $jumlah > 1
                ? $pesan.' Berlaku untuk '.$jumlah.' pengisian dari nomor yang sama.'
                : $pesan);
    }

    /**
     * Penyaring yang sedang dipakai, untuk dibawa kembali setelah suatu tombol
     * ditekan.
     *
     * Tanpa ini admin yang menandai satu prospek dari halaman 3 tab "Belum
     * dichat" akan dilempar kembali ke halaman 1 tab "Semua", dan harus
     * menyusun ulang penyaringnya setiap kali menandai satu baris.
     */
    private function penyaringAktif(): array
    {
        return array_filter(
            request()->only(['rentang', 'dari', 'sampai', 'cari', 'jenis', 'status', 'page'])
        );
    }

    /**
     * Satu baris per ORANG, bukan per pengisian.
     *
     * Satu orang bisa mengisi formulir berkali-kali — mencoba kombinasi mata
     * kuliah yang berbeda, atau sekadar mengulang karena penasaran. Tanpa
     * pengelompokan ini daftarnya terbaca seolah ada belasan prospek padahal
     * orangnya satu, dan admin menghubungi nomor yang sama berulang kali.
     *
     * Koleksinya WAJIB sudah urut dari yang terbaru: yang pertama masuk tiap
     * kelompok dipakai sebagai wakilnya, dan wakil yang dipakai harus
     * pengisian terakhir — di situlah nama, prodi, dan mata kuliah yang paling
     * mutakhir berada.
     *
     * @param  Collection<int, RplLead>  $leads
     * @return list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>
     */
    private function kelompokkan(Collection $leads): array
    {
        $kelompok = [];

        foreach ($leads as $lead) {
            // Nomor yang tidak bisa dibakukan BERDIRI SENDIRI, tidak disatukan.
            // Menganggap semua nomor rusak sebagai satu orang akan
            // menggabungkan orang-orang yang tidak ada hubungannya, lalu
            // menyembunyikan sebagian besar dari mereka di balik satu baris.
            $kunci = $lead->nomorBaku() ?? 'baris:'.$lead->id;

            $kelompok[$kunci] ??= ['wakil' => $lead, 'riwayat' => [], 'jumlah' => 0];

            $kelompok[$kunci]['riwayat'][] = $lead;
            $kelompok[$kunci]['jumlah']++;
        }

        return array_values($kelompok);
    }

    /**
     * Memotong kelompok menjadi halaman.
     *
     * Dibuat sendiri, bukan dengan paginate() milik Eloquent: yang dipotong
     * adalah kelompok hasil perhitungan di PHP, dan basis data tidak tahu
     * apa-apa tentang pengelompokan itu. LIMIT di SQL akan memotong PENGISIAN,
     * sehingga satu orang bisa terbelah ke dua halaman dan terhitung dua kali.
     *
     * @param  list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>  $kelompok
     */
    private function halaman(array $kelompok, Request $request): LengthAwarePaginator
    {
        $sekarang = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            array_slice($kelompok, ($sekarang - 1) * self::PER_HALAMAN, self::PER_HALAMAN),
            count($kelompok),
            self::PER_HALAMAN,
            $sekarang,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    /**
     * Mata kuliah yang diketik pengunjung tetapi tidak ketemu padanannya.
     *
     * Bagian paling bisa ditindaklanjuti dari halaman ini: tiap baris adalah
     * calon mahasiswa yang bertanya dan tidak mendapat jawaban — entah karena
     * mata kuliahnya memang belum didata, entah karena namanya ditulis dengan
     * cara yang belum dikenali pencocoknya.
     *
     * Dirangkum dari prospek pada HALAMAN INI saja, bukan seluruh rentang.
     * Mengumpulkannya dari seluruh rentang berarti membaca ulang semua baris
     * beserta JSON-nya, dan angka di sini bukan angka yang perlu setepat itu.
     *
     * @param  list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>  $kelompok
     * @return list<array{nama: string, jumlah: int}>
     */
    private function belumAda(array $kelompok): array
    {
        $terkumpul = [];

        // Seluruh riwayat, bukan hanya pengisian terakhir tiap orang. Mata
        // kuliah yang dicari di percobaan pertama sama berharganya - justru
        // percobaan yang gagal itulah yang menunjukkan apa yang belum didata.
        foreach (collect($kelompok)->pluck('riwayat')->flatten() as $lead) {
            foreach ($lead->mataKuliahTidakCocok() as $nama) {
                // Dikelompokkan tanpa membedakan huruf besar-kecil: "basis
                // data" dan "Basis Data" adalah mata kuliah yang sama, dan
                // menghitungnya dua kali membuat daftar ini terbaca lebih
                // ramai daripada kenyataannya.
                $kunci = mb_strtolower(trim($nama));

                $terkumpul[$kunci] ??= ['nama' => $nama, 'jumlah' => 0];
                $terkumpul[$kunci]['jumlah']++;
            }
        }

        uasort($terkumpul, fn ($a, $b) => $b['jumlah'] <=> $a['jumlah']);

        return array_values($terkumpul);
    }

    /**
     * Label jenis yang sedang disaring, atau null untuk semua.
     *
     * Yang dipulangkan adalah LABEL PANJANGNYA, sebab itulah isi kolom
     * jenis_rpl. Yang berjalan di URL tetap kunci pendeknya.
     *
     * Nilai di luar daftar diperlakukan sebagai "semua", bukan ditolak dengan
     * galat — alasannya sama dengan pemotongan kata kunci pencarian. Nilainya
     * juga tidak pernah masuk ke SQL sebagai teks dari pengguna: ia hanya lolos
     * lewat pencarian kunci, lalu dikirim sebagai parameter terikat.
     */
    private function jenis(Request $request): ?string
    {
        $kunci = (string) $request->input('jenis', '');

        return KonversiController::JENIS_LABEL[$kunci] ?? null;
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
     * Mencari nama, email, atau nomor WhatsApp — DI PHP, bukan di SQL.
     *
     * Nomornya tersimpan terenkripsi dengan IV acak, sehingga nomor yang sama
     * menghasilkan ciphertext berbeda tiap kali. Tidak ada pola yang bisa
     * dicocokkan LIKE, dan penyaring SQL untuk kolom itu akan selalu nihil
     * tanpa memberi tanda apa pun bahwa ia tidak bekerja.
     *
     * Nama dan email ikut disaring di sini, bukan dipecah dua, supaya satu kata
     * kunci tidak perlu melewati dua lapis penyaring yang berbeda sifatnya.
     * Halaman ini memang sudah membaca seluruh barisnya ke PHP untuk
     * pengelompokan per orang, jadi tidak ada kueri tambahan yang dikeluarkan.
     *
     * Nomornya dicocokkan sebagai digit. Kolomnya diisi KonversiController
     * setelah dibersihkan, tetapi admin yang menyalin nomor dari WhatsApp
     * membawa serta spasi, tanda hubung, dan awalan +62 — tanpa pengambilan
     * digit ini, pencarian nomor nyaris selalu gagal padahal justru nomor yang
     * paling sering dicari.
     *
     * @param  Collection<int, RplLead>  $semua
     * @return Collection<int, RplLead>
     */
    private function saringPencarian(Collection $semua, string $cari): Collection
    {
        $kata = mb_strtolower($cari);

        // Dua bentuk angka dari kata kunci yang sama, dihitung sekali di luar
        // perulangan: apa adanya, dan tanpa awalan 0 atau 62.
        $angka = preg_replace('/[^0-9]/', '', $cari);
        $digit = $this->digitInti($cari);

        return $semua->filter(function (RplLead $lead) use ($kata, $angka, $digit) {
            if (str_contains(mb_strtolower((string) $lead->nama), $kata)
                || str_contains(mb_strtolower((string) $lead->email), $kata)) {
                return true;
            }

            // Nomornya dibaca lewat cast, jadi yang dibandingkan nomor asli.
            $nomor = preg_replace('/[^0-9]/', '', (string) $lead->whatsapp);

            if ($nomor === '' || ($angka === '' && $digit === null)) {
                return false;
            }

            return ($angka !== '' && str_contains($nomor, $angka))
                || ($digit !== null && str_contains($nomor, $digit));
        })->values();
    }

    /**
     * Digit inti sebuah nomor, tanpa awalan 0 atau 62.
     *
     * Dipulangkan null kalau yang tersisa terlalu pendek untuk membedakan apa
     * pun: "62" saja akan cocok dengan hampir semua nomor, dan itu bukan
     * pencarian.
     */
    private function digitInti(string $cari): ?string
    {
        $digit = preg_replace('/[^0-9]/', '', $cari);

        if (strlen($digit) < 4) {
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
     * TANGGALNYA DIBACA SEBAGAI WIB, LALU DIUBAH KE UTC. Admin yang mengetik
     * "1 Desember" maksudnya pukul 00:00 WIB, bukan 00:00 UTC — dan keduanya
     * berjarak tujuh jam. Tanpa penerjemahan ini, menyaring sejak 1 Desember
     * ikut menyeret prospek yang masuk pada sore 30 November, dan tidak ada
     * yang kelihatan salah di layar.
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
                // hari ini" justru membuang prospek hari ini sendiri —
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
    /**
     * Dihitung di PHP, bukan dengan GROUP BY di SQL.
     *
     * Bukan sekadar selera: mengambil hasil agregat dengan pluck menjadikan
     * nilai kolomnya sebagai kunci larik PHP, dan di sana kunci null berubah
     * menjadi string kosong. Baris berjenis NULL dan baris berjenis '' lalu
     * saling menimpa alih-alih dijumlahkan, sehingga totalnya diam-diam lebih
     * kecil daripada jumlah prospek sebenarnya — tanpa galat apa pun.
     *
     * @param  Collection<int, RplLead>  $semua
     * @param  list<array{wakil: RplLead, riwayat: list<RplLead>, jumlah: int}>  $kelompok
     */
    private function ringkasan(Collection $semua, array $kelompok): array
    {
        $jumlah = array_fill_keys(array_keys(KonversiController::JENIS_LABEL), 0);

        foreach ($semua as $lead) {
            $kunci = array_search($lead->jenis_rpl, KonversiController::JENIS_LABEL, true);

            if ($kunci !== false) {
                $jumlah[$kunci]++;
            }
        }

        $total = $semua->count();
        $orang = count($kelompok);

        // Dihitung per ORANG, bukan per pengisian. Yang ditandai sudah dichat
        // adalah orangnya, dan "sudah dichat: 40 dari 120 pengisian" tidak
        // menjawab pertanyaan apa pun yang berguna.
        $sudah = count(array_filter(
            $kelompok,
            fn (array $k) => $k['wakil']->sudahDichat()
        ));

        return [
            // Dua angka yang berbeda dan dua-duanya perlu: berapa kali formulir
            // diisi, dan berapa orang yang mengisinya. Jarak keduanya adalah
            // ukuran seberapa sering orang mengulang — dan kalau hanya satu
            // yang ditampilkan, trafiknya pasti salah dibaca.
            'total' => $total,
            'orang' => $orang,
            'sudah' => $sudah,
            'belum' => $orang - $sudah,
            'persen_sudah' => $orang > 0 ? (int) round($sudah / $orang * 100) : 0,
            'per_jenis' => $jumlah,
            // Prospek yang jenisnya tidak dikenali. Nol pada keadaan normal;
            // kalau tidak nol, ada baris yang perlu dilihat sendiri.
            'lainnya' => max(0, $total - array_sum($jumlah)),
        ];
    }

    /**
     * Jumlah prospek per bulan, dipecah menurut jenis konversinya.
     *
     * Pengelompokan bulannya dikerjakan di PHP, bukan di SQL. Alasannya satu:
     * memotong tanggal menjadi "tahun-bulan" ditulis berbeda di tiap mesin basis
     * data — DATE_FORMAT di MySQL, strftime di SQLite. Bercabang menurut mesin
     * berarti jalur MySQL tidak pernah ikut diuji, sebab tesnya berjalan di
     * SQLite. Dengan dikerjakan di PHP, yang diuji persis yang berjalan di
     * server. Volume halaman ini kecil — satu formulir prospek, bukan catatan
     * transaksi — jadi harganya tidak terasa.
     *
     * Bulan kosong tetap dimunculkan. Melompati bulan tanpa data membuat jeda
     * sepi terbaca seolah tidak pernah ada, padahal justru itu yang perlu
     * dilihat.
     *
     * @param  Collection<int, RplLead>  $semua
     */
    private function bulanan(Collection $semua, ?Carbon $dari, ?Carbon $sampai): array
    {
        $zona = $this->zona();
        $lokal = config('waktu.lokal', 'id');

        $kunciJenis = array_keys(KonversiController::JENIS_LABEL);

        $terkumpul = [];
        foreach ($semua as $b) {
            // Diubah ke WIB dulu. Prospek yang masuk pukul 02:00 WIB tanggal 1
            // Desember tersimpan sebagai 19:00 UTC 30 November — dikelompokkan
            // apa adanya, ia jatuh ke bulan yang salah.
            $bulan = $b->created_at->copy()->timezone($zona)->format('Y-m');

            $terkumpul[$bulan] ??= array_fill_keys($kunciJenis, 0);

            $cocok = array_search($b->jenis_rpl, KonversiController::JENIS_LABEL, true);

            if ($cocok !== false) {
                $terkumpul[$bulan][$cocok]++;
            }
        }

        if ($terkumpul === [] && ($dari === null || $sampai === null)) {
            return [];
        }

        $kunci = array_keys($terkumpul);
        sort($kunci);

        $mulai = $dari
            ? $dari->copy()->timezone($zona)->startOfMonth()
            : Carbon::createFromFormat('Y-m-d H:i:s', reset($kunci).'-01 00:00:00', $zona)->startOfMonth();

        $akhir = $sampai
            ? $sampai->copy()->timezone($zona)->startOfMonth()
            : Carbon::createFromFormat('Y-m-d H:i:s', end($kunci).'-01 00:00:00', $zona)->startOfMonth();

        $hasil = [];
        for ($bulan = $mulai->copy(); $bulan->lte($akhir); $bulan->addMonth()) {
            $k = $bulan->format('Y-m');
            $per = $terkumpul[$k] ?? array_fill_keys($kunciJenis, 0);

            $hasil[] = [
                'kunci' => $k,
                // translatedFormat, bukan format: format() selalu memulangkan
                // nama bulan dalam bahasa Inggris, sehingga "Des" tertulis
                // "Dec" di tengah panel yang seluruhnya berbahasa Indonesia.
                'label' => $bulan->locale($lokal)->translatedFormat('M'),
                'tahun' => $bulan->format('Y'),
                'label_penuh' => $bulan->locale($lokal)->translatedFormat('F Y'),
                'per_jenis' => $per,
                'total' => array_sum($per),
            ];
        }

        return $hasil;
    }

    /**
     * Prodi yang paling sering keluar sebagai hasil pencocokan teratas.
     *
     * Ini jawaban atas pertanyaan yang tidak bisa dijawab dari mana pun selama
     * ini: calon mahasiswa yang datang lewat halaman konversi sebenarnya cocok
     * ke prodi apa. Berguna untuk menentukan prodi mana yang layak diiklankan
     * ke mereka.
     *
     * Prospek yang tidak punya hasil cocok dikumpulkan jadi satu baris, bukan
     * dibuang: banyaknya orang yang tidak menemukan padanan adalah angka yang
     * perlu dilihat, bukan disembunyikan.
     *
     * @param  Collection<int, RplLead>  $semua
     */
    private function perProdi(Collection $semua): array
    {
        $kosong = 0;
        $terkumpul = [];

        foreach ($semua as $lead) {
            $nama = trim((string) $lead->prodi_cocok);

            // NULL dan string kosong sama-sama "tanpa hasil cocok". SQL
            // mengelompokkan keduanya terpisah, dan justru angka inilah yang
            // perlu utuh: ia menunjukkan berapa banyak orang yang tidak
            // menemukan padanan sama sekali.
            if ($nama === '') {
                $kosong++;

                continue;
            }

            $terkumpul[$nama] = ($terkumpul[$nama] ?? 0) + 1;
        }

        arsort($terkumpul);

        $hasil = [];
        foreach (array_slice($terkumpul, 0, self::PRODI_TERATAS, true) as $nama => $n) {
            $hasil[] = ['label' => $nama, 'jumlah' => $n, 'tanpa_hasil' => false];
        }

        // Diletakkan paling bawah, berapa pun jumlahnya: ia bukan prodi, jadi
        // mengurutkannya bersama prodi lain akan terbaca seolah setara.
        if ($kosong > 0) {
            $hasil[] = ['label' => 'Tanpa hasil cocok', 'jumlah' => $kosong, 'tanpa_hasil' => true];
        }

        return $hasil;
    }
}
