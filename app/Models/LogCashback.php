<?php

namespace App\Models;

use App\Casts\TerenkripsiLunak;
use App\Models\Concerns\MendeteksiTeksPolos;
use App\Models\Concerns\PunyaBerkasBukti;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pengajuan_cashback_id', 'aksi', 'oleh_user_id', 'status_lama', 'status_baru',
    'catatan', 'bukti_path', 'bukti_nama',
])]
class LogCashback extends Model
{
    use MendeteksiTeksPolos, PunyaBerkasBukti;

    protected $table = 'log_cashback';

    /** Baris log tidak pernah diubah, jadi updated_at tidak dipakai. */
    public const UPDATED_AT = null;

    /**
     * Catatan log disimpan terenkripsi.
     *
     * Isinya dirangkai dari nomor rekening dan nama pemiliknya — lihat
     * CashbackController, yang menuliskan "{penyedia} {nomor} a.n. {nama}"
     * ke sini. Jadi mengenkripsi kolom nomor di pengajuan_cashback tanpa
     * mengenkripsi catatan ini tidak menutup apa pun: nomornya tetap
     * terbaca utuh di tabel log.
     */
    protected function casts(): array
    {
        return ['catatan' => TerenkripsiLunak::class];
    }

    /**
     * Satu-satunya daftar aksi yang sah. Kolomnya varchar biasa, jadi menambah
     * jenis peristiwa cukup di sini.
     */
    public const AKSI = [
        'diajukan' => 'Diajukan mahasiswa',
        'diverifikasi' => 'Diverifikasi admin',
        'dibayar' => 'Dibayar admin',
        'ditolak' => 'Ditolak admin',
        'dibatalkan' => 'Dibatalkan mahasiswa',
        'bukti_diganti' => 'Bukti pembayaran diganti admin',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanCashback::class, 'pengajuan_cashback_id');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }

    public function aksiLabel(): string
    {
        return self::AKSI[$this->aksi] ?? $this->aksi;
    }

    /**
     * Nama pelaku saat log ditampilkan. Akun yang sudah dihapus menyisakan
     * oleh_user_id null, dan lognya tetap harus terbaca.
     */
    public function pelakuNama(): string
    {
        return $this->pelaku?->nama ?? $this->pelaku?->name ?? 'akun telah dihapus';
    }

    /**
     * Mencatat satu peristiwa.
     *
     * Status lama diambil dari keadaan pengajuan SEBELUM diubah, jadi pemanggil
     * harus memanggil ini sebelum menyimpan status barunya — atau mengirimkan
     * status lamanya sendiri.
     *
     * $buktiPath dan $buktiNama menunjuk berkas bukti yang berlaku PADA
     * peristiwa ini, bukan bukti pengajuannya sekarang. Dengan begitu bukti
     * yang kemudian diganti tetap bisa dibuka dari barisnya sendiri.
     */
    public static function catat(
        PengajuanCashback $pengajuan,
        string $aksi,
        ?int $olehUserId,
        ?string $statusLama,
        string $statusBaru,
        ?string $catatan = null,
        ?string $buktiPath = null,
        ?string $buktiNama = null,
    ): self {
        return static::create([
            'pengajuan_cashback_id' => $pengajuan->id,
            'aksi' => $aksi,
            'oleh_user_id' => $olehUserId,
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'catatan' => $catatan,
            'bukti_path' => $buktiPath,
            'bukti_nama' => $buktiNama,
        ]);
    }

    /**
     * Apakah peristiwa ini memindahkan uang keluar.
     *
     * Dipakai menghitung total dana yang sudah dibayarkan, dan dipusatkan di
     * sini supaya halaman audit, ringkasan, dan tes membaca aturan yang sama.
     */
    public function uangKeluar(): bool
    {
        return $this->aksi === 'dibayar';
    }
}
