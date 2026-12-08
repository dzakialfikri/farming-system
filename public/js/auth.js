(function () {
    // Tampilkan atau sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const kolom = document.getElementById(tombol.dataset.togglePassword);
            if (!kolom) return;
            const tampil = kolom.type === 'password';
            kolom.type = tampil ? 'text' : 'password';
            tombol.classList.toggle('on', tampil);
            tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        });
    });

    // Penanda "memproses" saat formulir dikirim
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const tombol = form.querySelector('button[type="submit"]');
            if (!tombol) return;
            tombol.classList.add('is-loading');
            setTimeout(() => { tombol.disabled = true; }, 10);
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.is-loading').forEach((t) => { t.classList.remove('is-loading'); t.disabled = false; });
    });
})();