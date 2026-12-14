(() => {
    const chartData = document.getElementById('admin-dashboard-chart-data');
    if (!chartData || !window.Chart) return;

    const data = JSON.parse(chartData.textContent);
    const palette = getComputedStyle(document.documentElement);
    const color = name => palette.getPropertyValue('--admin-' + name).trim();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const tooltipColors = {
        backgroundColor: color('ink'),
        titleColor: color('bg'),
        bodyColor: color('bg'),
        padding: 11,
    };

    const trend = (label, values, tone) => ({
        label,
        data: values,
        borderColor: color(tone),
        backgroundColor: ({ chart }) => {
            if (!chart.chartArea) return color(tone);
            const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
            gradient.addColorStop(0, color(tone) + '31');
            gradient.addColorStop(1, color(tone) + '05');
            return gradient;
        },
        pointBackgroundColor: color('panel'),
        pointBorderColor: color(tone),
        pointBorderWidth: 2,
        pointRadius: 3,
        pointHoverRadius: 5,
        borderWidth: 2,
        cubicInterpolationMode: 'monotone',
        fill: 'origin',
    });

    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: data.months,
            datasets: [
                trend('Livrés', data.delivered, 'chart-green'),
                trend('Retournés / refusés', data.returned, 'chart-red'),
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 380 },
            plugins: {
                legend: { align: 'start', labels: { color: color('muted'), usePointStyle: true, boxWidth: 8, padding: 13 } },
                tooltip: { ...tooltipColors, mode: 'index', intersect: false },
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: color('muted'), maxRotation: 0 } },
                y: { beginAtZero: true, grid: { color: color('line') }, ticks: { color: color('muted'), precision: 0 } },
            },
        },
    });

    const statusCanvas = document.getElementById('statusChart');
    if (!statusCanvas) return;
    new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: data.status.map(item => item.label),
            datasets: [{
                data: data.status.map(item => item.count),
                backgroundColor: data.status.map(item => item.color),
                borderColor: color('panel'),
                borderWidth: 2,
                hoverOffset: 4,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 380 },
            cutout: '72%',
            plugins: { legend: { display: false }, tooltip: tooltipColors },
        },
    });
})();
