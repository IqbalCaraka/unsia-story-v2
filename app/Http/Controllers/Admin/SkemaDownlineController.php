<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SkemaDownline;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Skema downline: jenis kemitraan dan besar pendapatan per mahasiswa.
 *
 * Hanya superadmin. Nominal di sini menentukan uang yang dijanjikan kepada
 * mitra, jadi bukan hal yang boleh diubah siapa pun yang bisa masuk panel.
 */
class SkemaDownlineController extends Controller
{
    public function index()
    {
        // withCount, bukan with: yang dibutuhkan daftar ini hanya angkanya,
        // dan memuat seluruh baris downline maupun calon hanya untuk dihitung
        // akan menarik data yang tidak pernah ditampilkan.
        $skemaList = SkemaDownline::query()
            ->withCount([
                'downlines',
                'downlines as downlines_aktif_count' => fn ($q) => $q->where('downlines.status', 'aktif'),
                'calonMahasiswa',
                'calonMahasiswa as calon_berhasil_count' => fn ($q) => $q->berhasil(),
            ])
            ->orderByDesc('aktif')
            ->orderBy('nama')
            ->get();

        return view('admin.skema-downline.index', [
            'skemaList' => $skemaList,

            // Dihitung di sini, bukan di Blade: baris TOTAL harus memakai
            // angka yang sama persis dengan baris-baris di atasnya, dan satu
            // sumber hitungan lebih sulit menyimpang daripada dua.
            'totalDownline' => $skemaList->sum('downlines_count'),
            'totalCalon' => $skemaList->sum('calon_mahasiswa_count'),
            'totalBerhasil' => $skemaList->sum('calon_berhasil_count'),
            'totalPotensi' => $skemaList->sum(
                fn ($s) => $s->uang_pendapatan * $s->calon_mahasiswa_count
            ),
            'totalTerkonfirmasi' => $skemaList->sum(
                fn ($s) => $s->uang_pendapatan * $s->calon_berhasil_count
            ),
        ]);
    }

    public function store(Request $request)
    {
        $this->rapikanNominal($request);

        $validated = $request->validate($this->rules($request), $this->messages());

        SkemaDownline::create($this->normalize($validated));

        return redirect()->route('admin.skema-downline.index')
            ->with('success', 'Skema berhasil ditambahkan.');
    }

    public function update(Request $request, SkemaDownline $skemaDownline)
    {
        $this->rapikanNominal($request);

        $validated = $request->validate($this->rules($request, $skemaDownline), $this->messages());

        $skemaDownline->update($this->normalize($validated));

        return redirect()->route('admin.skema-downline.index')
            ->with('success', 'Skema berhasil diperbarui.');
    }

    /**
     * Skema yang masih dipakai TIDAK boleh dihapus.
     *
     * Kalau dihapus, kolom skema di baris downline-nya ikut dikosongkan dan
     * tarif mereka diam-diam jatuh ke nol — tanpa ada yang memberi tahu. Untuk
     * menghentikan pemakaian skema, nonaktifkan saja; yang sudah memakainya
     * tetap punya acuan nominal.
     */
    public function destroy(SkemaDownline $skemaDownline)
    {
        $dipakai = $skemaDownline->downlines()->count();

        if ($dipakai > 0) {
            return redirect()->route('admin.skema-downline.index')->with(
                'error',
                "Skema \"{$skemaDownline->nama}\" masih dipakai {$dipakai} downline, jadi tidak bisa dihapus. "
                .'Nonaktifkan saja kalau tidak ingin dipakai lagi.'
            );
        }

        $skemaDownline->delete();

        return redirect()->route('admin.skema-downline.index')
            ->with('success', 'Skema berhasil dihapus.');
    }

    /**
     * Membuang titik pemisah ribuan sebelum nominalnya divalidasi.
     *
     * Kolomnya menampilkan "50.000" supaya mudah dibaca dan sulit salah hitung
     * nolnya, tapi yang sampai ke validasi harus "50000" — aturan `integer`
     * menolak titik.
     *
     * Dikerjakan di server, bukan hanya oleh JavaScript yang memformat kolom
     * itu: kalau JS-nya mati atau gagal termuat, isian tetap tersimpan benar.
     * Yang dibuang hanya karakter selain angka; nominal negatif memang tidak
     * berlaku di sini dan sudah ditolak aturan `min:0`.
     */
    protected function rapikanNominal(Request $request): void
    {
        if (! $request->has('uang_pendapatan')) {
            return;
        }

        $bersih = preg_replace('/\D/', '', (string) $request->input('uang_pendapatan'));

        // Kolom yang dikosongkan tetap dibiarkan kosong, supaya aturan
        // `required` yang melaporkannya — bukan berubah jadi 0 diam-diam.
        $request->merge(['uang_pendapatan' => $bersih === '' ? null : $bersih]);
    }

    protected function rules(Request $request, ?SkemaDownline $skema = null): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:100',
                Rule::unique('skema_downlines', 'nama')->ignore($skema),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],

            // Batas atasnya bukan kerewelan: nominal yang kelewat besar hampir
            // pasti salah ketik nol, dan kesalahan itu baru ketahuan setelah
            // angkanya terlanjur dijanjikan ke mitra.
            'uang_pendapatan' => ['required', 'integer', 'min:0', 'max:100000000'],

            'aktif' => ['nullable', 'boolean'],
        ];
    }

    protected function normalize(array $data): array
    {
        // Checkbox yang tidak dicentang tidak ikut terkirim sama sekali, jadi
        // ketiadaannya berarti nonaktif — bukan "biarkan seperti semula".
        $data['aktif'] = (bool) ($data['aktif'] ?? false);

        return $data;
    }

    protected function messages(): array
    {
        return [
            'nama.required' => 'Nama skema wajib diisi.',
            'nama.unique' => 'Sudah ada skema dengan nama itu.',
            'uang_pendapatan.required' => 'Uang pendapatan per mahasiswa wajib diisi.',
            'uang_pendapatan.integer' => 'Uang pendapatan harus berupa angka, tanpa titik atau koma.',
            'uang_pendapatan.max' => 'Uang pendapatan terlalu besar — periksa lagi jumlah nolnya.',
        ];
    }
}
