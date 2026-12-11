(function () {
    const root = document.documentElement;
    const penuh = () => root.dataset.fx === 'full';

    /* ----- Garis kemajuan saat pindah halaman ----- */
    const garis = document.createElement('div');
    garis.className = 'nav-progress';
    garis.setAttribute('aria-hidden', 'true');
    document.body.appendChild(garis);

    let pengaman = null;
    const selesaiPindah = () => {
        document.body.classList.remove('navigating');
        clearTimeout(pengaman);
    };
    const mulaiPindah = () => {
        document.body.classList.add('navigating');
        clearTimeout(pengaman);
        pengaman = setTimeout(selesaiPindah, 12000);
    };

    document.addEventListener('click', (e) => {
        const a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || e.defaultPrevented || e.button !== 0) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download')) return;

        const href = a.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;

        let url;
        try { url = new URL(a.href, location.href); } catch (err) { return; }
        if (url.origin !== location.origin) return;

        // Tautan unduhan dan bukti tidak memuat halaman baru
        if (/\/ekspor$/.test(url.pathname) || /\/bukti$/.test(url.pathname)) return;
        if (url.pathname === location.pathname && url.search === location.search) return;

        mulaiPindah();
    });

    document.addEventListener('submit', (e) => { if (!e.defaultPrevented) mulaiPindah(); });
    window.addEventListener('pageshow', selesaiPindah);

    /* ----- Muncul bertahap saat digulir ----- */
    if (penuh() && 'IntersectionObserver' in window) {
        const sasaran = document.querySelectorAll(
            '.content .panel, .content .cards > .card, .content .quick-tile, .content .task-card, ' +
            '.content .table-wrap, .content .form-card, .content .page-head'
        );

        if (sasaran.length) {
            root.classList.add('reveal-ready');

            const pengamat = new IntersectionObserver((daftar) => {
                daftar.forEach((entri) => {
                    if (!entri.isIntersecting) return;
                    const el = entri.target;
                    el.classList.add('in');
                    pengamat.unobserve(el);

                    // Setelah selesai, kembalikan gaya asli supaya efek hover normal lagi
                    setTimeout(() => {
                        el.classList.remove('reveal', 'in');
                        el.style.transitionDelay = '';
                    }, 1000);
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

            const hitung = new Map();
            sasaran.forEach((el) => {
                const induk = el.parentElement;
                const urutan = hitung.get(induk) || 0;
                hitung.set(induk, urutan + 1);

                el.classList.add('reveal');
                el.style.transitionDelay = Math.min(urutan, 8) * 55 + 'ms';
                pengamat.observe(el);
            });
        }
    }

    /* ----- Kesalahan pada formulir: notifikasi dan gulir ke kolom yang salah ----- */
    const salah = document.querySelector('.content .field-error');
    if (salah) {
        const wadah = document.getElementById('toasts');
        if (wadah) {
            const toast = document.createElement('div');
            toast.className = 'toast toast-error';
            toast.setAttribute('role', 'alert');
            const teks = document.createElement('span');
            teks.textContent = 'Periksa isian yang bertanda merah.';
            toast.appendChild(teks);
            wadah.appendChild(toast);

            const hilang = () => {
                toast.classList.add('leave');
                setTimeout(() => toast.remove(), 260);
            };
            toast.addEventListener('click', hilang);
            setTimeout(hilang, 4500);
        }

        setTimeout(() => {
            salah.scrollIntoView({ block: 'center', behavior: penuh() ? 'smooth' : 'auto' });
        }, 250);
    }
})();