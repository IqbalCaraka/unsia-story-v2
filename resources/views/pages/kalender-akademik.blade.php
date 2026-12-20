@extends('layouts.app')

@section('title', 'Kalender Akademik UNSIA - Universitas Siber Asia | UNSIA Story')
@section('description', 'Kalender akademik Universitas Siber Asia: jadwal perkuliahan, ujian, dan libur per semester. Bisa dibaca langsung di halaman ini atau diunduh.')
@section('keywords', 'kalender akademik unsia, kalender akademik universitas siber asia, jadwal kuliah unsia, jadwal ujian unsia')

@section('hero')
    @include('partials.page-hero', [
        'title' => 'Kalender Akademik',
        'crumbs' => ['Kalender Akademik' => null],
    ])
@endsection

@section('content')
<section style="padding: 50px 0 70px;">
    <div class="container">

        @if ($terbaru)
            @include('partials.penampil-pdf', [
                'berkas' => asset($terbaru->kalender),
                'judul' => 'Kalender Akademik ' . $terbaru->label,
                'subjudul' => 'Jadwal perkuliahan, ujian, dan libur semester ini',
                'namaUnduhan' => $terbaru->namaUnduhanKalender(),
            ])

            {{-- Periode lain yang kalendernya juga ditayangkan. Cukup sebagai
                 tautan unduh: merender beberapa PDF sekaligus membuat ponsel
                 kelas bawah membeku, dan yang dicari orang hampir selalu
                 kalender periode berjalan. --}}
            @if ($lainnya->isNotEmpty())
                <div style="max-width: 920px; margin: 28px auto 0;">
                    <h2 style="font-size: 18px; font-weight: 800; color: #0d1b2a; margin-bottom: 14px;">
                        Periode lainnya
                    </h2>

                    <div class="list-group">
                        @foreach ($lainnya as $ta)
                            <a href="{{ asset($ta->kalender) }}" download="{{ $ta->namaUnduhanKalender() }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span>Kalender Akademik {{ $ta->label }}</span>
                                <span class="text-muted small">
                                    <i class="fa-solid fa-download me-1"></i> Unduh PDF
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            {{-- Belum ada kalender yang ditayangkan. Dikatakan apa adanya, dengan
                 jalan keluar — bukan halaman kosong yang membuat orang mengira
                 situsnya rusak. --}}
            <div style="max-width: 760px; margin: 0 auto; text-align: center; padding: 50px 20px;">
                <i class="fa-regular fa-calendar" style="font-size: 44px; color: #aab4c4;"></i>
                <h2 style="font-size: 20px; font-weight: 800; color: #0d1b2a; margin: 18px 0 10px;">
                    Kalender akademik belum tersedia
                </h2>
                <p style="color: #6c7a90; font-size: 15px; line-height: 1.9; margin-bottom: 22px;">
                    Kalender untuk periode berjalan belum kami unggah. Begitu terbit, halaman ini
                    diperbarui &mdash; atau tinggalkan kontak Anda supaya kami kabari langsung.
                </p>
                <a href="{{ route('minta-dihubungi') }}"
                   style="display: inline-block; background: #f0c040; color: #0d1b2a; padding: 13px 28px; border-radius: 999px; font-weight: 700; font-size: 15px; text-decoration: none;">
                    Minta Dihubungi
                </a>
            </div>
        @endif

    </div>
</section>
@endsection
