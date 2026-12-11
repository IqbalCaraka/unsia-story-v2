<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Downline;
use App\Models\DownlineSocialMedia;
use App\Models\SkemaDownline;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with(['prodi', 'tahunAjar', 'downline.skema'])
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('prodi_id'), fn ($q) => $q->where('prodi_id', $request->prodi_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%' . $request->q . '%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $cari)
                    ->orWhere('name', 'like', $cari)
                    ->orWhere('nim', 'like', $cari)
                    ->orWhere('email', 'like', $cari)
                    // Supaya downline bisa dicari dari kodenya. Angkanya ikut
                    // tercari: "48217390" cocok dengan "DL48217390" karena
                    // pencariannya memakai LIKE di kedua sisi.
                    ->orWhereHas('downline', fn ($d) => $d
                        ->where('kode_downline', 'like', $cari)));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'prodiList' => Prodi::orderBy('nama_prodi')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.users.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->rules($request) + ['password' => 'required|string|min:8|confirmed'],
            $this->messages(),
            $this->attributes()
        );

        $user = User::create($this->normalize($validated));

        $this->sinkronkanDownline($user, $validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $user->load('downline.socialMedia');

        return view('admin.users.edit', $this->formData() + ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate(
            $this->rules($request, $user) + ['password' => 'nullable|string|min:8|confirmed'],
            $this->messages(),
            $this->attributes()
        );

        // Superadmin terakhir tidak boleh diturunkan, nanti tidak ada lagi yang
        // bisa mengelola pengguna dan panel terkunci selamanya.
        if ($user->isSuperadmin() && $validated['role'] !== 'superadmin'
            && User::where('role', 'superadmin')->count() <= 1) {
            return back()->withInput()
                ->withErrors(['role' => 'Ini satu-satunya Super Admin, rolenya tidak bisa diturunkan.']);
        }

        $data = $this->normalize($validated);

        // Password kosong berarti tidak diganti.
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        $this->sinkronkanDownline($user, $validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        if ($user->isSuperadmin() && User::where('role', 'superadmin')->count() <= 1) {
            return back()->with('error', 'Super Admin terakhir tidak bisa dihapus.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Data prodi & tahun ajar untuk dropdown form.
     */
    protected function formData(): array
    {
        return [
            'prodiList' => Prodi::orderBy('nama_prodi')->get(),
            'tahunAjarList' => TahunAjar::orderByDesc('tahun_ajar')->orderBy('ganjil_genap')->get(),

            // Skema nonaktif tetap ikut: downline yang sudah terlanjur
            // memakainya harus tetap terlihat terpilih saat formnya dibuka,
            // kalau tidak, menyimpan perubahan kecil pada akunnya akan diam-
            // diam memindahkannya ke skema lain.
            'skemaList' => SkemaDownline::orderByDesc('aktif')->orderBy('nama')->get(),
        ];
    }

    /**
     * Kewajiban field bergantung role:
     *
     * superadmin / admin : email (untuk login)
     * downline           : email (untuk login) + status downline
     * mahasiswa          : NIM, prodi, tahun ajar, gelombang — emailnya opsional
     *
     * Kode downline tidak divalidasi di sini: digenerate sistem, bukan diisi
     * admin. Yang diisi admin adalah status dan skemanya.
     */
    protected function rules(Request $request, ?User $user = null): array
    {
        $role = $request->input('role');

        // Downline tidak punya NIM, jadi ia masuk memakai email seperti
        // pengelola — walau ia tidak punya akses panel.
        $pakaiEmail = in_array($role, User::ROLE_LOGIN_EMAIL, true);

        // Hanya mahasiswa yang menyimpan data akademik.
        $isMahasiswa = $role === 'mahasiswa';

        // Punya kemitraan downline: rolenya memang downline, ATAU ia mahasiswa
        // yang dicentang merangkap downline.
        //
        // Rangkapnya dibatasi pada mahasiswa. Admin dan superadmin sengaja
        // tidak boleh: merekalah yang menilai performa downline dan menetapkan
        // nominal skemanya, jadi tidak pantas ikut jadi yang dinilai.
        $punyaDownline = $role === 'downline'
            || ($isMahasiswa && $request->boolean('jadi_downline'));

        return [
            'role' => ['required', Rule::in(User::ROLE_SEMUA)],
            'nama' => ['required', 'string', 'max:255'],

            'email' => [
                $pakaiEmail ? 'required' : 'nullable',
                'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'nim' => [
                $isMahasiswa ? 'required' : 'nullable',
                'string', 'max:20',
                Rule::unique('users', 'nim')->ignore($user),
            ],

            'prodi_id' => [$isMahasiswa ? 'required' : 'nullable', 'exists:prodi,id'],
            'tahun_ajar_id' => [$isMahasiswa ? 'required' : 'nullable', 'exists:tahun_ajar,id'],

            // Batas atasnya dari config, bukan ditulis di sini, supaya bisa
            // digeser tanpa menyentuh kode saat kampus menambah gelombang.
            'gelombang' => [
                $isMahasiswa ? 'required' : 'nullable',
                'integer', 'min:1', 'max:' . config('pendaftaran.gelombang_maksimal'),
            ],

            // Daftar tertutup dari config: jalur masuk ditetapkan kampus, jadi
            // nilai di luar daftar bukan data yang sah melainkan salah ketik.
            'jalur_masuk' => [
                $isMahasiswa ? 'required' : 'nullable',
                Rule::in(config('pendaftaran.jalur_masuk')),
            ],

            // Centang "juga menjadi downline" pada akun mahasiswa.
            'jadi_downline' => ['nullable', 'boolean'],

            // Kode downline diketik superadmin, bukan diacak sistem: dialah
            // yang tahu kode apa yang mudah diingat dan disebut lisan oleh
            // mitranya. Bentuknya bebas; yang ditegakkan hanya keunikannya.
            //
            // ignore() memakai baris downline milik akun ini, supaya menyimpan
            // form tanpa mengubah kodenya tidak ditolak karena bentrok dengan
            // dirinya sendiri.
            'kode_downline' => [
                $punyaDownline ? 'required' : 'nullable',
                'string', 'max:50',
                Rule::unique('downlines', 'kode_downline')->ignore($user?->downline?->id),
            ],
            'status_downline' => [
                $punyaDownline ? 'required' : 'nullable',
                Rule::in(Downline::STATUS),
            ],

            // Skema menentukan besar pendapatan per mahasiswa. Wajib dipilih:
            // downline tanpa skema bertarif nol, dan angka nol yang muncul
            // karena kelalaian tidak bisa dibedakan dari nol yang disengaja.
            'skema_downline_id' => [
                $punyaDownline ? 'required' : 'nullable',
                'exists:skema_downlines,id',
            ],

            // Baris sosial media. Platform selalu terkirim karena berupa
            // dropdown; baris yang akunnya dibiarkan kosong dianggap batal dan
            // dibuang di sinkronkanSocialMedia().
            'social_media' => ['nullable', 'array'],
            'social_media.*.platform' => ['required', Rule::in(DownlineSocialMedia::platformYangSah())],
            'social_media.*.akun' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Hanya mahasiswa yang menyimpan data akademik. Pengelola dan downline
     * dikosongkan, supaya tidak ada sisa NIM atau prodi yang tertinggal saat
     * sebuah akun diubah rolenya dari mahasiswa.
     *
     * Kode referal sengaja tidak dikosongkan: ia opsional bagi role lain,
     * jadi nilainya dibiarkan apa adanya.
     *
     * `name` ikut diisi karena dipakai Laravel auth dan topbar admin.
     */
    protected function normalize(array $data): array
    {
        if ($data['role'] !== 'mahasiswa') {
            $data['nim'] = null;
            $data['prodi_id'] = null;
            $data['tahun_ajar_id'] = null;
            $data['gelombang'] = null;
            $data['jalur_masuk'] = null;
        }

        $data['name'] = $data['nama'];

        // Bukan kolom di tabel users; ditangani sinkronkanDownline() dan
        // sinkronkanSocialMedia().
        unset(
            $data['jadi_downline'],
            $data['kode_downline'],
            $data['status_downline'],
            $data['skema_downline_id'],
            $data['social_media'],
        );

        return $data;
    }

    /**
     * Menyelaraskan baris di tabel downlines dengan role akun.
     *
     * Saat sebuah akun berhenti menjadi downline, barisnya tidak dihapus
     * melainkan dinonaktifkan. Dengan begitu kodenya tetap sama kalau kelak ia
     * diaktifkan lagi — penting karena kode itu mungkin sudah tersebar ke
     * calon pendaftar, dan tiap calon yang sudah didata menyimpan salinannya.
     */
    protected function sinkronkanDownline(User $user, array $data): void
    {
        // Diambil langsung dari database, bukan dari relasi yang mungkin sudah
        // ter-cache sebelum role-nya berubah.
        $downline = $user->downline()->first();

        // Sama seperti di rules(): rolenya downline, atau mahasiswa yang
        // merangkap. Keduanya dihitung di satu tempat supaya tidak ada dua
        // gagasan berbeda tentang siapa yang punya kemitraan.
        $punyaDownline = $data['role'] === 'downline'
            || ($data['role'] === 'mahasiswa' && ! empty($data['jadi_downline']));

        if ($punyaDownline) {
            $status = $data['status_downline'] ?? 'aktif';
            $skemaId = $data['skema_downline_id'] ?? null;

            // Dirapikan dari spasi di ujung: kode sering disalin-tempel, dan
            // spasi yang tak terlihat membuat dua kode yang tampak sama
            // diperlakukan sebagai kode berbeda.
            $kode = trim((string) ($data['kode_downline'] ?? '')) ?: null;

            if ($downline) {
                $perubahan = [
                    'status' => $status,
                    'skema_downline_id' => $skemaId,
                ];

                // Kode hanya ditimpa kalau memang ada isinya. Kolom yang
                // dikosongkan tidak boleh menghapus kode yang sudah tersebar.
                if ($kode !== null) {
                    $perubahan['kode_downline'] = $kode;
                }

                $downline->update($perubahan);
            } else {
                $downline = Downline::buatUntuk($user, $status, $skemaId, $kode);
            }

            $this->sinkronkanSocialMedia($downline, $data['social_media'] ?? []);

            return;
        }

        // Sosial media dan skemanya sengaja tidak dihapus di sini. Kalau akun
        // ini kelak jadi downline lagi, catatannya masih utuh — sejalan dengan
        // kodenya yang juga dipertahankan.
        $downline?->update(['status' => 'tidak_aktif']);
    }

    /**
     * Menyelaraskan daftar sosial media downline dengan isian form.
     *
     * Baris yang isinya sama persis dipertahankan apa adanya, supaya tanggal
     * pencatatannya tidak ikut berubah setiap kali form disimpan. Yang hilang
     * dari form dihapus, yang baru ditambahkan.
     */
    protected function sinkronkanSocialMedia(Downline $downline, array $baris): void
    {
        $diminta = [];

        foreach ($baris as $b) {
            $platform = $b['platform'] ?? null;
            $akun = DownlineSocialMedia::rapikanAkun($platform ?? '', $b['akun'] ?? '');

            // Baris kosong berarti admin tidak mengisinya; bukan error.
            if ($platform === null || $akun === '') {
                continue;
            }

            // Dikunci per platform+akun agar baris kembar yang diisi dua kali
            // tidak menabrak indeks unique.
            $diminta[$platform . '|' . mb_strtolower($akun)] = [
                'platform' => $platform,
                'akun' => $akun,
            ];
        }

        $adaSekarang = $downline->socialMedia()->get()
            ->keyBy(fn ($m) => $m->platform . '|' . mb_strtolower($m->akun));

        $dihapus = $adaSekarang->reject(fn ($m, $kunci) => isset($diminta[$kunci]));

        if ($dihapus->isNotEmpty()) {
            $downline->socialMedia()->whereIn('id', $dihapus->pluck('id')->all())->delete();
        }

        foreach (array_diff_key($diminta, $adaSekarang->all()) as $row) {
            $downline->socialMedia()->create($row);
        }
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'Akun admin, super admin, dan downline wajib punya email, karena loginnya memakai email.',
            'nim.required' => 'Akun mahasiswa wajib punya NIM, karena login mahasiswa memakai NIM.',
            'prodi_id.required' => 'Program studi wajib dipilih untuk akun mahasiswa.',
            'tahun_ajar_id.required' => 'Tahun ajar wajib dipilih untuk akun mahasiswa.',
            'gelombang.required' => 'Gelombang pendaftaran wajib diisi untuk akun mahasiswa.',
            'jalur_masuk.required' => 'Jalur masuk wajib dipilih untuk akun mahasiswa.',
            'jalur_masuk.in' => 'Pilih jalur masuk dari daftar yang tersedia.',
            'status_downline.required' => 'Status downline (aktif / tidak aktif) wajib dipilih.',
            'skema_downline_id.required' => 'Skema downline wajib dipilih. Buat dulu di menu Skema Downline kalau belum ada.',
            'skema_downline_id.exists' => 'Skema yang dipilih tidak ada.',
            'kode_downline.required' => 'Kode downline wajib diisi.',
            'kode_downline.unique' => 'Kode itu sudah dipakai downline lain. Pilih kode yang berbeda.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }

    protected function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'prodi_id' => 'program studi',
            'tahun_ajar_id' => 'tahun ajar',
            'gelombang' => 'gelombang',
            'jalur_masuk' => 'jalur masuk',
            'status_downline' => 'status downline',
            'skema_downline_id' => 'skema downline',
            'kode_downline' => 'kode downline',
        ];
    }
}
