<script>
    document.getElementById('salinPassword')?.addEventListener('click', function () {
        const kotak = document.getElementById('passwordBaru');
        kotak.select();

        const selesai = () => {
            this.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin';
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-copy me-1"></i>Salin';
            }, 2000);
        };

        // navigator.clipboard hanya tersedia di koneksi aman. execCommand sudah
        // usang tetapi masih jalan, dan dipakai sebagai cadangan supaya
        // tombolnya tidak diam saja kalau panel dibuka lewat http biasa.
        if (navigator.clipboard) {
            navigator.clipboard.writeText(kotak.value).then(selesai);
        } else {
            document.execCommand('copy');
            selesai();
        }
    });
</script>
