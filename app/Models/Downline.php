<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'skema_downline_id', 'kode_downline', 'status'])]
class Downline extends Model
{
    public const STATUS = ['aktif', 'tidak_aktif'];

    /** Awalan kode yang dibagikan downline ke calon pendaftar. */
    public const AWALAN_KODE = 'DL';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function socialMedia(): HasMany
    {
        return $this->hasMany(DownlineSocialMedia::class, 'downline_id');
    }

    public function skema(): BelongsTo
    {
        return $this->belongsTo(SkemaDownline::class, 'skema_downline_id');
    }

    public function calonMahasiswa(): HasMany
    {
        return $this->hasMany(CalonMahasiswa::class, 'downline_id');
    }

    /**
     * Tarif per mahasiswa menurut skemanya, atau 0 kalau belum berskema.
     *
     * Dibaca langsung dari skema yang berlaku SEKARANG, bukan disalin ke tiap
     * baris calon. Artinya ketika superadmin mengubah nominal sebuah skema,
     * seluruh hitungan downline yang memakainya ikut berubah — termasuk yang
     * sudah lewat. Itu disengaja: nominalnya satu angka di satu tempat, tidak
     * ada dua versi yang bisa berbeda. Kalau kelak perlu mengunci nominal pada
     * saat pendataan, tarifnya harus disalin ke baris calon_mahasiswa.
     */
    public function tarif(): int
    {
        return $this->skema?->uang_pendapatan ?? 0;
    }

    /** Tarif dikali SELURUH calon yang didata, apa pun statusnya. */
    public function potensiPendapatan(): int
    {
        return $this->tarif() * $this->calonMahasiswa()->count();
    }

    /** Tarif dikali calon yang benar-benar jadi mendaftar. */
    public function pendapatanTerkonfirmasi(): int
    {
        return $this->tarif() * $this->calonMahasiswa()->berhasil()->count();
    }

    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function statusLabel(): string
    {
        return $this->status === 'aktif' ? 'Aktif' : 'Tidak Aktif';
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Kode cadangan, dipakai HANYA kalau tidak ada kode yang diketikkan.
     *
     * Kode downline sekarang diketik superadmin — ia yang tahu kode apa yang
     * mudah diingat dan disebut lisan oleh mitranya. Generator ini tinggal
     * sebagai jaring pengaman untuk pembuatan lewat kode program (seeder,
     * pengujian), supaya tidak ada baris yang lahir tanpa kode sama sekali.
     *
     * Angkanya mulai dari 10000000, bukan 0, supaya selalu delapan digit tanpa
     * perlu ditambah nol di depan — nol di depan mudah hilang saat nilainya
     * tersalin ke spreadsheet atau dibaca sebagai bilangan.
     *
     * Pengulangan di sini hanya mengurangi kemungkinan tabrakan. Yang benar-
     * benar menjamin keunikan adalah indeks unique di tabelnya.
     */
    public static function kodeCadangan(): string
    {
        do {
            $kode = self::AWALAN_KODE . random_int(10000000, 99999999);
        } while (static::where('kode_downline', $kode)->exists());

        return $kode;
    }

    /**
     * Membuat baris downline untuk sebuah akun.
     *
     * $kode yang diisi dipakai apa adanya — itulah yang diketik superadmin.
     * Kalau dibiarkan null, dipakai kodeCadangan().
     *
     * Perulangannya hanya berguna bagi kode cadangan: dua admin yang menyimpan
     * di saat yang sama bisa memperoleh angka yang sama, karena pemeriksaan di
     * kodeCadangan() dan penulisan di sini tidak berlangsung sebagai satu
     * kesatuan. Kode yang diketik tidak diulang — mengganti kode pilihan orang
     * dengan angka acak diam-diam jauh lebih membingungkan daripada menolaknya,
     * dan validasi di controller sudah menolak kode kembar lebih dulu.
     */
    public static function buatUntuk(
        User $user,
        string $status = 'aktif',
        ?int $skemaId = null,
        ?string $kode = null,
    ): self {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return static::create([
                    'user_id' => $user->id,
                    'skema_downline_id' => $skemaId,
                    'kode_downline' => $kode ?? static::kodeCadangan(),
                    'status' => $status,
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // Kodenya diketik, bukan diacak. Mencoba lagi berarti menulis
                // kode yang sama persis dan ditolak lagi.
                if ($kode !== null) {
                    throw $e;
                }

                // Baris untuk user ini sudah ada — bukan tabrakan angka, dan
                // mencoba lagi tidak akan menolong.
                if (static::where('user_id', $user->id)->exists()) {
                    throw $e;
                }

                if ($percobaan >= 5) {
                    throw $e;
                }
            }
        }
    }
}
