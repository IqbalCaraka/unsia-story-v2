<?php

namespace App\Models;

use App\Support\Telepon;
use Illuminate\Database\Eloquent\Model;

/**
 * Prospek dari halaman Konversi Mata Kuliah.
 *
 * Orang mengisi nama, email, dan WhatsApp untuk mendapatkan hasil analisis mata
 * kuliah yang bisa dikonversi. Barisnya dibuat KonversiController, dan dibaca
 * panel admin di App\Http\Controllers\Admin\RplLeadController.
 */
class RplLead extends Model
{
    protected $fillable = [
        'nama', 'email', 'whatsapp', 'sumber', 'prodi_cocok', 'jenis_rpl', 'input_mk',
    ];

    /**
     * Mata kuliah yang diisi pengunjung, sudah terurai.
     *
     * Kolom input_mk menyimpan JSON yang ditulis KonversiController. Sengaja
     * TIDAK memakai cast 'array': penulisannya di sana memakai json_encode
     * sendiri, dan cast akan membuatnya terkode dua kali.
     *
     * Hasilnya selalu berbentuk sama apa pun isi kolomnya. Baris paling lama
     * bisa saja kosong, dan isian yang rusak tidak boleh menjatuhkan seluruh
     * halaman panel hanya karena satu prospek.
     *
     * @return array{dipilih: list<string>, ketikan: list<array<string, mixed>>}
     */
    public function mataKuliah(): array
    {
        $data = json_decode((string) $this->input_mk, true);

        if (! is_array($data)) {
            return ['dipilih' => [], 'ketikan' => []];
        }

        $dipilih = array_values(array_filter(
            (array) ($data['selected'] ?? []),
            fn ($mk) => is_string($mk) && trim($mk) !== ''
        ));

        $ketikan = array_values(array_filter(
            (array) ($data['freetext'] ?? []),
            fn ($mk) => is_array($mk) && isset($mk['input'])
        ));

        return ['dipilih' => $dipilih, 'ketikan' => $ketikan];
    }

    /** Banyaknya mata kuliah yang diisi, dipilih maupun diketik sendiri. */
    public function jumlahMataKuliah(): int
    {
        $mk = $this->mataKuliah();

        return count($mk['dipilih']) + count($mk['ketikan']);
    }

    /**
     * Mata kuliah yang diketik sendiri dan TIDAK ditemukan padanannya.
     *
     * Yang paling berguna dibaca dari halaman panel: tiap baris di sini adalah
     * mata kuliah yang dicari calon mahasiswa tetapi belum ada di basis data
     * konversi — entah karena memang belum didata, entah karena namanya ditulis
     * dengan cara yang belum dikenali pencocoknya.
     *
     * @return list<string>
     */
    public function mataKuliahTidakCocok(): array
    {
        return array_values(array_map(
            fn ($mk) => (string) $mk['input'],
            array_filter(
                $this->mataKuliah()['ketikan'],
                fn ($mk) => ($mk['status'] ?? null) === 'tidak_cocok'
            )
        ));
    }

    /** Tautan WhatsApp ke prospek ini, atau null kalau nomornya tidak terpakai. */
    public function tautanWa(): ?string
    {
        return Telepon::tautanWa($this->whatsapp);
    }

    /**
     * Bentuk baku nomornya, dipakai mengelompokkan pengisian dari orang sama.
     *
     * Satu orang bisa mengisi formulir berkali-kali — mencoba kombinasi mata
     * kuliah yang berbeda, atau sekadar mengulang karena penasaran. Tanpa
     * pengelompokan, daftarnya terbaca seolah ada belasan prospek padahal
     * orangnya satu, dan admin menghubungi nomor yang sama berulang kali.
     *
     * Null kalau nomornya tidak masuk akal. Pemanggilnya WAJIB memperlakukan
     * null sebagai baris yang berdiri sendiri, bukan satu kelompok bersama —
     * menyatukan semua nomor rusak berarti menggabungkan orang-orang yang tidak
     * ada hubungannya satu sama lain.
     */
    public function nomorBaku(): ?string
    {
        return Telepon::internasional($this->whatsapp);
    }

    /** Nama depan saja. "Halo Budi" lebih wajar dibuka daripada nama lengkap. */
    public function namaPanggilan(): string
    {
        $nama = trim((string) $this->nama);

        if ($nama === '') {
            return 'Kak';
        }

        return preg_split('/\s+/', $nama)[0];
    }

    /**
     * Pesan pembuka untuk menindaklanjuti prospek ini lewat WhatsApp.
     *
     * Kalimatnya diambil dari config/kontak.php, bukan ditulis di sini: ini teks
     * pemasaran, dan yang paling sering mengubahnya bukan pemrogram.
     */
    public function pesanFollowUp(): string
    {
        $prodi = trim((string) $this->prodi_cocok);

        $pola = config(
            'kontak.follow_up_konversi.'.($prodi === '' ? 'tanpa_prodi' : 'ada_prodi'),
            ''
        );

        return strtr($pola, [
            ':nama' => $this->namaPanggilan(),
            ':cs' => (string) config('kontak.cs.nama'),
            ':prodi' => $prodi,
        ]);
    }

    /** Tautan WhatsApp lengkap dengan pesan pembukanya. */
    public function tautanFollowUp(): ?string
    {
        return Telepon::tautanWa($this->whatsapp, $this->pesanFollowUp());
    }
}
