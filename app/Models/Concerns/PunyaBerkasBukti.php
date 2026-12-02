<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Sifat berkas bukti transfer, dipakai pengajuan maupun barisan lognya.
 *
 * Keduanya menyimpan kolom bukti_path dan bukti_nama dengan arti yang sama,
 * dan keduanya perlu tahu hal yang sama: apakah berkasnya ada, dan apakah ia
 * gambar atau PDF. Ditulis dua kali, dua salinan itu pasti akan berbeda suatu
 * saat — satu halaman menampilkan pratinjau sementara halaman lain menolak
 * berkas yang sama.
 */
trait PunyaBerkasBukti
{
    /** Jenis berkas yang bisa ditampilkan langsung di halaman. */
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
     * Apakah berkasnya benar-benar masih ada di disk.
     *
     * Kolom terisi belum berarti berkasnya ada: berkas bisa hilang karena
     * dibersihkan dari luar aplikasi. Tautan ke berkas yang tidak ada hanya
     * menghasilkan 404 yang membingungkan, jadi tombolnya tidak ditampilkan
     * sejak awal.
     */
    public function buktiAda(): bool
    {
        return (bool) $this->bukti_path
            && Storage::disk('local')->exists($this->bukti_path);
    }
}
