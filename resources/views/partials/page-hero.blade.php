{{-- Hero halaman dalam (breadcrumb).
     $title  : judul halaman
     $crumbs : array [label => url|null] --}}

{{-- Remah roti yang sama, dinyatakan untuk mesin pencari.

     Tanpa ini Google menampilkan URL mentah di bawah judul hasil pencarian;
     dengan ini ia menampilkan jalurnya — "unsia.my.id › Program Studi ›
     Akuntansi" — yang lebih mudah dibaca dan lebih sering diklik.

     Dirakit dari $crumbs yang sama dengan yang tampil di layar, bukan daftar
     terpisah: dua daftar kembar pasti akan berbeda suatu saat, dan Google
     memperlakukan remah roti yang tidak cocok dengan isi halaman sebagai
     penanda yang tidak bisa dipercaya. --}}
@php
    $rantai = [['nama' => 'Beranda', 'url' => route('home')]];

    foreach ($crumbs ?? [] as $label => $url) {
        $rantai[] = ['nama' => $label, 'url' => $url];
    }
@endphp

<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => array_map(fn ($i, $r) => array_filter([
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $r['nama'],
        // Butir terakhir sengaja tanpa 'item'. Ia halaman yang sedang dibuka,
        // dan menautkannya ke dirinya sendiri adalah yang membuat Google
        // mengabaikan seluruh rantainya.
        'item' => $r['url'],
    ]), array_keys($rantai), $rantai),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>

<section class="section-top">
    <div class="container">
        <div class="col-lg-10 offset-lg-1 text-center">
            <div class="section-top-title wow fadeInRight" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
                <h1>{{ $title }}</h1>
                <ul>
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    @foreach ($crumbs ?? [] as $label => $url)
                        <li> / @if ($url)<a href="{{ $url }}">{{ $label }}</a>@else{{ $label }}@endif</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
