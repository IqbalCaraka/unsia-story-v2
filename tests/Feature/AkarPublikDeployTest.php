<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Akar publik pada entry point cPanel.
 *
 * Di server, .cpanel.yml MENYALIN isi folder public/ ke public_html/, dan kode
 * aplikasinya berada di folder terpisah di luar web root. Artinya folder
 * public/ di dalam aplikasi sama sekali tidak dilayani web server — ia cuma
 * sumber salinan.
 *
 * Tanpa usePublicPath, public_path() memulangkan folder sumber itu, dan setiap
 * unggahan saat aplikasi berjalan mendarat di tempat yang tidak bisa dibuka
 * siapa pun: foto profil, gambar blog, dan kalender akademik.
 *
 * KENAPA INI DIJAGA TES, PADAHAL CUMA SATU BARIS
 *
 * Karena kegagalannya tidak bersuara. Unggahannya BERHASIL — berkasnya
 * tersimpan, jalurnya tercatat rapi di basis data, tidak ada galat apa pun.
 * Yang salah hanya URL-nya, dan itu baru ketahuan kalau ada yang kebetulan
 * membuka gambarnya. Bug ini pernah hidup berbulan-bulan dan sempat tercatat
 * sebagai "thumbnail blog 404" tanpa diketahui sebabnya.
 *
 * Diperiksa dari isi berkasnya, bukan dengan menjalankannya: entry point itu
 * memuat ulang seluruh aplikasi, dan tidak bisa dijalankan dua kali dalam satu
 * proses tes.
 */
class AkarPublikDeployTest extends TestCase
{
    private function isiEntryPoint(): string
    {
        $jalur = base_path('deploy/index.php');

        $this->assertFileExists($jalur, 'Entry point cPanel hilang. .cpanel.yml menyalinnya jadi public_html/index.php.');

        return file_get_contents($jalur);
    }

    public function test_entry_point_mengarahkan_akar_publik_ke_folder_sendiri(): void
    {
        $this->assertStringContainsString(
            'usePublicPath(__DIR__)',
            $this->isiEntryPoint(),
            'Tanpa ini, unggahan di server tersimpan di folder yang tidak dilayani web server'
        );
    }

    /**
     * Jalurnya harus __DIR__, bukan ditulis tangan.
     *
     * Berkas ini memang disalin menjadi public_html/index.php, jadi letaknya
     * sendiri sudah merupakan jawabannya — dan kalau tata letaknya berubah, ia
     * ikut benar dengan sendirinya. Jalur yang ditulis tangan akan menunjuk ke
     * folder yang salah di akun hosting mana pun selain yang sekarang.
     */
    public function test_akar_publik_tidak_ditulis_sebagai_jalur_tetap(): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '/usePublicPath\(\s*[\x27"]/',
            $this->isiEntryPoint(),
            'Akar publik tidak boleh ditulis sebagai jalur tetap'
        );
    }

    /**
     * usePublicPath harus dipanggil SEBELUM permintaan ditangani.
     *
     * Dipanggil sesudahnya, ia tidak berpengaruh apa-apa pada permintaan yang
     * sedang berjalan — dan karena berkasnya tetap tersimpan, tidak ada tanda
     * apa pun bahwa urutannya keliru.
     */
    public function test_akar_publik_disetel_sebelum_permintaan_ditangani(): void
    {
        $isi = $this->isiEntryPoint();

        $this->assertLessThan(
            strpos($isi, 'handleRequest'),
            strpos($isi, 'usePublicPath'),
            'usePublicPath harus mendahului handleRequest'
        );
    }
}
