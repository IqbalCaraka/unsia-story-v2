<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'nim', 'nama', 'foto_profil', 'prodi_id', 'role', 'tahun_ajar_id', 'gelombang', 'jalur_masuk'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terakhir_login_pada' => 'datetime',
            'password_dikirim_pada' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function tahunAjar(): BelongsTo
    {
        return $this->belongsTo(TahunAjar::class);
    }

    /**
     * "Gelombang 3, 2026/2027 Genap" — kapan mahasiswa ini mendaftar.
     *
     * Tahun ajar saja belum cukup: satu periode dibuka dalam beberapa
     * gelombang, jadi keduanya baru lengkap kalau disebut bersama.
     */
    public function periodeMasuk(): string
    {
        $bagian = array_filter([
            $this->gelombang ? 'Gelombang ' . $this->gelombang : null,
            $this->tahunAjar?->label,
        ]);

        return $bagian ? implode(', ', $bagian) : '—';
    }

    /**
     * Apakah jalur masuk mahasiswa ini menutup haknya atas cashback.
     *
     * Penerima beasiswa tidak membayar biaya pendaftaran, sehingga tidak ada
     * yang bisa dikembalikan. Daftar jalurnya ada di config/pendaftaran.php,
     * bukan ditulis di sini: aturannya bisa berubah tanpa menyentuh kode.
     *
     * Jalur masuk yang kosong TIDAK dianggap tanpa hak. Data mahasiswa lama
     * jalur masuknya belum pernah dicatat, dan menutup cashback atas dasar
     * kolom kosong akan menolak orang yang sebenarnya berhak.
     */
    public function jalurTanpaCashback(): bool
    {
        return in_array($this->jalur_masuk, config('pendaftaran.jalur_tanpa_cashback', []), true);
    }

    /**
     * Apakah menu Cashback perlu ditampilkan untuk mahasiswa ini.
     *
     * Mahasiswa tanpa hak cashback tetap dibukakan menunya bila ia sudah punya
     * pengajuan. Jalur masuk sering baru diisi admin setelah data lamanya
     * dilengkapi — jadi tanpa pengecualian ini, mahasiswa yang cashback-nya
     * sudah dibayar bisa kehilangan akses ke riwayat dan bukti transfernya
     * sendiri hanya karena kolom jalurnya baru terisi belakangan.
     */
    public function perluMenuCashback(): bool
    {
        return ! $this->jalurTanpaCashback() || $this->pengajuanCashback()->exists();
    }

    /**
     * Data downline, hanya ada kalau rolenya downline. Dibuat dan dinonaktifkan
     * oleh UserController saat role diubah.
     */
    public function downline(): HasOne
    {
        return $this->hasOne(Downline::class);
    }

    public function pengajuanUbahNim(): HasMany
    {
        return $this->hasMany(PengajuanUbahNim::class);
    }

    public function pengajuanCashback(): HasMany
    {
        return $this->hasMany(PengajuanCashback::class);
    }

    /**
     * Pengajuan ubah NIM yang masih menunggu keputusan admin, kalau ada.
     */
    public function pengajuanNimMenunggu(): ?PengajuanUbahNim
    {
        return $this->pengajuanUbahNim()->menunggu()->latest('id')->first();
    }

    /**
     * URL foto profil, atau null kalau berkasnya tidak ada.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto_profil) {
            return null;
        }

        return asset($this->foto_profil);
    }

    /**
     * Nama yang dipakai menyapa dan mencocokkan pengguna.
     *
     * Kolom `nama` diisi saat impor data akademik, sedangkan `name` berasal
     * dari tabel bawaan Laravel dan selalu terisi. Keduanya dipertahankan,
     * jadi urutan ini perlu disepakati di satu tempat — kalau tidak, satu
     * halaman bisa menampilkan nama impor sementara halaman lain menampilkan
     * nama bawaan untuk orang yang sama.
     */
    public function getNamaLengkapAttribute(): string
    {
        return trim($this->nama ?? $this->name ?? '');
    }

    /**
     * Inisial untuk avatar cadangan saat belum ada foto.
     */
    public function getInisialAttribute(): string
    {
        $nama = $this->nama_lengkap;

        if ($nama === '') {
            return '?';
        }

        $bagian = preg_split('/\s+/', $nama);

        return mb_strtoupper(mb_substr($bagian[0], 0, 1) . (count($bagian) > 1 ? mb_substr(end($bagian), 0, 1) : ''));
    }

    /** Role yang boleh membuka panel admin. */
    public const ROLE_PENGELOLA = ['superadmin', 'admin'];

    /** Seluruh role yang sah. Dipakai validasi agar tidak ada daftar kembar. */
    public const ROLE_SEMUA = ['superadmin', 'admin', 'mahasiswa', 'downline'];

    /**
     * Role yang masuk memakai email, bukan NIM. Downline ikut di sini karena
     * bukan mahasiswa dan tidak punya NIM, walau ia bukan pengelola panel.
     */
    public const ROLE_LOGIN_EMAIL = ['superadmin', 'admin', 'downline'];

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Admin maupun superadmin. Dipakai untuk hal yang berlaku bagi
     * keduanya: akses panel, wajib punya email, arah redirect setelah login.
     */
    public function isPengelola(): bool
    {
        return in_array($this->role, self::ROLE_PENGELOLA, true);
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    /**
     * Rolenya downline — yaitu mitra yang BUKAN mahasiswa maupun pengelola.
     *
     * Ini soal jenis akunnya, bukan soal boleh-tidaknya membuka halaman
     * downline. Untuk itu pakai downlineAktif(), sebab seorang mahasiswa pun
     * bisa merangkap downline.
     */
    public function isDownline(): bool
    {
        return $this->role === 'downline';
    }

    /**
     * Berhak bekerja sebagai downline: punya baris downline yang berstatus
     * aktif, apa pun rolenya.
     *
     * Dipisahkan dari role karena justru mahasiswa yang sudah memakai kode
     * referral adalah calon downline terbaik — ia sudah merasakan sendiri
     * programnya. Kalau keduanya disatukan dalam satu kolom role, menjadikan
     * dia downline berarti menghapus NIM, prodi, dan akses cashback-nya; orang
     * yang paling cocok justru yang paling dirugikan.
     *
     * Tabel `downlines` memang sudah terpisah dan terkunci pada user_id, jadi
     * rangkap ini tidak menuntut perubahan bentuk basis data.
     */
    public function downlineAktif(): bool
    {
        return (bool) $this->downline?->aktif();
    }

    /**
     * Role yang menyimpan data akademik (NIM, prodi, tahun ajar). Hanya
     * mahasiswa; downline dan pengelola tidak.
     */
    public function punyaDataAkademik(): bool
    {
        return $this->isMahasiswa();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'superadmin' => 'Super Admin',
            'admin' => 'Admin',
            'downline' => 'Downline',
            'mahasiswa' => 'Mahasiswa',
            default => $this->role,
        };
    }

    public function scopeMahasiswa($query)
    {
        return $query->where('role', 'mahasiswa');
    }

    public function scopeDownline($query)
    {
        return $query->where('role', 'downline');
    }
}
