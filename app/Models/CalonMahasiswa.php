<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prospek yang didata seorang downline. Bukan akun, hanya catatan.
 */
#[Fillable(['downline_id', 'kode_downline', 'nama', 'no_hp', 'email', 'prodi_id', 'status', 'catatan'])]
class CalonMahasiswa extends Model
{
    protected $table = 'calon_mahasiswa';

    /** Seluruh status yang sah. Dipakai validasi agar tidak ada daftar kembar. */
    public const STATUS = ['baru', 'dihubungi', 'mendaftar', 'batal'];

    /**
     * Status yang berarti orangnya benar-benar jadi mendaftar.
     *
     * Hanya baris berstatus ini yang dihitung sebagai pendapatan terkonfirmasi;
     * sisanya baru potensi.
     */
    public const STATUS_BERHASIL = 'mendaftar';

    public function downline(): BelongsTo
    {
        return $this->belongsTo(Downline::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /**
     * Sengaja TIDAK dinamai berhasil(), karena ada scopeBerhasil() di bawah.
     * Method instans dan scope dengan nama sama membuat CalonMahasiswa::berhasil()
     * terbaca PHP sebagai pemanggilan statis atas method instans ini, bukan
     * diteruskan ke scope-nya — dan errornya baru muncul saat dijalankan.
     */
    public function sudahMendaftar(): bool
    {
        return $this->status === self::STATUS_BERHASIL;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'dihubungi' => 'Dihubungi',
            'mendaftar' => 'Mendaftar',
            'batal' => 'Batal',
            default => $this->status,
        };
    }

    /** Warna lencana Bootstrap untuk tiap status. */
    public function statusWarna(): string
    {
        return match ($this->status) {
            'baru' => 'secondary',
            'dihubungi' => 'warning text-dark',
            'mendaftar' => 'success',
            'batal' => 'danger',
            default => 'light text-dark',
        };
    }

    /**
     * Tautan WhatsApp ke calon, atau null kalau nomornya tidak masuk akal.
     *
     * Memakai penormal yang sama dengan permintaan callback, supaya tidak ada
     * dua cara membentuk nomor yang bisa menyimpang satu sama lain.
     */
    public function tautanWa(): ?string
    {
        return \App\Support\Telepon::tautanWa($this->no_hp);
    }

    /**
     * Nama tabelnya disebut tersurat, bukan 'status' saja.
     *
     * Tabel `downlines` juga punya kolom `status` (aktif / tidak_aktif), dan
     * begitu keduanya ikut dalam satu kueri — misalnya lewat relasi tembus
     * dari SkemaDownline — MySQL menolak "status" karena ambigu. Menyebut
     * tabelnya membuat scope ini aman dipakai di mana pun.
     */
    public function scopeBerhasil($query)
    {
        return $query->where($this->getTable().'.status', self::STATUS_BERHASIL);
    }
}
