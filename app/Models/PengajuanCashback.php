<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanCashback extends Model
{
    protected $table = 'pengajuan_cashback';

    /** Status yang menghalangi pengajuan baru untuk periode yang sama. */
    public const STATUS_AKTIF = ['menunggu', 'diverifikasi', 'dibayar'];

    protected $fillable = [
        'user_id', 'tahun_ajar_id', 'metode', 'penyedia', 'nomor', 'atas_nama',
        'catatan', 'jumlah', 'status', 'catatan_admin', 'bukti_path', 'bukti_nama',
        'diverifikasi_oleh', 'diverifikasi_pada', 'dibayar_oleh', 'dibayar_pada',
        'wa_dibuka_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'diverifikasi_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'wa_dibuka_pada' => 'datetime',
        ];
    }

    /**
     * Jalur pencairan. 'bank' jalur biasa; 'ewallet' untuk mahasiswa yang
     * tidak punya rekening atas nama sendiri dan pencairannya diurus manual
     * lewat WhatsApp.
     *
     * Dicatat supaya admin tahu pengajuan mana yang perlu ditangani manual —
     * tanpa penanda ini, pengajuan e-wallet tidak bisa dibedakan dari
     * pengajuan bank yang nomornya belum terisi.
     */
    public const METODE_BANK = 'bank';
    public const METODE_EWALLET = 'ewallet';

    /** @return array<int, string> */
    public static function daftarMetode(): array
    {
        return [self::METODE_BANK, self::METODE_EWALLET];
    }

    /** E-wallet yang dilayani untuk pencairan manual. */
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

    /**
     * Tautan WhatsApp berisi pesan siap kirim untuk pengajuan e-wallet.
     *
     * Dirakit di server, bukan di peramban: isinya memuat nama, NIM, dan prodi
     * mahasiswa, dan merakitnya di sisi peramban berarti nilai-nilai itu harus
     * disisipkan ke dalam skrip — satu tempat lagi yang bisa salah kutip.
     *
     * Dipakai dua kali: pada pesan sesudah pengajuan terkirim, dan pada baris
     * riwayatnya. Keduanya memanggil metode yang sama supaya pesan yang
     * diterima admin tidak pernah berbeda antara kedua tempat itu.
     */
    public function tautanWa(): string
    {
        return static::tautanWaUntuk($this->user, $this->penyedia);
    }

    /**
     * Varian yang tidak butuh pengajuan tersimpan.
     *
     * Dipakai tombol di modal, yang harus sudah tahu tautannya sebelum
     * pengajuannya dibuat: WhatsApp hanya boleh dibuka pada saat tombol
     * ditekan — peramban memblokir jendela baru yang dibuka belakangan,
     * setelah halaman berpindah.
     */
    public static function tautanWaUntuk(User $user, string $penyedia): string
    {
        $pesan = sprintf(
            'Hai Admin UNSIA Story, saya %s, NIM %s, prodi %s, tidak memiliki akun bank '
            . 'dengan atas nama pribadi saya, mohon kirimkan cashback pada e-wallet %s saya. '
            . 'Terima kasih.',
            $user->nama_lengkap,
            $user->nim ?: '-',
            $user->prodi->nama_prodi ?? '-',
            $penyedia,
        );

        return 'https://wa.me/'.config('kontak.cashback.wa').'?text='.rawurlencode($pesan);
    }

    /**
     * Apakah mahasiswa sudah membuka chat WhatsApp-nya.
     *
     * "Dibuka", bukan "terkirim": wa.me hanya membuka WhatsApp dengan pesan
     * sudah terketik, dan tombol kirimnya tetap ditekan manusia di aplikasi
     * yang tidak bisa kita pantau.
     */
    public function waSudahDibuka(): bool
    {
        return $this->wa_dibuka_pada !== null;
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

    /** Jenis berkas bukti yang bisa ditampilkan langsung di halaman. */
    private const GAMBAR = ['jpg', 'jpeg', 'png', 'webp'];

    public function buktiEkstensi(): ?string
    {
        if (! $this->bukti_nama) {
            return null;
        }

        return mb_strtolower(pathinfo($this->bukti_nama, PATHINFO_EXTENSION));
    }

    public function buktiGambar(): bool
    {
        return in_array($this->buktiEkstensi(), self::GAMBAR, true);
    }

    public function buktiPdf(): bool
    {
        return $this->buktiEkstensi() === 'pdf';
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
     * "BCA 1234567890 a.n. Budi Santoso", atau untuk e-wallet
     * "GoPay (nomor lewat WhatsApp) a.n. Budi Santoso".
     *
     * Nama tetap ditampilkan meski tidak lagi diketik mahasiswa: admin perlu
     * membacanya untuk mencocokkan dengan nama pemilik rekening sebenarnya.
     *
     * Pengajuan e-wallet memang tidak punya nomor — nomornya ditanyakan admin
     * lewat WhatsApp. Keterangannya ditulis tegas, bukan dibiarkan kosong,
     * supaya tidak terbaca seperti data yang hilang.
     */
    public function getTujuanAttribute(): string
    {
        $nomor = $this->nomor ?: ($this->isEwallet() ? '(nomor lewat WhatsApp)' : '—');

        return "{$this->penyedia} {$nomor} a.n. {$this->atas_nama}";
    }

    public function getJumlahRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->jumlah, 0, ',', '.');
    }
}
