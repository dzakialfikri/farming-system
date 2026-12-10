(function () {
    const root = document.documentElement;
    const penuh = () => root.dataset.fx === 'full';

    /* ----- Angka yang menghitung naik ----- */
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = parseFloat(el.dataset.count);
        if (isNaN(target)) return;

        const desimal = parseInt(el.dataset.decimals || '0', 10);
        const awalan = el.dataset.prefix || '';
        const akhiran = el.dataset.suffix || '';
        const format = (n) => awalan + n.toLocaleString('id-ID', {
            minimumFractionDigits: desimal,
            maximumFractionDigits: desimal,
        }) + akhiran;

        if (!penuh() || target === 0) {
            el.textContent = format(target);
            return;
        }

        const mulai = performance.now();
        const lama = 900;
        const langkah = (sekarang) => {
            const t = Math.min(1, (sekarang - mulai) / lama);
            const halus = 1 - Math.pow(1 - t, 3);
            el.textContent = format(target * halus);
            if (t < 1) requestAnimationFrame(langkah);
        };
        requestAnimationFrame(langkah);
    });

    /* ----- Grafik ----- */
    const kanvas = document.querySelectorAll('canvas[data-chart]');
    if (!kanvas.length) return;

    let konfig = {};
    try { konfig = JSON.parse(document.getElementById('dash-data').textContent || '{}'); } catch (e) {}

    if (typeof Chart === 'undefined') {
        kanvas.forEach((c) => {
            const p = document.createElement('p');
            p.className = 'empty';
            p.textContent = 'Grafik tidak dapat dimuat.';
            c.replaceWith(p);
        });
        return;
    }

    const warna = {
        cyan: '34,211,238',
        violet: '139,92,246',
        magenta: '232,121,249',
        gold: '251,191,36',
        green: '52,211,153',
        red: '255,93,122',
    };

    Chart.defaults.color = '#9aa0d0';
    Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
    Chart.defaults.borderColor = 'rgba(148,163,255,0.12)';

    kanvas.forEach((el) => {
        const cfg = konfig[el.dataset.chart];
        if (!cfg) return;

        const ctx = el.getContext('2d');
        const gradasi = (rgb) => {
            const g = ctx.createLinearGradient(0, 0, 0, 260);
            g.addColorStop(0, 'rgba(' + rgb + ',0.45)');
            g.addColorStop(1, 'rgba(' + rgb + ',0)');
            return g;
        };

        let datasets;
        let opsi;

        if (cfg.type === 'doughnut') {
            const warnaIrisan = (cfg.colors || []).map((c) => 'rgba(' + (warna[c] || warna.cyan) + ',0.85)');
            datasets = [{
                data: cfg.series[0].data,
                backgroundColor: warnaIrisan,
                borderColor: '#0b0d25',
                borderWidth: 3,
                hoverOffset: 8,
            }];
            opsi = {
                cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } },
            };
        } else {
            const desimal = cfg.desimal || 0;
            datasets = cfg.series.map((s) => {
                const rgb = warna[s.color] || warna.cyan;

                if (cfg.type === 'line') {
                    return {
                        label: s.label,
                        data: s.data,
                        borderColor: 'rgb(' + rgb + ')',
                        backgroundColor: gradasi(rgb),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: 'rgb(' + rgb + ')',
                    };
                }

                return {
                    label: s.label,
                    data: s.data,
                    backgroundColor: 'rgba(' + rgb + ',0.75)',
                    borderColor: 'rgb(' + rgb + ')',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 28,
                };
            });

            opsi = {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: desimal,
                            callback: (v) => Number(v).toLocaleString('id-ID', { maximumFractionDigits: desimal }),
                        },
                    },
                },
                plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } } },
            };
        }

        new Chart(ctx, {
            type: cfg.type,
            data: { labels: cfg.labels, datasets: datasets },
            options: Object.assign({
                responsive: true,
                maintainAspectRatio: false,
                animation: penuh() ? { duration: 900, easing: 'easeOutQuart' } : false,
            }, opsi),
        });
    });
})();