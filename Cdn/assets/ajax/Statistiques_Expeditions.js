fetch("operations/Get/Statistiques_Expeditions.php")
    .then((res) => res.json())
    .then((data) => {
        const { days, totalColis, livreColis } = data;

        const shipmentEl = document.querySelector("#shipmentStatisticsChart");
        if (!shipmentEl) return;

        new ApexCharts(shipmentEl, {
            series: [
                { name: "Colis", type: "column", data: totalColis },
                { name: window.valimexParcelChart.delivered.label, type: "line", data: livreColis },
            ],
            chart: { type: "line", height: 320, stacked: false },
            xaxis: { categories: days },
            yaxis: { decimalsInFloat: 0 },
            stroke: { curve: "smooth", width: [0, 3] },
            markers: { size: 5 },
            dataLabels: { enabled: false },
            colors: ["#bb410e", window.valimexParcelChart.delivered.chart_color],
        }).render();
    })
    .catch((err) => console.error(err));
