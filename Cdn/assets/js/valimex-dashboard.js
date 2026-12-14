(() => {
    const chart = document.getElementById('seller-activity-chart');
    const data = document.getElementById('seller-activity-data');
    if (!chart || !data) return;
    const fallback = chart.parentElement.querySelector('details');
    if (!window.ApexCharts) {
        fallback.open = true;
        return;
    }

    const loading = chart.querySelector('.seller-chart-loading');
    loading.hidden = false;
    const rows = JSON.parse(data.textContent);
    const root = document.documentElement;
    const theme = getComputedStyle(root);
    const token = name => theme.getPropertyValue(name).trim();

    const activity = new window.ApexCharts(chart, {
        chart: {
            type: 'area',
            height: 181,
            fontFamily: 'Inter, "Segoe UI", sans-serif',
            foreColor: token('--seller-muted'),
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
            background: 'transparent',
        },
        theme: { mode: root.classList.contains('dark-style') ? 'dark' : 'light' },
        colors: [token('--seller-chart-created'), token('--seller-chart-delivered')],
        series: [
            { name: 'Colis créés', data: rows.map(row => row[1]) },
            { name: 'Colis livrés', data: rows.map(row => row[2]) },
        ],
        grid: { borderColor: token('--seller-line'), padding: { left: 15, right: 12, bottom: 1 } },
        xaxis: { categories: rows.map(row => row[0]), labels: { rotate: 0, hideOverlappingLabels: true, formatter: value => String(value).split(' – ')[0] }, tickPlacement: 'on' },
        yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0 },
        legend: { show: false },
        stroke: { curve: 'smooth', width: 2.5 },
        fill: { type: 'gradient', gradient: { opacityFrom: 0.29, opacityTo: 0.02 } },
        markers: { size: 3.2, strokeWidth: 2, strokeColors: token('--seller-panel'), hover: { size: 5 } },
        dataLabels: { enabled: false },
        tooltip: { shared: true, intersect: false, theme: root.classList.contains('dark-style') ? 'dark' : 'light' },
    });

    activity.render()
        .then(() => loading.remove())
        .catch(() => {
            chart.hidden = true;
            fallback.open = true;
        });
})();
