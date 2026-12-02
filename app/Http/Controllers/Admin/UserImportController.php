<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UserImportController extends Controller
{
    /** Jumlah baris di template yang sudah dipasangi dropdown. */
    protected const BARIS_TEMPLATE = 500;

    /** Batas baris yang diproses sekali impor. */
    protected const MAKS_BARIS = 2000;

    /**
     * Kolom template, berurutan.
     *
     * Tahun ajar sengaja TIDAK di sini: satu berkas impor berlaku untuk satu
     * periode, jadi periodenya dipilih sekali di form unggah. Menaruhnya per
     * baris membuat satu nilai yang sama diketik ratusan kali, dan membuka
     * peluang sebagian baris masuk ke periode yang keliru.
     */
    protected const KOLOM = [
        'nim' => 'NIM',
        'nama' => 'Nama Lengkap',
        'email' => 'Email (opsional)',
        'prodi' => 'Program Studi',
        'gelombang' => 'Gelombang',
        'jalur_masuk' => 'Jalur Masuk',
        'password' => 'Password (opsional)',
    ];

    public function form()
    {
        return view('admin.users.import', [
            'prodiList' => Prodi::orderBy('nama_prodi')->get(),
            'tahunAjarList' => TahunAjar::orderByDesc('tahun_ajar')->orderBy('ganjil_genap')->get(),
        ]);
    }

    /**
     * Unduh template .xlsx dengan dropdown program studi dan gelombang.
     *
     * Tahun ajar tidak ada di template: periodenya dipilih saat mengunggah,
     * sehingga template ini berlaku untuk periode mana pun.
     */
    public function template()
    {
        $prodi = Prodi::orderBy('nama_prodi')->pluck('nama_prodi')->all();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setTitle('Template Import Peserta');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Peserta');

        $this->tulisHeader($sheet);
        $referensi = $this->buatSheetReferensi($spreadsheet, $prodi);
        $this->pasangDropdown($sheet, $spreadsheet, $referensi, $prodi);
        $this->tulisPetunjuk($spreadsheet, $prodi);

        $sheet->freezePane('A2');
        $spreadsheet->setActiveSheetIndexByName('Data Peserta');
        $sheet->setSelectedCell('A2');

        $nama = 'template-import-peserta-' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Impor bersifat semua-atau-tidak: kalau ada satu baris yang salah,
     * tidak ada baris yang tersimpan dan seluruh error dilaporkan sekaligus.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
            // Berlaku untuk seluruh baris dalam berkas ini.
            'tahun_ajar_id' => 'required|exists:tahun_ajar,id',
        ], [
            'tahun_ajar_id.required' => 'Pilih dulu tahun ajar untuk seluruh peserta di berkas ini.',
        ], [
            'file' => 'berkas',
            'tahun_ajar_id' => 'tahun ajar',
        ]);

        try {
            $baris = $this->bacaBaris($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Berkas tidak bisa dibaca: ' . $e->getMessage());
        }

        if (empty($baris)) {
            return back()->with('error', 'Berkas tidak berisi data. Pastikan baris pertama adalah header template.');
        }

        if (count($baris) > self::MAKS_BARIS) {
            return back()->with('error',
                'Maksimal ' . self::MAKS_BARIS . ' baris sekali impor, berkas Anda berisi ' . count($baris) . ' baris.');
        }

        if ($peringatan = $this->terlaluBanyakPasswordDiisi($baris)) {
            return back()->with('error', $peringatan);
        }

        [$siap, $galat] = $this->validasiBaris($baris, (int) $validated['tahun_ajar_id']);

        if ($galat) {
            return back()->with('error', 'Impor dibatalkan, tidak ada data yang tersimpan.')
                ->with('importErrors', $galat);
        }

        DB::transaction(fn () => User::insert($siap));

        return redirect()->route('admin.users.index', ['role' => 'mahasiswa'])
            ->with('success', count($siap) . ' peserta berhasil diimpor.');
    }

    /** Perkiraan lama satu hash bcrypt, dalam detik. */
    protected const DETIK_PER_HASH = 0.3;

    /**
     * Menolak lebih awal kalau kolom Password diisi untuk terlalu banyak baris.
     *
     * Baris tanpa password memakai satu hash bersama, jadi jumlahnya tidak
     * berpengaruh. Yang mahal adalah password yang diisi sendiri-sendiri:
     * bcrypt butuh sekitar sepertiga detik per baris, dan tanpa penjagaan ini
     * prosesnya berhenti di tengah jalan sebagai 500 tanpa pesan apa pun —
     * persis kegagalan yang pernah terjadi.
     */
    protected function terlaluBanyakPasswordDiisi(array $baris): ?string
    {
        $batasWaktu = (int) ini_get('max_execution_time');

        // 0 berarti tidak ada batas waktu, jadi tidak ada yang perlu dijaga.
        if ($batasWaktu <= 0) {
            return null;
        }

        $jumlah = count(array_filter($baris, fn ($b) => trim((string) ($b['password'] ?? '')) !== ''));

        // Disisakan separuh jatah waktu untuk membaca berkas dan menyimpan data.
        $maksAman = (int) floor(($batasWaktu * 0.5) / self::DETIK_PER_HASH);

        if ($jumlah <= $maksAman) {
            return null;
        }

        return "Kolom Password diisi pada {$jumlah} baris. Server ini hanya sanggup memproses "
            . "sekitar {$maksAman} password sekali impor sebelum kehabisan waktu. "
            . 'Kosongkan kolom Password — peserta akan membuat passwordnya sendiri lewat menu '
            . '"Buat Akun" — atau bagi berkasnya menjadi beberapa bagian.';
    }

    /**
     * Ambil baris data dari berkas, dipetakan berdasarkan nama header
     * supaya urutan kolom yang tertukar tetap terbaca.
     */
    protected function bacaBaris($file): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($file->getRealPath())->getSheet(0);

        $rows = $sheet->toArray(null, true, false, false);

        if (empty($rows)) {
            return [];
        }

        $header = array_map(
            fn ($h) => $this->slugHeader((string) $h),
            array_shift($rows)
        );

        // Cocokkan header berkas dengan kunci kolom template.
        $peta = [];
        foreach (self::KOLOM as $kunci => $judul) {
            $posisi = array_search($this->slugHeader($judul), $header, true);

            if ($posisi === false) {
                $posisi = array_search($kunci, $header, true);
            }

            if ($posisi !== false) {
                $peta[$kunci] = $posisi;
            }
        }

        $hasil = [];
        foreach ($rows as $index => $row) {
            $data = [];
            foreach ($peta as $kunci => $posisi) {
                $data[$kunci] = trim((string) ($row[$posisi] ?? ''));
            }

            // Lewati baris kosong (template punya 500 baris siap isi).
            if (implode('', $data) === '') {
                continue;
            }

            $data['_baris'] = $index + 2; // +1 header, +1 karena Excel mulai dari 1
            $hasil[] = $data;
        }

        return $hasil;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    protected function validasiBaris(array $baris, int $tahunAjarId): array
    {
        $prodi = Prodi::pluck('id', 'nama_prodi')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower($nama) => $id]);

        // Peta kedua, memakai nama yang sudah dilepas jenjang dan moda
        // kuliahnya: "S1 - PJJ Akuntansi" dan "Akuntansi" bermuara ke kunci
        // yang sama.
        //
        // Nama prodi di sistem ikut dinormalkan, bukan hanya isian di berkas.
        // Dengan begitu arahnya berlaku dua-duanya — berkas yang menulis
        // lengkap terhadap sistem yang menyimpan singkat, maupun sebaliknya.
        $prodiNormal = $this->petaProdiNormal($prodi);

        // Closure, bukan 'mb_strtolower' langsung: map() mengoper key sebagai argumen kedua,
        // dan key itu akan dibaca sebagai nama encoding.
        $kecilkan = fn ($teks) => mb_strtolower((string) $teks);

        $nimTerpakai = User::whereNotNull('nim')->pluck('nim')->map($kecilkan)->flip();
        $emailTerpakai = User::whereNotNull('email')->pluck('email')->map($kecilkan)->flip();

        // Satu hash dipakai bersama oleh semua baris yang kolom Password-nya
        // dikosongkan.
        //
        // Bcrypt sengaja lambat — sekitar 0,28 detik per hash — sehingga
        // meng-hash satu per satu membuat impor 200 baris saja sudah melewati
        // batas waktu PHP dan berakhir sebagai 500 tanpa pesan apa pun.
        //
        // Nilai acaknya langsung dibuang, jadi hash ini tidak cocok dengan
        // password mana pun: pemiliknya harus memakai menu "Buat Akun" untuk
        // menerima password lewat email.
        $hashTanpaPassword = Hash::make(Str::random(40));

        // Peta "ejaan apa adanya" -> "ejaan resmi", dibangun sekali di luar
        // perulangan supaya tidak dirakit ulang untuk tiap baris.
        $daftarJalur = collect(config('pendaftaran.jalur_masuk'))
            ->mapWithKeys(fn (string $j) => [mb_strtolower($j) => $j])
            ->all();

        $siap = [];
        $galat = [];
        $sekarang = now();

        foreach ($baris as $data) {
            $no = $data['_baris'];
            $pesan = [];

            $nim = $data['nim'] ?? '';
            $nama = $data['nama'] ?? '';
            $email = $data['email'] ?? '';
            $prodiMentah = trim((string) ($data['prodi'] ?? ''));
            $password = $data['password'] ?? '';

            if ($nim === '') {
                $pesan[] = 'NIM wajib diisi';
            } elseif (mb_strlen($nim) > 20) {
                $pesan[] = 'NIM maksimal 20 karakter';
            } elseif ($nimTerpakai->has(mb_strtolower($nim))) {
                $pesan[] = "NIM {$nim} sudah terpakai";
            }

            if ($nama === '') {
                $pesan[] = 'Nama wajib diisi';
            }

            if ($email !== '') {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $pesan[] = "Email {$email} tidak valid";
                } elseif ($emailTerpakai->has(mb_strtolower($email))) {
                    $pesan[] = "Email {$email} sudah terpakai";
                }
            }

            // Dicocokkan dua tahap: persis dulu, lalu setelah jenjang dan moda
            // kuliahnya dilepas. Data akademik lazim menulis prodi sebagai
            // "S1 - PJJ Akuntansi", sementara yang tersimpan di sistem hanya
            // "Akuntansi" — dan menolak baris semacam itu memaksa admin
            // menyunting ratusan sel sebelum bisa mengimpor.
            $prodiId = $prodi->get(mb_strtolower($prodiMentah))
                ?? ($prodiNormal[$this->normalkanProdi($prodiMentah)] ?? null);

            if ($prodiMentah === '') {
                $pesan[] = 'Program studi wajib diisi';
            } elseif ($prodiId === null) {
                $pesan[] = "Program studi \"{$prodiMentah}\" tidak dikenal";
            }

            // Gelombang dibaca sebagai angka. Spreadsheet sering mengirimnya
            // sebagai "3" maupun 3, dan data akademik lazim menulisnya
            // "Gelombang 3".
            //
            // Yang diambil deretan angka PERTAMA, bukan semua angka yang ada.
            // Membuang seluruh non-digit akan menyambung angka yang tidak
            // berhubungan: "Gelombang 1 2026/2027" berubah menjadi gelombang
            // 120262027 — diam-diam, tanpa galat, sebab hasilnya tetap berupa
            // angka yang sah bentuknya.
            $gelombangMentah = trim((string) ($data['gelombang'] ?? ''));
            $gelombang = preg_match('/\d+/', $gelombangMentah, $cocokGelombang)
                ? (int) $cocokGelombang[0]
                : 0;
            $maksGelombang = (int) config('pendaftaran.gelombang_maksimal');

            if ($gelombangMentah === '') {
                $pesan[] = 'Gelombang wajib diisi';
            } elseif ($gelombang < 1 || $gelombang > $maksGelombang) {
                $pesan[] = "Gelombang \"{$gelombangMentah}\" di luar rentang 1-{$maksGelombang}";
            }

            // Jalur masuk dicocokkan tanpa peduli huruf besar-kecil, lalu
            // disimpan memakai ejaan resmi dari config. Spreadsheet gampang
            // membuat "reguler" dan "Reguler" bercampur, dan menyimpan apa
            // adanya akan melahirkan dua jalur berbeda untuk hal yang sama.
            $jalurMentah = trim((string) ($data['jalur_masuk'] ?? ''));
            $jalurMasuk = $daftarJalur[mb_strtolower($jalurMentah)] ?? null;

            if ($jalurMentah === '') {
                $pesan[] = 'Jalur masuk wajib diisi';
            } elseif ($jalurMasuk === null) {
                $pesan[] = "Jalur masuk \"{$jalurMentah}\" tidak dikenal. Pilihannya: "
                    . implode(', ', config('pendaftaran.jalur_masuk'));
            }

            if ($password !== '' && mb_strlen($password) < 8) {
                $pesan[] = 'Password minimal 8 karakter';
            }

            if ($pesan) {
                $galat[] = "Baris {$no}: " . implode('; ', $pesan);

                continue;
            }

            // Kunci duplikat di dalam berkas itu sendiri, bukan cuma terhadap database.
            $nimTerpakai->put(mb_strtolower($nim), true);

            if ($email !== '') {
                $emailTerpakai->put(mb_strtolower($email), true);
            }

            $siap[] = [
                'nim' => $nim,
                'nama' => $nama,
                'name' => $nama,
                'email' => $email !== '' ? $email : null,
                'prodi_id' => $prodiId,
                'tahun_ajar_id' => $tahunAjarId,
                'gelombang' => $gelombang,
                'jalur_masuk' => $jalurMasuk,
                'role' => 'mahasiswa',
                // Hanya password yang benar-benar diisi admin yang di-hash
                // sendiri-sendiri; sisanya memakai hash bersama di atas.
                'password' => $password !== '' ? Hash::make($password) : $hashTanpaPassword,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        return [$siap, $galat];
    }

    /**
     * Nama prodi tanpa jenjang dan moda kuliahnya.
     *
     * "S1 - PJJ Akuntansi", "S1 PJJ Akuntansi", dan "Akuntansi" ketiganya
     * menjadi "akuntansi".
     *
     * Yang dibuang hanya penanda di DEPAN nama dan kata "PJJ" — bukan semua
     * kata yang kebetulan mirip. Pencocokannya tetap utuh, bukan sepotong:
     * "Informatika", "Sistem Informasi", dan "Teknologi Informasi" adalah tiga
     * prodi berbeda, dan mencocokkan sebagian nama akan menukar mereka.
     */
    protected function normalkanProdi(string $teks): string
    {
        $hasil = mb_strtolower(trim($teks));

        // Jenjang di depan: S1, S-1, S 1, D3, dan seterusnya. Dibatasi di awal
        // supaya nama prodi yang kebetulan dimulai huruf s atau d tidak
        // terpotong.
        $hasil = preg_replace('/^(s|d)\s*-?\s*[1-4](?![\p{L}\p{N}])/u', '', $hasil);

        // Moda kuliah. Sebagai kata utuh, jadi prodi yang namanya memuat
        // potongan huruf itu tidak ikut terkikis.
        $hasil = preg_replace('/(?<![\p{L}])pjj(?![\p{L}])/u', '', $hasil);

        // Sisa tanda baca dan pemisah jadi spasi, lalu dirapatkan. Dengan ini
        // "s1-akuntansi" dan "S1 - Akuntansi" berakhir sama.
        $hasil = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $hasil);

        return trim(preg_replace('/\s+/u', ' ', $hasil));
    }

    /**
     * Peta nama prodi yang sudah dinormalkan -> id.
     *
     * Nama yang bertabrakan setelah dinormalkan DIBUANG dari peta ini, tidak
     * dipilih salah satu. Kalau sistem memuat "Akuntansi" dan "S1 - PJJ
     * Akuntansi" sekaligus, keduanya menormal ke kunci yang sama dan tidak ada
     * cara menebak mana yang dimaksud — menebaknya berarti sebagian mahasiswa
     * masuk ke prodi yang salah tanpa seorang pun tahu. Pencocokan persis tetap
     * berlaku untuk masing-masing, dan sisanya dilaporkan sebagai tidak
     * dikenal.
     *
     * @param  \Illuminate\Support\Collection<string, int>  $prodi
     * @return array<string, int>
     */
    protected function petaProdiNormal($prodi): array
    {
        $peta = [];
        $bentrok = [];

        foreach ($prodi as $nama => $id) {
            $kunci = $this->normalkanProdi((string) $nama);

            if ($kunci === '') {
                continue;
            }

            if (array_key_exists($kunci, $peta) && $peta[$kunci] !== $id) {
                $bentrok[$kunci] = true;
            } else {
                $peta[$kunci] = $id;
            }
        }

        return array_diff_key($peta, $bentrok);
    }

    protected function slugHeader(string $teks): string
    {
        $teks = mb_strtolower(trim($teks));
        $teks = preg_replace('/\(.*?\)/', '', $teks);          // buang "(opsional)"
        $teks = preg_replace('/[^a-z0-9]+/', '_', $teks);

        return trim($teks, '_');
    }

    /** Lebar kolom template, dikunci ke nama field, bukan ke huruf kolom. */
    protected const LEBAR = [
        'nim' => 18, 'nama' => 30, 'email' => 28,
        'prodi' => 24, 'gelombang' => 14, 'jalur_masuk' => 26, 'password' => 22,
    ];

    protected function tulisHeader(Worksheet $sheet): void
    {
        // Dihitung dari daftar kolom, bukan dipatok A..F. Dulu dipatok, dan
        // menambah satu kolom akan membuat judulnya meleset dari lebarnya.
        $i = 0;
        foreach (self::KOLOM as $field => $judul) {
            $huruf = Coordinate::stringFromColumnIndex(++$i);

            $sheet->setCellValue($huruf . '1', $judul);
            $sheet->getColumnDimension($huruf)->setWidth(self::LEBAR[$field] ?? 20);
        }

        $kolomTerakhir = Coordinate::stringFromColumnIndex(count(self::KOLOM));

        $sheet->getStyle('A1:' . $kolomTerakhir . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'F0C040']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D1B2A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Semua sel diperlakukan sebagai teks supaya NIM berawalan 0 tidak hilang.
        $sheet->getStyle('A2:A' . self::BARIS_TEMPLATE)
            ->getNumberFormat()->setFormatCode('@');
    }

    /**
     * Sheet tersembunyi berisi daftar pilihan, dirujuk oleh dropdown lewat named range.
     */
    protected function buatSheetReferensi(Spreadsheet $spreadsheet, array $prodi): Worksheet
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Referensi');

        $sheet->setCellValue('A1', 'Program Studi');

        foreach ($prodi as $i => $nama) {
            $sheet->setCellValue('A' . ($i + 2), $nama);
        }

        // Jalur masuk menempati kolom B di sheet yang sama. Daftarnya pendek,
        // jadi sheet tersendiri hanya menambah berkas tanpa menambah apa pun.
        $sheet->setCellValue('B1', 'Jalur Masuk');

        foreach (config('pendaftaran.jalur_masuk') as $i => $jalur) {
            $sheet->setCellValue('B' . ($i + 2), $jalur);
        }

        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(26);
        $sheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        return $sheet;
    }

    protected function pasangDropdown(
        Worksheet $sheet,
        Spreadsheet $spreadsheet,
        Worksheet $referensi,
        array $prodi
    ): void {
        // Named range dipakai agar dropdown tetap jalan walau sheet referensinya disembunyikan.
        $spreadsheet->addNamedRange(
            new NamedRange('DAFTAR_PRODI', $referensi, '$A$2:$A$' . (count($prodi) + 1))
        );

        $jalur = config('pendaftaran.jalur_masuk');

        $spreadsheet->addNamedRange(
            new NamedRange('DAFTAR_JALUR', $referensi, '$B$2:$B$' . (count($jalur) + 1))
        );

        // Huruf kolomnya dihitung dari posisi field di self::KOLOM, bukan
        // dipatok 'D' dan 'E'. Menyisipkan kolom baru di tengah dulu akan
        // memindahkan dropdown ke kolom yang salah tanpa ada yang menyadarinya.
        $kolomDari = fn (string $field): string => Coordinate::stringFromColumnIndex(
            array_search($field, array_keys(self::KOLOM), true) + 1
        );

        // Gelombang memakai daftar angka langsung, tidak perlu named range
        // karena pilihannya tetap dan tidak berasal dari database.
        $angkaGelombang = implode(',', range(1, (int) config('pendaftaran.gelombang_dropdown')));

        $daftar = [
            // Program studi HARUS dari daftar: namanya dicocokkan ke tabel
            // prodi, jadi nilai lain memang tidak bisa dipakai.
            $kolomDari('prodi') => [
                '=DAFTAR_PRODI', 'Program Studi',
                'Pilih program studi dari daftar.',
                DataValidation::STYLE_STOP,
                'Gunakan dropdown, nama di luar daftar tidak dikenal sistem.',
            ],

            // Gelombang hanya DISARANKAN dari daftar. Jumlah gelombang tidak
            // dibatasi aturan apa pun, jadi dropdown yang menolak akan
            // menghalangi angka yang sah — seperti gelombang 12 yang pernah
            // tertolak. Peringatan saja, dan angka lain tetap bisa diketik.
            $kolomDari('gelombang') => [
                '"' . $angkaGelombang . '"', 'Gelombang',
                'Pilih dari daftar, atau ketik angka lain kalau gelombangnya lebih tinggi.',
                DataValidation::STYLE_WARNING,
                'Angka ini di luar daftar. Tetap boleh dipakai selama gelombangnya memang benar.',
            ],

            // Jalur masuk HARUS dari daftar, seperti program studi: jalurnya
            // ditetapkan kampus dan jumlahnya memang terbatas, jadi nilai lain
            // bukan data yang sah melainkan salah ketik.
            $kolomDari('jalur_masuk') => [
                '=DAFTAR_JALUR', 'Jalur Masuk',
                'Pilih jalur masuk dari daftar.',
                DataValidation::STYLE_STOP,
                'Gunakan dropdown, jalur di luar daftar tidak dikenal sistem.',
            ],
        ];

        foreach ($daftar as $kolom => [$formula, $judul, $petunjuk, $gaya, $pesanGalat]) {
            $validasi = new DataValidation();
            $validasi->setType(DataValidation::TYPE_LIST);
            $validasi->setErrorStyle($gaya);
            $validasi->setAllowBlank(true);
            $validasi->setShowDropDown(true);
            $validasi->setShowInputMessage(true);
            $validasi->setShowErrorMessage(true);
            $validasi->setPromptTitle($judul);
            $validasi->setPrompt($petunjuk);
            $validasi->setErrorTitle($gaya === DataValidation::STYLE_STOP ? 'Pilihan tidak valid' : 'Di luar daftar');
            $validasi->setError($pesanGalat);
            $validasi->setFormula1($formula);

            // Satu validasi untuk seluruh rentang, bukan satu per sel.
            $sheet->setDataValidation("{$kolom}2:{$kolom}" . self::BARIS_TEMPLATE, $validasi);
        }
    }

    protected function tulisPetunjuk(Spreadsheet $spreadsheet, array $prodi): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Petunjuk');
        $sheet->getColumnDimension('A')->setWidth(110);

        $isi = [
            'CARA MENGISI TEMPLATE IMPOR PESERTA',
            '',
            ' 1. Isi data mulai baris ke-2 pada sheet "Data Peserta". Jangan mengubah atau menghapus baris header.',
            ' 2. Kolom Program Studi dan Jalur Masuk HARUS dipilih lewat dropdown; nilai di luar daftar',
            '    tidak dikenal sistem.',
            '    Kolom Gelombang boleh dipilih dari dropdown ATAU diketik angkanya langsung kalau',
            '    gelombangnya lebih tinggi dari daftar yang tersedia.',
            // Disebut supaya admin tidak lebih dulu menyunting ratusan sel
            // karena menyangka berkasnya perlu dirapikan.
            '    Bila Anda memakai berkas sendiri, bukan template ini: penulisan "Gelombang 10"',
            '    tetap terbaca sebagai 10, dan "S1 - PJJ Akuntansi" tetap terbaca sebagai Akuntansi.',
            '    Nama prodi tetap harus utuh — "Informasi" saja tidak cukup, sebab ada beberapa',
            '    prodi yang memuat kata itu.',
            '    Tahun ajar TIDAK ada di berkas ini — periodenya dipilih sekali saat mengunggah,',
            '    dan berlaku untuk seluruh baris. Satu berkas untuk satu tahun ajar.',
            ' 3. NIM wajib diisi, maksimal 20 karakter, dan tidak boleh sama dengan NIM yang sudah ada di sistem.',
            ' 4. Nama Lengkap wajib diisi.',
            ' 5. Email boleh dikosongkan. Kalau diisi, harus valid dan belum dipakai akun lain.',
            ' 6. Password SEBAIKNYA dikosongkan. Peserta membuat passwordnya sendiri lewat menu',
            '    "Buat Akun" di situs, dan menerimanya lewat email yang diisi di kolom Email.',
            '    Kalau diisi, minimal 8 karakter — tetapi mengisinya untuk banyak baris',
            '    memperlambat impor dan bisa membuatnya kehabisan waktu.',
            ' 7. Semua peserta yang diimpor otomatis berrole "mahasiswa".',
            ' 8. Baris kosong diabaikan, jadi tidak perlu menghapus sisa baris yang tidak terpakai.',
            ' 9. Maksimal ' . self::MAKS_BARIS . ' baris sekali impor.',
            '10. Impor bersifat semua-atau-tidak: bila ada satu baris yang salah, tidak ada data yang tersimpan',
            '    dan seluruh kesalahan dilaporkan sekaligus beserta nomor barisnya.',
            '',
            'Daftar Program Studi yang tersedia: ' . implode(', ', $prodi),
            '',
            'Daftar Jalur Masuk yang tersedia: ' . implode(', ', config('pendaftaran.jalur_masuk')),
            // Disebut di sini, bukan hanya di panel: jalur masuk dipilih
            // massal lewat berkas ini, dan akibatnya tidak terlihat sama sekali
            // dari dalam Excel. Tanpa catatan ini, satu kolom yang salah pilih
            // menutup fitur cashback untuk seluruh baris yang diimpor.
            'Jalur ' . implode(' dan ', config('pendaftaran.jalur_tanpa_cashback', []))
                . ' tidak berhak mengajukan cashback — menunya tidak akan muncul bagi mahasiswa tersebut.',
            '',
            'Template ini dibuat pada ' . now()->format('d M Y H:i') . '. Jika daftar tahun ajar berubah di sistem,',
            'unduh ulang template agar dropdown-nya ikut diperbarui.',
        ];

        foreach ($isi as $i => $teks) {
            $sheet->setCellValue('A' . ($i + 1), $teks);
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        // Barisnya dicari dari isinya, tidak ditulis sebagai angka.
        // Sebelumnya tertulis 'A16:A17' dan itu sudah salah sasaran: yang
        // tercetak tebal justru penggalan kalimat tentang password, bukan judul
        // daftarnya. Angka tetap akan salah lagi setiap kali ada baris
        // petunjuk yang disisipkan di atasnya.
        foreach ($isi as $i => $teks) {
            if (str_starts_with($teks, 'Daftar ')) {
                $sheet->getStyle('A' . ($i + 1))->getFont()->setBold(true);
            }
        }
    }
}
