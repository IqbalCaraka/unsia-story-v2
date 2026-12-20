<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KalenderAkademik;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Kalender akademik per tahun ajar.
 *
 * Tabelnya tersendiri, bukan kolom di tahun_ajar. Alasannya ada di migrasinya:
 * tahun_ajar unik per kombinasi tahun DAN semester, sementara satu kalender
 * memuat ganjil dan genap sekaligus dalam satu PDF.
 */
class KalenderAkademikController extends Controller
{
    /**
     * Letak berkas, relatif terhadap public/.
     *
     * Dipindahkan langsung ke public/, bukan lewat storage disk, mengikuti cara
     * unggahan lain di proyek ini: hosting cPanel yang dipakai tidak punya
     * symlink storage, dan berkas yang tidak bisa dibuka pengunjung sama saja
     * dengan tidak terunggah.
     */
    private const FOLDER = 'assets/document/kalender';

    /** Batas ukuran unggahan dalam kilobyte. */
    private const MAKS_KB = 8192;

    public function index()
    {
        return view('admin.kalender.index', [
            'daftar' => KalenderAkademik::orderByDesc('tahun_ajar')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $kalender = KalenderAkademik::create([
            'tahun_ajar' => $validated['tahun_ajar'],
            'aktif' => $request->boolean('aktif'),
        ]);

        if ($request->hasFile('berkas')) {
            $kalender->update(['berkas' => $this->simpan($request->file('berkas'), $kalender)]);
        }

        return redirect()->route('admin.kalender.index')
            ->with('success', 'Kalender akademik berhasil ditambahkan.');
    }

    public function update(Request $request, KalenderAkademik $kalender)
    {
        // Bag terpisah per baris supaya galatnya muncul di modal yang benar,
        // bukan di form "tambah" yang ada di halaman yang sama.
        $validated = $request->validateWithBag(
            "kalender{$kalender->id}",
            $this->rules($kalender),
            $this->messages(),
            $this->attributes()
        );

        $isi = [
            'tahun_ajar' => $validated['tahun_ajar'],
            'aktif' => $request->boolean('aktif'),
        ];

        if ($request->hasFile('berkas')) {
            // Berkas lamanya dibuang SESUDAH yang baru tersimpan, bukan sebelum.
            // Kalau urutannya dibalik dan unggahan barunya gagal, kalender yang
            // sudah tayang ikut hilang tanpa penggantinya.
            $lama = $kalender->berkas;
            $isi['berkas'] = $this->simpan($request->file('berkas'), $kalender);

            $this->hapusBerkas($lama, $isi['berkas']);
        } elseif ($request->boolean('hapus_berkas')) {
            $this->hapusBerkas($kalender->berkas);

            $isi['berkas'] = null;
            // Penandanya ikut dimatikan. Aktif tanpa berkas hanya menghasilkan
            // penampil kosong di halaman publik.
            $isi['aktif'] = false;
        }

        $kalender->update($isi);

        return redirect()->route('admin.kalender.index')
            ->with('success', 'Kalender akademik berhasil diperbarui.');
    }

    public function destroy(KalenderAkademik $kalender)
    {
        // Berkasnya ikut dibuang. Tanpa ini folder unggahan terus bertambah oleh
        // berkas yang tidak lagi ditunjuk baris mana pun, dan tidak ada yang tahu
        // mana yang masih terpakai.
        $this->hapusBerkas($kalender->berkas);

        $kalender->delete();

        return redirect()->route('admin.kalender.index')
            ->with('success', 'Kalender akademik berhasil dihapus.');
    }

    /**
     * Menyimpan PDF, memulangkan letaknya relatif terhadap public/.
     *
     * Nama berkasnya DIBUAT SENDIRI, bukan memakai nama asli unggahan. Nama dari
     * pengguna bisa mengandung spasi, tanda baca, atau aksara yang menyulitkan
     * di URL.
     *
     * Penanda waktunya disertai aksara acak, BUKAN detik saja. Mengganti berkas
     * dua kali dalam detik yang sama menghasilkan nama yang persis sama,
     * sehingga unggahan baru menimpa yang lama di jalur yang sama - lalu
     * pembuangan berkas lama ikut menghapus yang baru, dan kalender yang
     * seharusnya tergantikan malah hilang sama sekali.
     */
    private function simpan(UploadedFile $berkas, KalenderAkademik $kalender): string
    {
        $tujuan = public_path(self::FOLDER);

        if (! File::isDirectory($tujuan)) {
            File::makeDirectory($tujuan, 0755, true);
        }

        $nama = 'kalender-'
            . str_replace('/', '-', $kalender->tahun_ajar)
            . '-' . now()->format('YmdHis')
            . '-' . Str::lower(Str::random(6))
            . '.pdf';

        $berkas->move($tujuan, $nama);

        return self::FOLDER . '/' . $nama;
    }

    /**
     * @param  string|null  $kecuali  Jalur yang TIDAK boleh ikut terhapus.
     *
     * Pengamanan kedua atas masalah yang sama: kalau karena sebab apa pun jalur
     * lama dan baru ternyata sama, yang baru tidak ikut terbuang.
     */
    private function hapusBerkas(?string $jalur, ?string $kecuali = null): void
    {
        if ($jalur === null || $jalur === $kecuali) {
            return;
        }

        if (File::exists(public_path($jalur))) {
            File::delete(public_path($jalur));
        }
    }

    protected function rules(?KalenderAkademik $kalender = null): array
    {
        return [
            'tahun_ajar' => [
                'required', 'string', 'max:20',
                'regex:/^\d{4}\/\d{4}$/',
                // Unik tanpa syarat semester, berbeda dari tabel tahun_ajar:
                // satu tahun akademik hanya punya satu kalender.
                Rule::unique('kalender_akademik', 'tahun_ajar')->ignore($kalender),
            ],

            // mimes DAN mimetypes dua-duanya. Yang pertama memeriksa ekstensi,
            // yang kedua isi berkasnya — dan berkas apa pun bisa dinamai .pdf.
            'berkas' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAKS_KB],

            'aktif' => ['nullable', 'boolean'],
            'hapus_berkas' => ['nullable', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'tahun_ajar.regex' => 'Format tahun ajar harus seperti 2026/2027.',
            'tahun_ajar.unique' => 'Kalender untuk tahun ajar ini sudah ada.',
            'berkas.mimes' => 'Kalender akademik harus berupa berkas PDF.',
            'berkas.mimetypes' => 'Berkasnya bukan PDF yang sah.',
            'berkas.max' => 'Ukuran kalender maksimal '.(self::MAKS_KB / 1024).' MB.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'tahun_ajar' => 'tahun ajar',
            'berkas' => 'kalender akademik',
        ];
    }
}
