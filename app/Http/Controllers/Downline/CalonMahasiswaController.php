<?php

namespace App\Http\Controllers\Downline;

use App\Http\Controllers\Controller;
use App\Models\CalonMahasiswa;
use App\Models\Downline;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Pendataan calon mahasiswa oleh downline.
 *
 * Seluruh method bekerja pada downline yang sedang login. Tidak ada satu pun
 * jalan di sini untuk menyentuh data downline lain: id downline tidak pernah
 * diambil dari request, selalu dari akun yang sedang masuk.
 */
class CalonMahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $downline = $this->downlineSaya();

        $calon = $downline->calonMahasiswa()
            ->with('prodi')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%'.$request->q.'%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $cari)
                    ->orWhere('no_hp', 'like', $cari)
                    ->orWhere('email', 'like', $cari));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('downline.calon.index', [
            'downline' => $downline,
            'calon' => $calon,
            'prodiList' => Prodi::orderBy('nama_prodi')->get(),

            // Dihitung dari SELURUH calon milik downline ini, bukan dari baris
            // yang sedang tampil: halaman kedua dan hasil pencarian tidak
            // boleh mengubah angka pendapatannya.
            'jumlahSemua' => $downline->calonMahasiswa()->count(),
            'jumlahBerhasil' => $downline->calonMahasiswa()->berhasil()->count(),
            'potensi' => $downline->potensiPendapatan(),
            'terkonfirmasi' => $downline->pendapatanTerkonfirmasi(),
        ]);
    }

    public function store(Request $request)
    {
        $downline = $this->downlineSaya();

        $validated = $request->validate(
            $this->rules($downline),
            $this->messages(),
            $this->attributes()
        );

        $downline->calonMahasiswa()->create($validated + [
            // Disalin saat pendataan, bukan dibaca dari relasi ketika
            // ditampilkan: kode downline boleh berubah kelak, dan yang perlu
            // diingat adalah kode yang benar-benar dibagikan ke orang ini.
            'kode_downline' => $downline->kode_downline,
        ]);

        return redirect()->route('downline.calon.index')
            ->with('success', 'Calon mahasiswa berhasil didata.');
    }

    public function update(Request $request, CalonMahasiswa $calon)
    {
        $downline = $this->downlineSaya();
        $this->pastikanMilikSaya($calon, $downline);

        $validated = $request->validate(
            $this->rules($downline, $calon),
            $this->messages(),
            $this->attributes()
        );

        $calon->update($validated);

        return redirect()->route('downline.calon.index')
            ->with('success', 'Data calon mahasiswa berhasil diperbarui.');
    }

    public function destroy(CalonMahasiswa $calon)
    {
        $this->pastikanMilikSaya($calon, $this->downlineSaya());

        $calon->delete();

        return redirect()->route('downline.calon.index')
            ->with('success', 'Data calon mahasiswa berhasil dihapus.');
    }

    /** Baris downline milik akun yang sedang login. */
    protected function downlineSaya(): Downline
    {
        // Middleware sudah memastikan role dan status aktifnya, jadi kalau
        // barisnya tidak ada di sini berarti datanya memang rusak — lebih baik
        // berhenti daripada diam-diam bekerja pada data yang salah.
        return Auth::user()->downline()->firstOrFail();
    }

    /**
     * Menolak baris milik downline lain.
     *
     * 404, bukan 403: downline tidak perlu tahu bahwa nomor itu ada dan milik
     * orang lain.
     */
    protected function pastikanMilikSaya(CalonMahasiswa $calon, Downline $downline): void
    {
        abort_unless($calon->downline_id === $downline->id, 404);
    }

    protected function rules(Downline $downline, ?CalonMahasiswa $calon = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],

            // Pola yang sama dengan form Minta Dihubungi, supaya tidak ada dua
            // gagasan berbeda tentang "nomor yang sah" di dalam satu aplikasi.
            'no_hp' => [
                'required', 'string', 'regex:/^[0-9+().\-\s]{8,25}$/',

                // Satu downline tidak perlu mendata nomor yang sama dua kali.
                // Dibatasi pada downline-nya sendiri: dua mitra boleh
                // mendampingi orang yang sama.
                Rule::unique('calon_mahasiswa', 'no_hp')
                    ->where('downline_id', $downline->id)
                    ->ignore($calon),
            ],

            'email' => ['nullable', 'email', 'max:150'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'status' => ['nullable', Rule::in(CalonMahasiswa::STATUS)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama.required' => 'Nama calon wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, dan tanda + ( ) -',
            'no_hp.unique' => 'Nomor itu sudah pernah Anda data sebelumnya.',
            'email.email' => 'Format email tidak benar.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'no_hp' => 'nomor HP',
            'prodi_id' => 'prodi tujuan',
        ];
    }
}
