<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjar;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class TahunAjarController extends Controller
{
    /**
     * Letak berkas kalender, relatif terhadap public/.
     *
     * Dipindahkan langsung ke public/, bukan lewat storage disk, mengikuti cara
     * unggahan lain di proyek ini. Alasannya praktis: hosting cPanel yang
     * dipakai tidak selalu punya symlink storage, dan berkas yang tidak bisa
     * dibuka pengunjung sama saja dengan tidak terunggah.
     */
    private const FOLDER_KALENDER = 'assets/document/kalender';

    /** Batas ukuran unggahan dalam kilobyte. */
    private const MAKS_KALENDER_KB = 8192;
    public function index()
    {
        $tahunAjarList = TahunAjar::withCount(['users', 'pengajuanCashback'])
            ->orderByDesc('tahun_ajar')
            ->orderBy('ganjil_genap')
            ->paginate(20);

        return view('admin.tahun-ajar.index', compact('tahunAjarList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $tahunAjar = TahunAjar::create($this->tanpaBerkas($validated));

        if ($request->hasFile('kalender')) {
            $tahunAjar->update(['kalender' => $this->simpanKalender($request->file('kalender'), $tahunAjar)]);
        }

        return redirect()->route('admin.tahun-ajar.index')
            ->with('success', 'Tahun ajar berhasil ditambahkan.');
    }

    public function update(Request $request, TahunAjar $tahunAjar)
    {
        // Bag terpisah per baris supaya error muncul di modal yang benar,
        // bukan di form "tambah" yang ada di halaman yang sama.
        $validated = $request->validateWithBag(
            "tahunAjar{$tahunAjar->id}",
            $this->rules($tahunAjar),
            $this->messages(),
            $this->attributes()
        );

        $isi = $this->tanpaBerkas($validated);

        if ($request->hasFile('kalender')) {
            // Berkas lamanya dibuang SESUDAH yang baru tersimpan, bukan sebelum.
            // Kalau urutannya dibalik dan unggahan barunya gagal, kalender yang
            // sudah tayang ikut hilang tanpa penggantinya.
            $lama = $tahunAjar->kalender;
            $isi['kalender'] = $this->simpanKalender($request->file('kalender'), $tahunAjar);

            $this->hapusBerkas($lama);
        } elseif ($request->boolean('hapus_kalender')) {
            $this->hapusBerkas($tahunAjar->kalender);

            $isi['kalender'] = null;
            // Penandanya ikut dimatikan. Aktif tanpa berkas hanya menghasilkan
            // penampil kosong di halaman publik.
            $isi['kalender_aktif'] = false;
        }

        $tahunAjar->update($isi);

        return redirect()->route('admin.tahun-ajar.index')
            ->with('success', 'Tahun ajar berhasil diperbarui.');
    }

    public function destroy(TahunAjar $tahunAjar)
    {
        // FK-nya nullOnDelete, jadi mahasiswa tidak ikut terhapus tapi tahun ajarnya jadi kosong.
        if ($jumlah = $tahunAjar->users()->count()) {
            return back()->with('error',
                "Tahun ajar ini masih dipakai {$jumlah} pengguna. Pindahkan dulu pengguna tersebut sebelum menghapus.");
        }

        // FK cashback sengaja restrictOnDelete: riwayat pembayaran tidak boleh kehilangan periodenya.
        if ($jumlah = $tahunAjar->pengajuanCashback()->count()) {
            return back()->with('error',
                "Tahun ajar ini punya {$jumlah} pengajuan cashback dan tidak bisa dihapus.");
        }

        // Berkas kalendernya ikut dibuang. Tanpa ini folder unggahan terus
        // bertambah oleh berkas yang tidak lagi ditunjuk baris mana pun, dan
        // tidak ada yang tahu mana yang masih terpakai.
        $this->hapusBerkas($tahunAjar->kalender);

        $tahunAjar->delete();

        return redirect()->route('admin.tahun-ajar.index')
            ->with('success', 'Tahun ajar berhasil dihapus.');
    }

    /**
     * Menyimpan PDF kalender, memulangkan letaknya relatif terhadap public/.
     *
     * Nama berkasnya DIBUAT SENDIRI, bukan memakai nama asli unggahan. Nama dari
     * pengguna bisa mengandung spasi, tanda baca, atau aksara yang menyulitkan di
     * URL — dan dua unggahan bernama sama akan saling menimpa. Penanda waktu di
     * belakangnya memastikan tiap unggahan punya namanya sendiri.
     */
    private function simpanKalender(UploadedFile $berkas, TahunAjar $tahunAjar): string
    {
        $tujuan = public_path(self::FOLDER_KALENDER);

        if (! File::isDirectory($tujuan)) {
            File::makeDirectory($tujuan, 0755, true);
        }

        $nama = 'kalender-'
            . str_replace('/', '-', $tahunAjar->tahun_ajar)
            . '-' . $tahunAjar->ganjil_genap
            . '-' . now()->format('YmdHis')
            . '.pdf';

        $berkas->move($tujuan, $nama);

        return self::FOLDER_KALENDER . '/' . $nama;
    }

    private function hapusBerkas(?string $jalur): void
    {
        if ($jalur && File::exists(public_path($jalur))) {
            File::delete(public_path($jalur));
        }
    }

    /**
     * Isian tanpa kolom berkas.
     *
     * Kolom `kalender` TIDAK boleh ikut terisi dari hasil validasi: nilainya
     * adalah objek berkas unggahan, dan menyimpannya apa adanya akan mengisi
     * kolom itu dengan nama kelas, bukan letak berkasnya.
     */
    private function tanpaBerkas(array $validated): array
    {
        unset($validated['kalender']);

        return $validated;
    }

    protected function rules(?TahunAjar $tahunAjar = null): array
    {
        return [
            'tahun_ajar' => [
                'required', 'string', 'max:20',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajar')
                    ->where(fn ($q) => $q->where('ganjil_genap', request('ganjil_genap')))
                    ->ignore($tahunAjar),
            ],
            'ganjil_genap' => ['required', Rule::in(['ganjil', 'genap'])],
            // 0 berarti periode ini tidak membuka cashback.
            'nominal_cashback' => ['required', 'numeric', 'min:0', 'max:99999999'],

            // mimes DAN mimetypes dua-duanya. Yang pertama memeriksa ekstensi,
            // yang kedua isi berkasnya — dan berkas apa pun bisa dinamai .pdf.
            'kalender' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAKS_KALENDER_KB],

            'kalender_aktif' => ['nullable', 'boolean'],
            'hapus_kalender' => ['nullable', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'tahun_ajar.regex' => 'Format tahun ajar harus seperti 2025/2026.',
            'tahun_ajar.unique' => 'Kombinasi tahun ajar dan semester ini sudah ada.',
            'kalender.mimes' => 'Kalender akademik harus berupa berkas PDF.',
            'kalender.mimetypes' => 'Berkasnya bukan PDF yang sah.',
            'kalender.max' => 'Ukuran kalender maksimal '.(self::MAKS_KALENDER_KB / 1024).' MB.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'tahun_ajar' => 'tahun ajar',
            'ganjil_genap' => 'semester',
            'kalender' => 'kalender akademik',
        ];
    }
}
