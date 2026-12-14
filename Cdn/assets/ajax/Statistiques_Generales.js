"use strict";
(function () {
    let cardColor, headingColor, labelColor, borderColor, legendColor;

    if (isDarkStyle) {
        cardColor = config.colors_dark.cardColor;
        headingColor = config.colors_dark.headingColor;
        labelColor = config.colors_dark.textMuted;
        legendColor = config.colors_dark.bodyColor;
        borderColor = config.colors_dark.borderColor;
    } else {
        cardColor = config.colors.cardColor;
        headingColor = config.colors.headingColor;
        labelColor = config.colors.textMuted;
        legendColor = config.colors.bodyColor;
        borderColor = config.colors.borderColor;
    }

    // Color constant
    const chartColors = {
        column: {
            series1: "#826af9",
            series2: "#d2b0ff",
            bg: "#f8d3ff",
        },
        donut: {
            series1: "#fee802",
            series2: "#F1F0F2",
            series3: "#826bf8",
            series4: "#3fd0bd",
        },
        area: {
            series1: "#29dac7",
            series2: "#60f2ca",
            series3: "#a5f8cd",
        },
        bar: {
            bg: "#1D9FF2",
        },
    };

    // Heat chart data generator
    function generateDataHeat(count, yrange) {
        let i = 0;
        let series = [];
        while (i < count) {
            let x = "w" + (i + 1).toString();
            let y =
                Math.floor(Math.random() * (yrange.max - yrange.min + 1)) +
                yrange.min;

            series.push({
                x: x,
                y: y,
            });
            i++;
        }
        return series;
    }

    // Donut Chart
    // --------------------------------------------------------------------
    const donutChartEl = document.querySelector("#donutChart");
    const cardEl = donutChartEl.closest(".card");

    const total = parseInt(cardEl.dataset.total);
    const livre = parseInt(cardEl.dataset.livre);
    const annule = parseInt(cardEl.dataset.annule);
    const autre = total - livre - annule; // لحساب الطرود غير المصنفة

    const donutChartConfig = {
        chart: {
            height: 390,
            type: "donut",
        },
        labels: [window.valimexParcelChart.delivered.label, "Annulé / Refusé", "Autres"],
        series: [livre, annule, autre],
        colors: ["delivered", "cancelled", "at_hub"].map(code => window.valimexParcelChart[code].chart_color),
        stroke: {
            show: false,
            curve: "straight",
        },
        dataLabels: {
            enabled: true,
            formatter: function (val, opt) {
                return parseInt(val, 10) + "%";
            },
        },
        legend: {
            show: true,
            position: "bottom",
            markers: {
                offsetX: -3,
            },
            itemMargin: {
                vertical: 3,
                horizontal: 10,
            },
            labels: {
                colors: legendColor,
                useSeriesColors: false,
            },
        },
        plotOptions: {
            pie: {
                donut: {
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            label: "Total",
                            formatter: function (w) {
                                return total;
                            },
                        },
                    },
                },
            },
        },
        responsive: [
            {
                breakpoint: 992,
                options: {
                    chart: {
                        height: 380,
                    },
                    legend: {
                        position: "bottom",
                        labels: {
                            colors: legendColor,
                            useSeriesColors: false,
                        },
                    },
                },
            },
            {
                breakpoint: 576,
                options: {
                    chart: {
                        height: 320,
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                labels: {
                                    show: true,
                                    name: {
                                        fontSize: "1.5rem",
                                    },
                                    value: {
                                        fontSize: "1rem",
                                    },
                                    total: {
                                        fontSize: "1.5rem",
                                    },
                                },
                            },
                        },
                    },
                    legend: {
                        position: "bottom",
                        labels: {
                            colors: legendColor,
                            useSeriesColors: false,
                        },
                    },
                },
            },
            {
                breakpoint: 420,
                options: {
                    chart: {
                        height: 280,
                    },
                    legend: {
                        show: false,
                    },
                },
            },
            {
                breakpoint: 360,
                options: {
                    chart: {
                        height: 250,
                    },
                    legend: {
                        show: false,
                    },
                },
            },
        ],
    };
    if (typeof donutChartEl !== undefined && donutChartEl !== null) {
        const donutChart = new ApexCharts(donutChartEl, donutChartConfig);
        donutChart.render();
    }
})();
