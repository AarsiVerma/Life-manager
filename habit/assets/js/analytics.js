const analyticsTrendCanvas = document.getElementById('analyticsTrendChart');

async function loadAnalyticsTrend() {
    try {
        const response = await fetch('api/get_stats.php');
        const data = await response.json();

        if (!data.success || !data.data.trend) {
            return;
        }

        const trend = data.data.trend;
        const labels = Object.keys(trend).map(label => {
            const date = new Date(label + 'T00:00:00');
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        const values = Object.values(trend);

        new Chart(analyticsTrendCanvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Completed habits',
                    data: values,
                    borderColor: 'rgba(139, 92, 246, 0.95)',
                    backgroundColor: 'rgba(139, 92, 246, 0.24)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: 'rgba(139, 92, 246, 1)',
                    pointBorderColor: '#0F172A'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        ticks: { color: '#94A3B8' },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#94A3B8' },
                        grid: { color: 'rgba(148, 163, 184, 0.14)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleColor: '#E2E8F0',
                        bodyColor: '#E2E8F0',
                        borderColor: 'rgba(148, 163, 184, 0.24)',
                        borderWidth: 1
                    }
                }
            }
        });
    } catch (error) {
        console.error('Unable to load analytics trend', error);
    }
}

if (analyticsTrendCanvas) {
    loadAnalyticsTrend();
}
