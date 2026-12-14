    const chartElement = document.querySelector("#chart");

        const createChartOptions = () => ({
            series: ["delivered", "cancelled", "refused"].map(code => ({
                name: window.valimexParcelChart[code].label,
                data: []
            })),
            chart: {
                type: 'area',
                height: 350,
                zoom: {
                    enabled: false
                },
                toolbar: {
                    show: false
                }
            },
            colors: ["delivered", "cancelled", "refused"].map(code => window.valimexParcelChart[code].chart_color),
            dataLabels: {
                enabled: false
            },
            stroke: {
                width: 2,
                curve: 'smooth'
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.05,
                    stops: [0, 90, 100]
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'left'
            },
            xaxis: { categories: [], tickAmount: 5 },
            yaxis: { decimalsInFloat: 0 },
            tooltip: {
                shared: true,
                intersect: false
            }
        });

        const chart = new ApexCharts(chartElement, createChartOptions());
        chart.render();

        function updateChart(days = 365) {
            fetch(`operations/Get/Chart_Data.php?days=${days}`)
                .then(res => res.json())
                .then(data => {
                    chart.updateOptions({
                        series: [{
                                name: window.valimexParcelChart.delivered.label,
                                data: data.Livre_data
                            },
                            {
                                name: window.valimexParcelChart.cancelled.label,
                                data: data.Annule_data
                            },
                            {
                                name: window.valimexParcelChart.refused.label,
                                data: data.Refuses_data
                            }
                        ],
                        xaxis: {
                            categories: data.dates
                        }
                    });
                })
                .catch(err => console.error("Erreur lors du chargement du graphique:", err));
        }

        function getDaysFromLabel(label) {
            if (label.includes("15")) return 15;
            if (label.includes("30")) return 30;
            if (label.includes("6")) return 180;
            if (label.includes("12")) return 365;
            return 7;
        }

        function setupChartDateFilter() {
            document.querySelectorAll('.Dernieres_Mises_Jour').forEach(item => {
                item.addEventListener('click', () => {
                    const days = Number(item.dataset.sellerDays) || getDaysFromLabel(item.textContent.trim());
                    updateChart(days);
                });
            });
        }
        document.addEventListener("DOMContentLoaded", () => {
            updateChart();
            setupChartDateFilter();
        });
