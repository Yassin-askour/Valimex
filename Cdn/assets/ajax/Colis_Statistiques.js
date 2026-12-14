       function updateColisStats(days = 365) {
            fetch(`operations/Get/Chart_Data2.php?days=${days}`)
                .then(res => res.json())
                .then(data => {
                    const stats = {
                        livre: data.total_livre || 0,
                        annule: data.total_annule || 0,
                        refuse: data.total_refuse || 0,
                        retour: data.total_retour || 0
                    };

                    stats.total = stats.livre + stats.annule + stats.refuse + stats.retour;

                    const percents = {
                        livre: calcPercent(stats.livre, stats.total),
                        annule: calcPercent(stats.annule, stats.total),
                        refuse: calcPercent(stats.refuse, stats.total),
                        retour: calcPercent(stats.retour, stats.total)
                    };

                    const labels = ['livre', 'annule', 'refuse', 'retour'];
                    labels.forEach((label, i) => {
                        const count = stats[label];
                        const percent = percents[label];
                        document.querySelector(`.colis-${label}-count`).textContent = `${count} sur ${stats.total} colis`;
                        document.querySelectorAll('.chart-progress')[i].setAttribute('data-series', percent);
                    });

                    reloadAllProgressCharts();
                })
                .catch(err => console.error("Erreur :", err));
        }

        function calcPercent(part, total) {
            return total ? Math.round((part / total) * 100) : 0;
        }

        function reloadAllProgressCharts() {
            document.querySelectorAll(".chart-progress").forEach(drawRadialProgress);
        }

        function drawRadialProgress(el) {
            const color = el.dataset.color;
            const series = parseFloat(el.dataset.series);
            const show = el.dataset.progress_variant === 'true';

            const options = {
                chart: {
                    height: show ? 58 : 48,
                    width: show ? 58 : 38,
                    type: 'radialBar'
                },
                plotOptions: {
                    radialBar: {
                        hollow: {
                            size: show ? '50%' : '25%'
                        },
                        dataLabels: {
                            show,
                            value: {
                                offsetY: -10,
                                fontSize: '15px',
                                fontWeight: 500,
                                fontFamily: 'Inter',
                                color: isDarkStyle ? config.colors_dark.headingColor : config.colors.headingColor
                            }
                        },
                        track: {
                            background: config.colors_label.secondary
                        }
                    }
                },
                stroke: {
                    lineCap: 'round'
                },
                colors: [color],
                grid: {
                    padding: {
                        top: show ? -12 : -15,
                        bottom: show ? -17 : -15,
                        left: show ? -17 : -5,
                        right: -15
                    }
                },
                series: [series],
                labels: show ? [''] : ['Progress']
            };

            el.innerHTML = '';
            new ApexCharts(el, options).render();
        }
        document.querySelectorAll('.Dernieres_Mises_Jour2').forEach(item => {
            item.addEventListener('click', () => {
                const label = item.textContent.trim();
                const days = Number(item.dataset.sellerDays) || (label.includes("15") ? 15 : label.includes("30") ? 30 : label.includes("6") ? 180 : label.includes("12") ? 365 : 7);
                updateColisStats(days);
            });
        });
        document.addEventListener('DOMContentLoaded', () => updateColisStats());
