<?php

namespace App\Models\Concerns;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Mengenali kolom yang isinya masih tersimpan polos, belum terenkripsi.
 *
 * Dipakai model yang kolomnya memakai App\Casts\TerenkripsiLunak. Cast itu
 * memulangkan nilai asli untuk kedua keadaan — terenkripsi maupun polos — jadi
 * ia sendiri tidak bisa membedakan keduanya.
 *
 * Dibutuhkan karena baris yang sudah ada tidak bisa dienkripsi lewat SQL:
 * kuncinya ada di APP_KEY milik Laravel, bukan di MySQL. Dan hosting yang
 * dipakai tidak punya akses Terminal, sehingga pengubahannya dijalankan dari
 * panel — yang perlu tahu lebih dulu mana saja yang belum.
 */
trait MendeteksiTeksPolos
{
    /**
     * Nilai MENTAH kolom ini belum terenkripsi.
     *
     * Dibaca dari getRawOriginal, bukan dari hasil cast. Nilai kosong dan null
     * dianggap BUKAN polos: tidak ada yang perlu dienkripsi di sana, dan
     * menghitungnya sebagai pekerjaan tersisa membuat peringatan di panel tidak
     * pernah bisa hilang.
     */
    public function kolomMasihPolos(string $kolom): bool
    {
        $mentah = $this->getRawOriginal($kolom);

        if ($mentah === null || $mentah === '') {
            return false;
        }

        try {
            Crypt::decryptString($mentah);

            return false;
        } catch (DecryptException) {
            return true;
        }
    }

    /**
     * Salah satu kolom terenkripsi model ini masih polos.
     *
     * Daftar kolomnya diambil dari cast, bukan ditulis ulang: menambah kolom
     * terenkripsi baru cukup di satu tempat, dan tidak ada kolom yang terlewat
     * karena lupa didaftarkan di sini juga.
     */
    public function adaTeksPolos(): bool
    {
        foreach ($this->kolomTerenkripsi() as $kolom) {
            if ($this->kolomMasihPolos($kolom)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menyimpan ulang kolom yang masih polos supaya ikut terenkripsi.
     *
     * Dibaca lewat cast (memulangkan nilai polos apa adanya) lalu ditulis lewat
     * cast (menyandikannya). Memakai save(), BUKAN update massal: penyandiannya
     * dikerjakan cast model, dan update massal melewati cast sama sekali —
     * nilainya akan tersimpan tetap polos sambil tampak seolah sudah dikerjakan.
     *
     * @return bool Ada yang benar-benar diubah atau tidak.
     */
    public function enkripsiTeksPolos(): bool
    {
        $berubah = false;

        foreach ($this->kolomTerenkripsi() as $kolom) {
            if (! $this->kolomMasihPolos($kolom)) {
                continue;
            }

            $this->{$kolom} = $this->{$kolom};
            $berubah = true;
        }

        if ($berubah) {
            $this->save();
        }

        return $berubah;
    }

    /**
     * Kolom model ini yang memakai cast TerenkripsiLunak.
     *
     * @return list<string>
     */
    public function kolomTerenkripsi(): array
    {
        return array_keys(array_filter(
            $this->getCasts(),
            fn ($cast) => $cast === \App\Casts\TerenkripsiLunak::class
        ));
    }
}
