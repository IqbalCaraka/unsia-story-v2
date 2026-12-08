{{-- Structured data untuk halaman program studi.

     Halaman prodi adalah halaman yang paling diperebutkan — orang mengetik
     "kuliah online akuntansi", "s1 informatika jarak jauh" — tetapi sebelumnya
     tidak punya penanda apa pun untuk mesin pencari. Beranda dan FAQ punya,
     halaman prodi tidak.

     Penyelenggaranya adalah UNIVERSITASNYA, bukan UNSIA Story. Kami mitra
     pemasaran; menulis diri sendiri sebagai penyelenggara program akademik
     adalah klaim yang tidak berhak kami buat, dan penanda yang keliru lebih
     merugikan daripada tidak ada penanda sama sekali.

     Nominalnya dibaca dari config/referral.php — sumber yang sama dengan yang
     tampil di halaman. Angka di hasil pencarian yang berbeda dari angka di
     halaman adalah hal yang membuat orang merasa ditipu sebelum sempat masuk.

     $nama      : nama program, mis. "S1 Akuntansi"
     $deskripsi : satu kalimat tentang programnya
     $gelar     : gelar yang diberikan, mis. "Sarjana Akuntansi (S.Ak)"
--}}
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => $nama,
    'description' => $deskripsi,
    'url' => url()->current(),
    'inLanguage' => 'id-ID',
    'provider' => [
        '@type' => 'CollegeOrUniversity',
        'name' => 'Universitas Siber Asia',
        'url' => 'https://unsia.ac.id',
    ],
    'educationalCredentialAwarded' => $gelar ?? null,
    'hasCourseInstance' => [
        '@type' => 'CourseInstance',
        // Seluruh perkuliahan berlangsung daring; tidak ada pertemuan tatap muka.
        'courseMode' => 'Online',
        'inLanguage' => 'id-ID',
    ],
    'offers' => [
        '@type' => 'Offer',
        'category' => 'Paid',
        'price' => \App\Support\Referral::ukt(),
        'priceCurrency' => 'IDR',
        'url' => \App\Support\Pendaftaran::portal(),
        'availability' => \App\Support\Pendaftaran::sedangDibuka()
            ? 'https://schema.org/InStock'
            : 'https://schema.org/PreOrder',
    ],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
