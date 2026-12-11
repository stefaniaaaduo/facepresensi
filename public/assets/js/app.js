/* FacePresensi - fungsi JavaScript umum */
window.FP = window.FP || {};

(function (FP) {
    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') || '';

    FP.baseUrl = meta('base-url') || '/';

    /** URL lengkap dari path relatif, mis. FP.url('api/presensi') */
    FP.url = (path) => FP.baseUrl.replace(/\/+$/, '') + '/' + String(path).replace(/^\/+/, '');

    /**
     * fetch() JSON dengan token CSRF di header (dibaca dari <meta>).
     * Mengembalikan {status, data}.
     */
    FP.api = async function (path, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        }, options.headers || {});

        const method = (options.method || 'GET').toUpperCase();
        if (method !== 'GET') {
            headers[meta('csrf-header') || 'X-CSRF-TOKEN'] = meta('csrf-token');
        }
        let body = options.body;
        if (body && typeof body === 'object' && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        const res = await fetch(FP.url(path), { method, headers, body, credentials: 'same-origin' });
        let data = {};
        try { data = await res.json(); } catch (e) { data = { ok: false, pesan: 'Respons server tidak valid (' + res.status + ').' }; }
        return { status: res.status, data };
    };

    /** Grafik garis persentase kehadiran per minggu (Chart.js). */
    FP.grafikMingguan = function (canvasId) {
        const el = document.getElementById(canvasId);
        if (!el || typeof Chart === 'undefined') return;
        new Chart(el, {
            type: 'line',
            data: {
                labels: JSON.parse(el.dataset.label || '[]'),
                datasets: [{
                    label: 'Kehadiran (%)',
                    data: JSON.parse(el.dataset.persen || '[]'),
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13,110,253,.12)',
                    fill: true,
                    tension: .3,
                    pointRadius: 4,
                }],
            },
            options: {
                maintainAspectRatio: false,
                scales: { y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' } } },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (c) => ' ' + c.parsed.y + '%' } },
                },
            },
        });
    };
})(window.FP);

/*
 * DataTables: tabel dengan atribut data-tabel otomatis bisa dicari, diurutkan,
 * dan dibagi per halaman. Tabel kosong (baris "Belum ada data") dilewati.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof DataTable === 'undefined') return;
    document.querySelectorAll('table[data-tabel]').forEach((tabel) => {
        if (tabel.querySelector('tbody td[colspan]')) return;
        new DataTable(tabel, {
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [],
            columnDefs: [{ targets: 'no-sort', orderable: false }],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: 'Baris _START_–_END_ dari _TOTAL_',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ baris)',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada data',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' },
            },
        });
    });
});
