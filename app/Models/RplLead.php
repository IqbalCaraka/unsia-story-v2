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
        'nama', 'email', 'whatsapp', 'sumber', 'prodi_cocok', 'jenis_rpl', 'input_mk', 'status',
    ];

    /**
     * Nomor WhatsApp disimpan terenkripsi, dibaca apa adanya.
     *
     * Penyandiannya dikerjakan cast, bukan controller: dengan begitu tidak ada
     * satu pun jalan masuk yang bisa melewatinya — formulir publik, impor,
     * perbaikan lewat tinker, semuanya lewat sini. Dan tidak ada satu pun
     * tempat pembacanya yang perlu tahu bahwa kolomnya terenkripsi.
     *
     * Akibat yang harus diingat: nomor TIDAK BISA dicari lewat LIKE di SQL lagi.
     * Enkripsinya memakai IV acak, jadi nomor yang sama menghasilkan ciphertext
     * berbeda tiap kali. Penyaringnya dikerjakan di PHP — lihat
     * Admin\RplLeadController.
     */
    protected function casts(): array
    {
        return ['whatsapp' => \App\Casts\TerenkripsiLunak::class];
    }

    /**
     * Asal kunjungan — dari iklan mana orang ini datang.
     *
     * JANGAN TERTUKAR DENGAN KOLOM `sumber` DI ATAS. `sumber` menyebut
     * FORMULIR yang menghasilkan baris ini ("RPL Konversi", "Tes Minat
     * Bakat"); `asal_kunjungan` menyebut IKLAN yang membawanya ke situs.
     * Keduanya ada bersamaan dan keduanya berguna.
     *
     * Diisi di model, bukan di KonversiController, supaya jalur kedua yang
     * membuat RplLead kelak tidak perlu ingat mengisinya — yang lupa tidak
     * akan memunculkan galat apa pun, hanya lubang di laporan iklannya.
     *
     * creating, bukan saving: perubahan status di panel tidak boleh menimpanya
     * dengan asal kunjungan admin yang sedang menekan tombolnya.
     */
    protected static function booted(): void
    {
        static::creating(function (self $lead) {
            $lead->asal_kunjungan ??= \App\Support\AsalKunjungan::label();
        });
    }

    /**
     * Nomornya masih tersimpan polos, belum terenkripsi.
     *
     * Dibaca dari nilai MENTAH kolomnya, bukan dari hasil cast: cast memulangkan
     * nomor asli untuk kedua keadaan, jadi ia tidak bisa membedakan keduanya.
     *
     * Dipakai panel untuk menghitung dan mengenkripsi baris lama — yang sudah
     * terkumpul sejak September, jauh sebelum enkripsi ini ada.
     */
    public function nomorMasihPolos(): bool
    {
        $mentah = $this->getRawOriginal('whatsapp');

        if ($mentah === null || $mentah === '') {
            return false;
        }

        try {
            \Illuminate\Support\Facades\Crypt::decryptString($mentah);

            return false;
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return true;
        }
    }

    /**
     * Nilai bawaan kolom status juga disebut DI SINI, bukan hanya di basis data.
     *
     * Basis data mengisinya saat baris disimpan, tetapi objek yang baru dibuat
     * belum tahu apa-apa soal itu sampai dibaca ulang — sehingga sudahDichat()
     * pada hasil create() akan membaca null dan diam-diam menjawab "belum"
     * karena alasan yang keliru.
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Seluruh pengisian dari ORANG yang sama dengan baris ini.
     *
     * Dipakai saat admin menandai sudah atau belum dichat: yang dihubungi
     * adalah orangnya, bukan satu pengisiannya. Menandai satu baris saja
     * membuat pengisian lain dari orang yang sama tetap tampak belum
     * ditindaklanjuti.
     *
     * Pencocokannya dikerjakan SELURUHNYA di PHP, tanpa penyaring kasar lebih
     * dulu di SQL. Penyaring semacam itu sempat ada - mencocokkan delapan digit
     * terakhir hasil pembakuan dengan LIKE - dan ternyata salah: yang
     * dibandingkan adalah digit hasil pembakuan terhadap TEKS MENTAH di kolom,
     * sehingga nomor yang tersimpan sebagai "0812-3456-7890" tidak pernah cocok
     * dengan "34567890". Baris itu lalu terlewat saat ditandai, termasuk baris
     * yang dipakai memanggil metode ini sendiri.
     *
     * Hanya pembakuan yang bisa menyamakan "081234567890", "+62 812-3456-7890",
     * dan "6281234567890" — dan pembakuan itu tidak bisa dikerjakan SQL. Tabel
     * ini kecil dan metodenya hanya jalan saat satu tombol ditekan, jadi
     * membaca seluruhnya lebih murah daripada penyaring yang meleset.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public function saudaraSatuNomor(): \Illuminate\Support\Collection
    {
        $baku = $this->nomorBaku();

        // Nomor yang tidak bisa dibakukan berdiri sendiri. Menyatukan semua
        // nomor rusak berarti satu klik menandai orang-orang yang tidak ada
        // hubungannya satu sama lain.
        if ($baku === null) {
            return collect([$this]);
        }

        return static::query()->get()
            ->filter(fn (self $lead) => $lead->nomorBaku() === $baku)
            ->values();
    }

    public function sudahDichat(): bool
    {
        return $this->status === 'contacted';
    }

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
