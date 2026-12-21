<?php

namespace App\Models;

use App\Casts\TerenkripsiLunak;
use App\Models\Concerns\MendeteksiTeksPolos;
use App\Models\Concerns\PunyaBerkasBukti;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanCashback extends Model
{
    use MendeteksiTeksPolos, PunyaBerkasBukti;

    protected $table = 'pengajuan_cashback';

    /** Status yang menghalangi pengajuan baru untuk periode yang sama. */
    public const STATUS_AKTIF = ['menunggu', 'diverifikasi', 'dibayar'];

    protected $fillable = [
        'user_id', 'tahun_ajar_id', 'metode', 'penyedia', 'nomor', 'atas_nama',
        'catatan', 'jumlah', 'status', 'catatan_admin', 'bukti_path', 'bukti_nama',
        'diverifikasi_oleh', 'diverifikasi_pada', 'dibayar_oleh', 'dibayar_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diverifikasi_pada' => 'datetime',
            'dibayar_pada' => 'datetime',

            // Nomor rekening dan nama pemiliknya disimpan terenkripsi.
            // Keduanya bersebelahan di satu baris: nomor tanpa nama masih
            // bisa disalahgunakan, dan nama tanpa nomor memberi tahu siapa
            // saja yang pernah menerima pembayaran. Mengenkripsi salah
            // satunya saja tidak menutup apa pun.
            'nomor' => TerenkripsiLunak::class,
            'atas_nama' => TerenkripsiLunak::class,
        ];
    }

    /**
     * Jalur pencairan, dipilih mahasiswa. Keduanya setara dan sama-sama
     * dicairkan langsung oleh admin; yang berbeda hanya nomor tujuannya —
     * nomor rekening untuk bank, nomor telepon untuk e-wallet.
     */
    public const METODE_BANK = 'bank';
    public const METODE_EWALLET = 'ewallet';

    /** @return array<int, string> */
    public static function daftarMetode(): array
    {
        return [self::METODE_BANK, self::METODE_EWALLET];
    }

    /**
     * E-wallet yang dilayani. Nomor tujuannya nomor telepon yang terdaftar di
     * e-wallet itu, bukan nomor rekening.
     */
    public static function daftarEwallet(): array
    {
        return config('pencairan.ewallet', []);
    }

    public function isEwallet(): bool
    {
        return $this->metode === self::METODE_EWALLET;
    }

    public function metodeLabel(): string
    {
        return $this->isEwallet() ? 'E-Wallet' : 'Transfer Bank';
    }

    /** Label isian nomor, yang berbeda arti pada tiap jalur. */
    public function nomorLabel(): string
    {
        return $this->isEwallet() ? 'Nomor Telepon' : 'Nomor Rekening';
    }

    /**
     * Tautan WhatsApp untuk melaporkan cashback yang sudah ditandai dibayar
     * tetapi uangnya tidak kunjung masuk.
     *
     * Pesannya dirakit di server, bukan di peramban: isinya memuat nama, NIM,
     * prodi, dan rincian tujuan transfer, dan merakitnya di sisi peramban
     * berarti nilai-nilai itu harus disisipkan ke dalam skrip — satu tempat
     * lagi yang bisa salah kutip.
     *
     * Rincian tujuan ikut disertakan supaya admin bisa langsung mencocokkannya
     * dengan bukti transfer, tanpa perlu bertanya balik rekening mana yang
     * dimaksud.
     */
    public function tautanLaporanWa(): string
    {
        $user = $this->user;

        $pesan = sprintf(
            'Hai Admin UNSIA Story, saya %s, NIM %s, prodi %s. Cashback %s periode %s '
            . 'sudah ditandai dibayar pada %s, tetapi dananya belum masuk ke %s %s %s a.n. %s. '
            . 'Mohon dibantu pengecekannya. Terima kasih.',
            $user->nama_lengkap,
            $user->nim ?: '-',
            $user->prodi->nama_prodi ?? '-',
            $this->jumlah_rupiah,
            $this->tahunAjar?->label ?? '-',
            \App\Support\Waktu::jam($this->dibayar_pada),
            $this->metodeLabel(),
            $this->penyedia,
            $this->nomor,
            $this->atas_nama,
        );

        return 'https://wa.me/'.config('kontak.cashback.wa').'?text='.rawurlencode($pesan);
    }

    /**
     * Bank yang bisa dipilih, urut sesuai config.
     *
     * Dipakai dropdown dan validasi dari satu sumber yang sama, bukan ditulis
     * ulang di masing-masing: dua daftar kembar pasti akan berbeda suatu saat,
     * dan akibatnya mahasiswa memilih bank yang justru ditolak servernya
     * sendiri.
     *
     * @return array<int, string>
     */
    public static function daftarBank(): array
    {
        return config('pencairan.bank', []);
    }

    /**
     * Penanda "bank saya tidak ada di daftar". Begitu dipilih, nama bank
     * diketik sendiri — sehingga daftar di atas tidak perlu lengkap sempurna
     * agar semua orang tetap bisa mengajukan.
     */
    public static function bankLainnya(): string
    {
        return config('pencairan.bank_lainnya', 'Bank lainnya');
    }

    /**
     * Status yang berarti klaim sudah disetujui admin. Sekali mencapai salah
     * satunya, mahasiswa tidak boleh mengajukan lagi.
     */
    public const STATUS_DISETUJUI = ['diverifikasi', 'dibayar'];

    /**
     * Apakah mahasiswa ini masih punya klaim berjalan untuk periode tersebut.
     * Klaim yang ditolak tidak menghalangi pengajuan ulang.
     */
    public static function adaKlaimAktif(int $userId, int $tahunAjarId): bool
    {
        return static::where('user_id', $userId)
            ->where('tahun_ajar_id', $tahunAjarId)
            ->whereIn('status', self::STATUS_AKTIF)
            ->exists();
    }

    /**
     * Cashback adalah manfaat sekali seumur, bukan per periode: ia melekat
     * pada pemakaian kode referal saat mendaftar, dan itu terjadi satu kali.
     *
     * Karena itu klaim yang sudah disetujui mengunci fitur ini untuk
     * seterusnya, termasuk untuk periode lain.
     */
    public static function sudahPernahDisetujui(int $userId): bool
    {
        return static::where('user_id', $userId)
            ->whereIn('status', self::STATUS_DISETUJUI)
            ->exists();
    }

    /**
     * Klaim yang sedang diproses juga menahan pengajuan baru, supaya tidak ada
     * dua klaim berjalan sekaligus di periode yang berbeda.
     */
    public static function adaKlaimBerjalan(int $userId): bool
    {
        return static::where('user_id', $userId)
            ->whereIn('status', self::STATUS_AKTIF)
            ->exists();
    }

    /** Klaim yang mengunci fitur, kalau ada — untuk ditampilkan ke mahasiswa. */
    public static function klaimPengunci(int $userId): ?self
    {
        return static::where('user_id', $userId)
            ->whereIn('status', self::STATUS_AKTIF)
            ->latest('id')
            ->first();
    }

    /**
     * Nama pemilik rekening tidak lagi ditanyakan maupun dicocokkan.
     *
     * Sebelumnya mahasiswa mengetiknya sendiri dan isiannya dibandingkan
     * dengan nama di data akademik. Pemeriksaan itu menolak banyak pengajuan
     * yang sebenarnya benar — nama di data akademik sering berbeda sedikit
     * dari yang diingat orangnya — sementara penulisan yang cocok pun tidak
     * membuktikan rekeningnya benar milik dia. Sekarang namanya langsung
     * diambil dari data mahasiswa, dan kecocokan rekeningnya diperiksa admin
     * saat akan mentransfer, satu-satunya saat hal itu memang bisa diketahui.
     */

    public function log(): HasMany
    {
        return $this->hasMany(LogCashback::class, 'pengajuan_cashback_id')->oldest('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tahunAjar(): BelongsTo
    {
        return $this->belongsTo(TahunAjar::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function pembayar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh');
    }

    public function scopeMenunggu($query)
    {
        return $query->where('status', 'menunggu');
    }

    public function isMenunggu(): bool
    {
        return $this->status === 'menunggu';
    }

    public function isDiverifikasi(): bool
    {
        return $this->status === 'diverifikasi';
    }

    public function isDibayar(): bool
    {
        return $this->status === 'dibayar';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'Terverifikasi, menunggu transfer',
            'dibayar' => 'Sudah dibayar',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            default => 'Menunggu verifikasi',
        };
    }

    public function statusWarna(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'info',
            'dibayar' => 'success',
            'ditolak' => 'danger',
            'dibatalkan' => 'secondary',
            default => 'warning',
        };
    }

    /**
     * "BCA 1234567890 a.n. Budi Santoso", atau "DANA 081234567890 a.n. ...".
     *
     * Nama tetap ditampilkan meski tidak diketik mahasiswa: admin perlu
     * membacanya untuk mencocokkan dengan nama pemilik rekening sebenarnya.
     */
    public function getTujuanAttribute(): string
    {
        return "{$this->penyedia} {$this->nomor} a.n. {$this->atas_nama}";
    }

    public function getJumlahRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->jumlah, 0, ',', '.');
    }
}
