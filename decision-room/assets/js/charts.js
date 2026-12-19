/**
 * DECISION ROOM — Chart.js Data Visualization Module
 * Renders the Weighted Score Bar Chart and Multi-Criteria Radar Chart
 * using actual database values, and exposes live update hooks for What-If Analysis.
 */
(function () {
    'use strict';

    const PALETTE = [
        { border: '#8B5CF6', bg: 'rgba(139, 92, 246, 0.32)' },
        { border: '#38BDF8', bg: 'rgba(56, 189, 248, 0.28)' },
        { border: '#22C55E', bg: 'rgba(34, 197, 94, 0.26)' },
        { border: '#F59E0B', bg: 'rgba(245, 158, 11, 0.26)' },
        { border: '#EC4899', bg: 'rgba(236, 72, 153, 0.26)' },
    ];

    let barChartInstance = null;
    let radarChartInstance = null;

    function initCharts(payload) {
        if (!window.Chart || !payload) return;

        const i18n = window.DR_I18N || {};
        const chartsI18n = i18n.charts || {};
        const isRtl = Boolean(i18n.isRtl);
        const fontFamily = chartsI18n.fontFamily || (isRtl ? "'Cairo', 'Inter', sans-serif" : "'Inter', sans-serif");
        const barDatasetLabel = chartsI18n.barDatasetLabel || 'Weighted Score (out of 10)';
        const scorePrefix = chartsI18n.barScorePrefix || 'Score:';

        const barCanvas = document.getElementById('scoreBarChart');
        const radarCanvas = document.getElementById('criteriaRadarChart');

        window.Chart.defaults.color = '#94A3B8';
        window.Chart.defaults.font.family = fontFamily;

        // 1. Weighted Score Bar Chart
        if (barCanvas) {
            const labels = payload.original.map(function (item) { return item.name; });
            const scores = payload.original.map(function (item) { return Number(item.score_rounded); });
            const barColors = payload.original.map(function (_, i) {
                return i === 0 ? 'rgba(34, 197, 94, 0.78)' : PALETTE[i % PALETTE.length].bg.replace('0.28', '0.72').replace('0.32', '0.72');
            });
            const borderColors = payload.original.map(function (_, i) {
                return i === 0 ? '#22C55E' : PALETTE[i % PALETTE.length].border;
            });

            barChartInstance = new window.Chart(barCanvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: barDatasetLabel,
                        data: scores,
                        backgroundColor: barColors,
                        borderColor: borderColors,
                        borderWidth: 1.5,
                        borderRadius: 8,
                        maxBarThickness: 56,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            rtl: isRtl,
                            textDirection: isRtl ? 'rtl' : 'ltr',
                            backgroundColor: '#121626',
                            borderColor: 'rgba(139, 92, 246, 0.4)',
                            borderWidth: 1,
                            callbacks: {
                                label: function (ctx) {
                                    return ' ' + scorePrefix + ' ' + Number(ctx.parsed.y).toFixed(2) + ' / 10.00';
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            position: isRtl ? 'right' : 'left',
                            min: 0,
                            max: 10,
                            ticks: { stepSize: 2, font: { family: "'JetBrains Mono', monospace" } },
                            grid: { color: 'rgba(148, 163, 184, 0.1)' },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: fontFamily } },
                        },
                    },
                },
            });
        }

        // 2. Multi-Criteria Radar Chart
        if (radarCanvas) {
            const critLabels = payload.criteria.map(function (c) { return c.name; });
            const datasets = payload.options.map(function (opt, idx) {
                const color = PALETTE[idx % PALETTE.length];
                const data = payload.criteria.map(function (c) {
                    const row = payload.ratings[c.id] || payload.ratings[String(c.id)] || {};
                    return Number(row[opt.id] || row[String(opt.id)] || 0);
                });
                return {
                    label: opt.name,
                    data: data,
                    borderColor: color.border,
                    backgroundColor: color.bg,
                    borderWidth: 2,
                    pointBackgroundColor: color.border,
                    pointRadius: 3,
                };
            });

            radarChartInstance = new window.Chart(radarCanvas, {
                type: 'radar',
                data: {
                    labels: critLabels,
                    datasets: datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            rtl: isRtl,
                            textDirection: isRtl ? 'rtl' : 'ltr',
                            labels: {
                                boxWidth: 12,
                                padding: 14,
                                color: '#F8FAFC',
                                font: { family: fontFamily },
                            },
                        },
                        tooltip: {
                            rtl: isRtl,
                            textDirection: isRtl ? 'rtl' : 'ltr',
                            backgroundColor: '#121626',
                            borderColor: 'rgba(56, 189, 248, 0.4)',
                            borderWidth: 1,
                        },
                    },
                    scales: {
                        r: {
                            min: 0,
                            max: 10,
                            ticks: {
                                stepSize: 2,
                                backdropColor: 'transparent',
                                color: '#94A3B8',
                                font: { family: "'JetBrains Mono', monospace", size: 10 },
                            },
                            grid: { color: 'rgba(148, 163, 184, 0.14)' },
                            angleLines: { color: 'rgba(148, 163, 184, 0.14)' },
                            pointLabels: {
                                color: '#F8FAFC',
                                font: { family: fontFamily, size: 11, weight: '600' },
                            },
                        },
                    },
                },
            });
        }
    }

    function updateBarChart(ranked) {
        if (!barChartInstance || !Array.isArray(ranked)) return;
        barChartInstance.data.labels = ranked.map(function (r) { return r.name; });
        barChartInstance.data.datasets[0].data = ranked.map(function (r) { return Number(r.score.toFixed(2)); });
        barChartInstance.data.datasets[0].backgroundColor = ranked.map(function (r, i) {
            return r.rank === 1 ? 'rgba(34, 197, 94, 0.8)' : PALETTE[i % PALETTE.length].bg.replace('0.28', '0.72').replace('0.32', '0.72');
        });
        barChartInstance.data.datasets[0].borderColor = ranked.map(function (r, i) {
            return r.rank === 1 ? '#22C55E' : PALETTE[i % PALETTE.length].border;
        });
        barChartInstance.update();
    }

    window.DecisionRoomCharts = {
        init: initCharts,
        updateBarChart: updateBarChart,
    };
})();
