{{-- Penampil PDF bersama: brosur dan kalender akademik memakai yang sama.

     Dipakai dengan @include('partials.penampil-pdf', [...]) dan empat nilai:

       'berkas'       URL berkas PDF-nya
       'judul'        nama yang tampil di bilah atas
       'subjudul'     keterangan singkat, boleh dikosongkan
       'namaUnduhan'  nama berkas saat diunduh pengunjung

     DIGAMBAR PDF.JS, BUKAN <IFRAME>. Peramban ponsel tidak bisa diandalkan
     menampilkan PDF di dalam halaman: Samsung Internet tidak menampilkannya
     sama sekali, dan pada sebagian peramban Android lain embed-nya berubah
     menjadi unduhan atau membuka aplikasi lain. Padahal justru di ponsel
     berkas-berkas ini paling sering dibuka.

     Gaya dan skripnya ikut di sini, bukan di masing-masing halaman. Dua
     salinan CSS dan JS sepanjang ini pasti menyimpang suatu saat, dan yang
     menyimpang diam-diam adalah yang paling sulit ketahuan. --}}

@once
<style>
.pdfv { max-width: 920px; margin: 0 auto; }

.pdfv-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

.pdfv-judul { font-weight: 800; color: #0d1b2a; font-size: 17px; margin: 0; }
.pdfv-sub { color: #6c7a90; font-size: 13px; margin: 2px 0 0; }
.pdfv-aksi { display: flex; align-items: center; gap: 8px; }

.pdfv-tombol {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    border: 1px solid #dfe5ef;
    background: #fff;
    color: #0d1b2a;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color .2s ease;
}

.pdfv-tombol:hover { background: #f1f4fa; color: #0d1b2a; }
.pdfv-tombol-utama { background: #f0c040; border-color: #f0c040; }
.pdfv-tombol-utama:hover { background: #d9a92e; color: #0d1b2a; }

/* Tombol silang hanya muncul saat penuh layar. */
.pdfv-tutup { display: none; }

/* ISINYA PUNYA GULUNGAN SENDIRI.
   Tanpa tinggi tetap, menggulung berkasnya berarti menggulung seluruh halaman —
   navbar dan footer ikut lewat, dan berkasnya tidak pernah diam di tempat. */
.pdfv-isi {
    background: #eef2fa;
    border-radius: 14px;
    padding: 12px;
    height: 78vh;
    min-height: 420px;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}

.pdfv-halaman {
    display: block;
    width: 100%;
    height: auto;
    margin: 0 auto 12px;
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 2px 14px rgba(13, 27, 42, .13);
}

.pdfv-halaman:last-child { margin-bottom: 0; }

.pdfv-kabar { text-align: center; padding: 70px 20px; color: #6c7a90; font-size: 14px; }
.pdfv-kabar i { display: block; font-size: 30px; margin-bottom: 12px; color: #aab4c4; }
.pdfv-kabar a { color: #2c7aff; font-weight: 600; }
.pdfv-maju { text-align: center; color: #8a95a5; font-size: 13px; padding: 10px 0; }

.pdfv-pesan {
    position: fixed;
    left: 50%;
    bottom: 26px;
    transform: translateX(-50%);
    background: #0d1b2a;
    color: #fff;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: 13px;
    z-index: 3000;
    box-shadow: 0 6px 20px rgba(13, 27, 42, .3);
}

/* MODE PENUH LAYAR — tombol perbesar di layar lebar, otomatis di ponsel.
   Navbar, hero, dan footer tetap ada di DOM, hanya tertutup. */
.pdfv.pdfv-penuh {
    position: fixed;
    inset: 0;
    z-index: 2000;
    max-width: none;
    margin: 0;
    display: flex;
    flex-direction: column;
    background: #0d1b2a;
}

.pdfv.pdfv-penuh .pdfv-bar {
    margin: 0;
    padding: 10px 14px;
    background: #0d1b2a;
    border-bottom: 1px solid rgba(255, 255, 255, .1);
    flex-wrap: nowrap;
}

.pdfv.pdfv-penuh .pdfv-judul { color: #fff; font-size: 14px; }
.pdfv.pdfv-penuh .pdfv-sub { display: none; }

.pdfv.pdfv-penuh .pdfv-tombol {
    background: rgba(255, 255, 255, .12);
    border-color: transparent;
    color: #fff;
}

.pdfv.pdfv-penuh .pdfv-tombol:hover { background: rgba(255, 255, 255, .22); color: #fff; }
.pdfv.pdfv-penuh .pdfv-tombol-utama { background: #f0c040; color: #0d1b2a; }
.pdfv.pdfv-penuh .pdfv-tombol-utama:hover { background: #d9a92e; color: #0d1b2a; }
.pdfv.pdfv-penuh .pdfv-tutup { display: inline-flex; }

.pdfv.pdfv-penuh .pdfv-isi {
    flex: 1;
    height: auto;
    min-height: 0;
    background: #0d1b2a;
    border-radius: 0;
    padding: 8px;
}

.pdfv.pdfv-penuh .pdfv-kabar { color: #b8c4d4; }

/* Tombol melayang disembunyikan saat penuh layar: keduanya mengambang tepat
   di atas berkas yang sedang dibaca. */
body.pdfv-aktif > a[href*="wa.me"],
body.pdfv-aktif > a[href*="brosur-unsia"] { display: none !important; }

@media (max-width: 768px) {
    /* Di ponsel tidak ada pilihan: berkas A4 tidak terbaca kalau harus berbagi
       ruang dengan navbar dan footer. Tombol perbesar pun tidak perlu. */
    .pdfv-tombol-perbesar { display: none !important; }
    .pdfv-tombol { padding: 8px 12px; font-size: 13px; }
    .pdfv-tombol span { display: none; }
}
</style>
@endonce

<div class="pdfv" data-pdfv
     data-berkas="{{ $berkas }}"
     data-nama-unduhan="{{ $namaUnduhan }}">

    <div class="pdfv-bar">
        <div>
            <p class="pdfv-judul">{{ $judul }}</p>
            @if (! empty($subjudul))
                <p class="pdfv-sub">{{ $subjudul }}</p>
            @endif
        </div>

        <div class="pdfv-aksi">
            {{-- Bagikan. Di ponsel memakai menu berbagi bawaan sistem; di layar
                 lebar menyalin tautan halaman ini ke papan klip. --}}
            <button type="button" class="pdfv-tombol" data-pdfv-bagikan
                    data-tautan="{{ url()->current() }}" data-judul="{{ $judul }}"
                    title="Bagikan halaman ini">
                <i class="fa-solid fa-share-nodes"></i>
                <span>Bagikan</span>
            </button>

            <button type="button" class="pdfv-tombol pdfv-tombol-perbesar" data-pdfv-perbesar
                    title="Baca penuh layar">
                <i class="fa-solid fa-expand"></i>
                <span>Penuh layar</span>
            </button>

            <a href="{{ $berkas }}" download="{{ $namaUnduhan }}"
               class="pdfv-tombol pdfv-tombol-utama" title="Unduh berkas">
                <i class="fa-solid fa-download"></i>
                <span>Download</span>
            </a>

            {{-- Keluar dari mode penuh layar. Di ponsel ia kembali ke beranda,
                 sebab di sana penampilnya memang selalu penuh. --}}
            <a href="{{ route('home') }}" class="pdfv-tombol pdfv-tutup" data-pdfv-tutup
               aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </div>
    </div>

    <div class="pdfv-isi" data-pdfv-isi>
        <div class="pdfv-kabar" data-pdfv-memuat>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat&hellip;
        </div>

        <noscript>
            <div class="pdfv-kabar">
                Penampil berkas membutuhkan JavaScript.
                <a href="{{ $berkas }}" download="{{ $namaUnduhan }}">Unduh berkasnya di sini</a>.
            </div>
        </noscript>
    </div>
</div>

@once
{{-- Skripnya di sini, bukan didorong ke bagian scripts di layout. Keduanya
     sinkron dan berurutan, jadi pustakanya sudah termuat saat skrip di
     bawahnya dijalankan — dan layout tidak perlu tahu apa-apa soal partial ini. --}}
<script src="{{ config('brosur.pdfjs.skrip') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var layar = document.querySelector('[data-pdfv]');

    if (! layar) {
        return;
    }

    var isi = layar.querySelector('[data-pdfv-isi]');
    var namaUnduhan = layar.dataset.namaUnduhan;
    var ponsel = window.matchMedia('(max-width: 768px)');

    // ---------- Penuh layar ----------

    function setPenuh(penuh) {
        layar.classList.toggle('pdfv-penuh', penuh);
        document.body.classList.toggle('pdfv-aktif', penuh);
        // Mengunci gulungan halaman di belakangnya, supaya menggulung di tepi
        // berkas tidak diam-diam menggeser halaman di baliknya.
        document.body.style.overflow = penuh ? 'hidden' : '';

        var ikon = layar.querySelector('[data-pdfv-perbesar] i');

        if (ikon) {
            ikon.className = penuh ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
        }
    }

    setPenuh(ponsel.matches);
    ponsel.addEventListener('change', function (e) { setPenuh(e.matches); });

    var perbesar = layar.querySelector('[data-pdfv-perbesar]');

    if (perbesar) {
        perbesar.addEventListener('click', function () {
            setPenuh(! layar.classList.contains('pdfv-penuh'));
        });
    }

    var tutup = layar.querySelector('[data-pdfv-tutup]');

    if (tutup) {
        tutup.addEventListener('click', function (e) {
            // Di layar lebar tombol ini keluar dari mode penuh layar, bukan
            // meninggalkan halaman. Di ponsel dibiarkan menuju beranda, sebab
            // di sana tidak ada mode lain untuk dituju.
            if (! ponsel.matches && layar.classList.contains('pdfv-penuh')) {
                e.preventDefault();
                setPenuh(false);
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && ! ponsel.matches && layar.classList.contains('pdfv-penuh')) {
            setPenuh(false);
        }
    });

    // ---------- Bagikan ----------

    var bagikan = layar.querySelector('[data-pdfv-bagikan]');

    function pesan(teks) {
        var el = document.createElement('div');
        el.className = 'pdfv-pesan';
        el.textContent = teks;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 2200);
    }

    if (bagikan) {
        bagikan.addEventListener('click', function () {
            var tautan = bagikan.dataset.tautan;

            // navigator.share hanya ada di ponsel dan menuntut konteks aman.
            if (navigator.share) {
                navigator.share({ title: bagikan.dataset.judul, url: tautan }).catch(function () {});

                return;
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(tautan)
                    .then(function () { pesan('Tautan disalin'); })
                    .catch(function () { pesan(tautan); });

                return;
            }

            // Peramban lama atau situs tanpa HTTPS: tautannya ditampilkan saja
            // supaya masih bisa disalin manual.
            pesan(tautan);
        });
    }

    // ---------- Gambar halaman ----------

    if (! isi || ! layar.dataset.berkas) {
        return;
    }

    var memuat = isi.querySelector('[data-pdfv-memuat]');

    function kabar(teks) {
        isi.innerHTML = '<div class="pdfv-kabar">' +
            '<i class="fa-regular fa-file-pdf"></i>' + teks +
            ' <a href="' + layar.dataset.berkas + '" download="' + namaUnduhan + '">Unduh berkasnya</a>.' +
            '</div>';
    }

    /* Pustakanya dimuat dari CDN, dan CDN bisa diblokir jaringan kantor atau
       sekadar gagal termuat. Diperiksa dulu supaya yang muncul adalah tombol
       unduh, bukan halaman diam tanpa penjelasan. */
    if (typeof pdfjsLib === 'undefined') {
        kabar('Penampil berkas gagal dimuat.');

        return;
    }

    pdfjsLib.GlobalWorkerOptions.workerSrc = @json(config('brosur.pdfjs.pekerja'));

    pdfjsLib.getDocument(layar.dataset.berkas).promise.then(function (pdf) {
        if (memuat) {
            memuat.remove();
        }

        var maju = document.createElement('div');
        maju.className = 'pdfv-maju';
        isi.appendChild(maju);

        /* Halaman digambar SATU PER SATU, bukan serentak. Menggambar semuanya
           sekaligus membuat ponsel kelas bawah membeku beberapa detik, dan
           sebagian kehabisan memori di tengah jalan. */
        var ke = 1;

        function gambar() {
            if (ke > pdf.numPages) {
                maju.remove();

                return;
            }

            maju.textContent = 'Memuat halaman ' + ke + ' dari ' + pdf.numPages + '…';

            pdf.getPage(ke).then(function (halaman) {
                var kanvas = document.createElement('canvas');
                var lebar = isi.clientWidth - 24;
                var dasar = halaman.getViewport({ scale: 1 });
                /* Kerapatan dibatasi 2 walau layarnya lebih rapat: di atas itu
                   kanvasnya membesar berlipat tanpa beda yang terlihat. */
                var rapat = Math.min(window.devicePixelRatio || 1, 2);
                var tampak = halaman.getViewport({ scale: (lebar / dasar.width) * rapat });

                kanvas.width = tampak.width;
                kanvas.height = tampak.height;
                kanvas.className = 'pdfv-halaman';
                kanvas.setAttribute('role', 'img');
                kanvas.setAttribute('aria-label', 'Halaman ' + ke + ' dari ' + pdf.numPages);

                isi.insertBefore(kanvas, maju);

                halaman.render({ canvasContext: kanvas.getContext('2d'), viewport: tampak })
                    .promise
                    .then(function () { ke++; gambar(); })
                    .catch(function () { maju.remove(); });
            }).catch(function () { maju.remove(); });
        }

        gambar();
    }).catch(function () {
        kabar('Berkasnya gagal ditampilkan.');
    });
});
</script>
@endonce
