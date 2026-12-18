{{-- Penyaring isian hanya-angka.

     Dipasang cukup dengan menambahkan atribut data-hanya-angka pada <input>.
     Disertakan dari layouts/app.blade.php maupun layouts/admin.blade.php, jadi
     atribut itu berlaku di halaman mana pun tanpa menyalin skripnya lagi.

     Sebelumnya penyaring yang sama ditulis terpisah di beberapa halaman, dan
     perhitungan kursornya ternyata tidak sama di antara mereka - yang satu
     memindahkan kursor ke tempat yang keliru begitu ada karakter terbuang di
     sebelah kanannya. Satu-satunya cara aturan seperti ini tidak menyimpang
     adalah dengan hanya ada satu salinannya.

     Validasi sebenarnya TETAP di server. Penyaring di peramban selalu bisa
     dilewati, dan aturan server sengaja dibiarkan lebih longgar: ia menerima
     "+62 812 3456 7890" dan "0812-3456-7890" supaya nomor yang ditempel dari
     aplikasi lain, atau dikirim dari peramban tanpa JavaScript, tidak ditolak
     tanpa sebab. Antarmuka yang ketat di atas server yang longgar menolak
     salah ketik tanpa menolak siapa pun.

     Dijaga PenyaringAngkaTest. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-hanya-angka]').forEach(function (isian) {
        isian.addEventListener('input', function () {
            var sebelum = isian.value;
            var sesudah = sebelum.replace(/\D/g, '');

            if (sesudah === sebelum) {
                return;
            }

            /* Dibaca sebelum nilainya diganti: mengganti value mengembalikan
               kursor ke ujung, sehingga posisinya hilang kalau dibaca sesudah. */
            var kursor = isian.selectionStart;

            isian.value = sesudah;

            /* type="number" tidak mengizinkan pembacaan posisi kursor dan
               mengembalikan null. Nilainya tetap tersaring, hanya letak
               kursornya yang dibiarkan apa adanya. */
            if (kursor === null) {
                return;
            }

            /* Letak kursor dihitung dari BANYAKNYA ANGKA di sebelah kirinya,
               bukan dari selisih panjang sebelum dan sesudah. Cara selisih
               keliru begitu ada karakter terbuang di sebelah KANAN kursor:
               pada "0812abc3456" dengan kursor di 4 ia menghasilkan 1, dan
               pada kursor di 0 ia menghasilkan -1. */
            var angkaDiKiri = sebelum.slice(0, kursor).replace(/\D/g, '').length;

            isian.setSelectionRange(angkaDiKiri, angkaDiKiri);
        });
    });
});
</script>
