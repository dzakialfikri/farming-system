(function () {
    const root = document.documentElement;
    const body = document.body;

    const simpan = {
        ambil(kunci, bawaan) {
            try { return localStorage.getItem(kunci) ?? bawaan; } catch (e) { return bawaan; }
        },
        taruh(kunci, nilai) {
            try { localStorage.setItem(kunci, nilai); } catch (e) {}
        },
    };

    /* ----- Sidebar: besar atau mode ikon (laptop) ----- */
    document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
        const berikut = root.dataset.sidebar === 'mini' ? 'open' : 'mini';
        root.dataset.sidebar = berikut;
        simpan.taruh('fs.sidebar', berikut);
        if (berikut === 'mini') {
            document.querySelectorAll('.nav-group').forEach((g) => g.setAttribute('open', ''));
        }
    });

    /* ----- Menu geser (HP) ----- */
    const aturLaci = (buka) => body.classList.toggle('drawer-open', buka);
    document.querySelectorAll('[data-drawer-toggle]').forEach((tombol) => {
        tombol.addEventListener('click', () => aturLaci(!body.classList.contains('drawer-open')));
    });
    document.getElementById('scrim')?.addEventListener('click', () => aturLaci(false));

    /* ----- Efek penuh atau hemat ----- */
    const tombolEfek = document.getElementById('fx-toggle');
    const tampilkanEfek = () => {
        if (!tombolEfek) return;
        const penuh = root.dataset.fx === 'full';
        tombolEfek.setAttribute('aria-pressed', penuh ? 'true' : 'false');
        tombolEfek.title = penuh ? 'Efek penuh (klik untuk mode hemat)' : 'Mode hemat (klik untuk efek penuh)';
        const label = tombolEfek.querySelector('.fx-label');
        if (label) label.textContent = penuh ? 'Efek: Penuh' : 'Efek: Hemat';
    };
    tombolEfek?.addEventListener('click', () => {
        const berikut = root.dataset.fx === 'full' ? 'lite' : 'full';
        root.dataset.fx = berikut;
        simpan.taruh('fs.fx', berikut);
        tampilkanEfek();
    });
    tampilkanEfek();

    /* ----- Pencarian cepat (Ctrl + K) ----- */
    const palet = document.getElementById('palette');
    if (palet) {
        const isian = document.getElementById('palette-input');
        const daftar = document.getElementById('palette-list');
        let semua = [];
        try { semua = JSON.parse(document.getElementById('palette-data').textContent || '[]'); } catch (e) {}
        let tampil = [];
        let terpilih = 0;

        const gambar = () => {
            const kata = isian.value.trim().toLowerCase();
            tampil = semua.filter((i) => !kata || (i.label + ' ' + i.group).toLowerCase().includes(kata));
            terpilih = 0;
            daftar.innerHTML = '';

            if (!tampil.length) {
                const kosong = document.createElement('div');
                kosong.className = 'palette-empty';
                kosong.textContent = 'Tidak ada fitur yang cocok.';
                daftar.appendChild(kosong);
                return;
            }

            tampil.forEach((i, urutan) => {
                const a = document.createElement('a');
                a.href = i.url;
                a.className = 'palette-item' + (urutan === 0 ? ' sel' : '');
                const nama = document.createElement('span');
                nama.textContent = i.label;
                const grup = document.createElement('small');
                grup.textContent = i.group;
                a.append(nama, grup);
                daftar.appendChild(a);
            });
        };

        const tandai = () => {
            Array.from(daftar.children).forEach((el, urutan) => el.classList.toggle('sel', urutan === terpilih));
            daftar.children[terpilih]?.scrollIntoView({ block: 'nearest' });
        };
        const buka = () => { palet.hidden = false; isian.value = ''; gambar(); setTimeout(() => isian.focus(), 10); };
        const tutup = () => { palet.hidden = true; };

        document.getElementById('palette-open')?.addEventListener('click', buka);
        palet.addEventListener('click', (e) => { if (e.target === palet) tutup(); });
        isian.addEventListener('input', gambar);
        isian.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); terpilih = Math.min(terpilih + 1, tampil.length - 1); tandai(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); terpilih = Math.max(terpilih - 1, 0); tandai(); }
            else if (e.key === 'Enter' && tampil[terpilih]) { window.location.href = tampil[terpilih].url; }
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                palet.hidden ? buka() : tutup();
            } else if (e.key === 'Escape') {
                if (!palet.hidden) tutup();
                aturLaci(false);
            } else if (e.key === '/' && palet.hidden && !/input|textarea|select/i.test(document.activeElement.tagName)) {
                e.preventDefault();
                buka();
            }
        });
    }

    /* ----- Notifikasi (toast) ----- */
    const wadah = document.getElementById('toasts');
    const munculkan = (pesan, jenis) => {
        if (!wadah || !pesan) return;
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + jenis;
        toast.setAttribute('role', 'status');
        const teks = document.createElement('span');
        teks.textContent = pesan;
        toast.appendChild(teks);
        wadah.appendChild(toast);

        const hilang = () => {
            toast.classList.add('leave');
            setTimeout(() => toast.remove(), 260);
        };
        toast.addEventListener('click', hilang);
        setTimeout(hilang, 4500);
    };
    if (wadah) {
        munculkan(wadah.dataset.success, 'success');
        munculkan(wadah.dataset.error, 'error');
    }

    /* ----- Cahaya yang mengikuti kursor pada kartu ----- */
    let bingkai = null;
    document.addEventListener('pointermove', (e) => {
        if (root.dataset.fx !== 'full' || bingkai) return;
        const kartu = e.target.closest ? e.target.closest('.card, .panel, .task-card') : null;
        if (!kartu) return;
        bingkai = requestAnimationFrame(() => {
            const r = kartu.getBoundingClientRect();
            kartu.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            kartu.style.setProperty('--my', (e.clientY - r.top) + 'px');
            bingkai = null;
        });
    });

    /* ----- Efek klik pada tombol ----- */
    document.addEventListener('click', (e) => {
        if (root.dataset.fx !== 'full') return;
        const tombol = e.target.closest ? e.target.closest('.btn-gold, .btn-outline, .bn-item') : null;
        if (!tombol) return;
        const r = tombol.getBoundingClientRect();
        const ukuran = Math.max(r.width, r.height);
        const riak = document.createElement('span');
        riak.className = 'ripple';
        riak.style.width = riak.style.height = ukuran + 'px';
        riak.style.left = (e.clientX - r.left - ukuran / 2) + 'px';
        riak.style.top = (e.clientY - r.top - ukuran / 2) + 'px';
        tombol.appendChild(riak);
        setTimeout(() => riak.remove(), 650);
    });

    /* ----- Penanda "memproses" pada tombol simpan ----- */
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const tombol = e.target.querySelector ? e.target.querySelector('button[type="submit"].btn-gold') : null;
        if (!tombol) return;
        tombol.classList.add('is-loading');
        setTimeout(() => { tombol.disabled = true; }, 10);
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.is-loading').forEach((t) => { t.classList.remove('is-loading'); t.disabled = false; });
    });
})();