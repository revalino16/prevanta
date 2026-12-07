import Chart from 'chart.js/auto';

function initTrendChart() {
    const ctx = document.getElementById('trendChart');
    if (!ctx) {
        return;
    }

    let labels = [];
    let data = [];

    try {
        labels = JSON.parse(ctx.dataset.labels || '[]');
        data = JSON.parse(ctx.dataset.values || '[]');
    } catch (err) {
        console.warn('Gagal mem-parsing data tren dashboard:', err);
        return;
    }

    const canvasContext = ctx.getContext('2d');
    if (!canvasContext) {
        return;
    }

    const gradient = canvasContext.createLinearGradient(0, 0, 0, 200);
    gradient.addColorStop(0, 'rgba(200, 90, 122, 0.18)');
    gradient.addColorStop(1, 'rgba(200, 90, 122, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Prevalensi Stunting (%)',
                    data,
                    borderColor: '#C85A7A',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    pointRadius: 5,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#C85A7A',
                    pointBorderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                },
                {
                    label: 'Target Nasional (14%)',
                    data: Array(labels.length).fill(14),
                    borderColor: '#2FA36B',
                    borderWidth: 1.5,
                    borderDash: [5, 5],
                    pointRadius: 0,
                    fill: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { family: 'Inter', size: 11, weight: '700' },
                        color: '#6B6259',
                        boxWidth: 14,
                        padding: 16,
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (item) => ` ${item.parsed.y}%`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: 'Inter', size: 11, weight: '700' },
                        color: '#9C9289',
                    },
                },
                y: {
                    min: 0,
                    ticks: {
                        callback: (value) => `${value}%`,
                        font: { family: 'Inter', size: 11 },
                        color: '#9C9289',
                        stepSize: 5,
                    },
                    grid: { color: '#ECE3D8' },
                },
            },
        },
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTrendChart, { once: true });
} else {
    initTrendChart();
}
