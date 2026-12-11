{{-- Tombol pembantu penulisan untuk satu textarea.

     $untuk : id textarea yang dikendalikan tombol-tombol ini.

     Tombolnya menyisipkan tanda Markdown, bukan mengubah tampilan langsung.
     Jadi yang tersimpan tetap teks biasa — bisa dibaca, dibandingkan, dan
     ditampilkan ulang di mana pun dengan hasil yang sama. --}}
<div class="btn-group btn-group-sm mb-1" role="group" aria-label="Alat penulisan">
    <button type="button" class="btn btn-outline-secondary" data-teks="tebal"
            data-sasaran="{{ $untuk }}" title="Tebal">
        <strong>B</strong>
    </button>
    <button type="button" class="btn btn-outline-secondary" data-teks="miring"
            data-sasaran="{{ $untuk }}" title="Miring">
        <em>I</em>
    </button>
    <button type="button" class="btn btn-outline-secondary" data-teks="poin"
            data-sasaran="{{ $untuk }}" title="Daftar poin">
        <i class="fas fa-list-ul"></i>
    </button>
    <button type="button" class="btn btn-outline-secondary" data-teks="nomor"
            data-sasaran="{{ $untuk }}" title="Daftar bernomor">
        <i class="fas fa-list-ol"></i>
    </button>
</div>
