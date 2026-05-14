// assets/js/main.js — Bibliotēku pārvaldības sistēma

// Joslu diagrammas inicializācija
function initBarChart(canvasId, labels, data, label = 'Aizdevumi') {
    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label,
                data,
                backgroundColor: 'rgba(59,130,246,0.7)',
                borderColor:     'rgba(59,130,246,1)',
                borderWidth: 1,
            }]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: '#94a3b8', font: { size: 12 } }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#94a3b8' },
                    grid:  { color: 'rgba(255,255,255,0.05)' }
                },
                y: {
                    ticks: { color: '#94a3b8' },
                    grid:  { color: 'rgba(255,255,255,0.05)' },
                    beginAtZero: true
                }
            }
        }
    });
}

// Riņķa diagrammas inicializācija
function initPieChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: [
                    'rgba(59,130,246,0.85)',
                    'rgba(16,185,129,0.85)',
                    'rgba(245,158,11,0.85)',
                    'rgba(239,68,68,0.85)',
                    'rgba(139,92,246,0.85)',
                    'rgba(249,115,22,0.85)',
                    'rgba(236,72,153,0.85)',
                    'rgba(20,184,166,0.85)',
                ],
                borderWidth: 0,
            }]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#94a3b8', font: { size: 11 }, padding: 12 }
                }
            },
            cutout: '60%',
        }
    });
}

// Meklēšana tabulā pēc ievades
function initLiveSearch(inputId, tableBodyId) {
    const input = document.getElementById(inputId);
    const tbody = document.getElementById(tableBodyId);
    if (!input || !tbody) return;

    input.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        tbody.querySelectorAll('tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// Apstiprinājums bīstamām darbībām
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
        if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
});

// Paziņojumu automātiska paslēpšana pēc 4 sekundēm
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => a.remove());
}, 4000);

// Sesijas taimers — izrakstīšanās pēc 30 minūtēm
(function () {
    let idle = 0;
    const limit = 1800;
    const reset = () => { idle = 0; };
    document.addEventListener('mousemove', reset);
    document.addEventListener('keypress', reset);
    setInterval(() => {
        idle++;
        if (idle >= limit) window.location.href = '/library_system/index.php?timeout=1';
    }, 1000);
})();

// Pieejamo eksemplāru skaita atjaunināšana pie grāmatas izvēles
function updateBookInfo(selectEl) {
    const opt  = selectEl.options[selectEl.selectedIndex];
    const info = document.getElementById('book-info');
    if (!info || !opt.value) return;
    const available = opt.dataset.available || '?';
    const author    = opt.dataset.author    || '';
    info.innerHTML =
        'Autors: <b>' + author + '</b> &nbsp;|&nbsp; ' +
        'Pieejami eksemplāri: <b style="color:' +
        (parseInt(available) > 0 ? '#22c55e' : '#ef4444') +
        '">' + available + '</b>';
    const btn = document.getElementById('issue-btn');
    if (btn) btn.disabled = parseInt(available) <= 0;
}
