import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip);

const fcfa = (valeur) => `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(valeur)} FCFA`;
const compact = (valeur) => new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(valeur);

/**
 * Graphique « Encaissé / reste à payer par semi » (barres empilées).
 * Les données sont fournies en JSON dans l'attribut data-chart du canvas.
 */
export function initGraphiques() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const donnees = JSON.parse(canvas.dataset.chart);

        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = '#64748b';

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: donnees.map((ligne) => ligne.semi),
                datasets: [
                    {
                        label: 'Encaissé',
                        data: donnees.map((ligne) => ligne.encaisse),
                        backgroundColor: '#15803d',
                        borderRadius: 4,
                        maxBarThickness: 42,
                    },
                    {
                        label: 'Reste à payer',
                        data: donnees.map((ligne) => ligne.reste),
                        backgroundColor: '#fca5a5',
                        borderRadius: 4,
                        maxBarThickness: 42,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, ticks: { callback: compact }, grid: { color: '#eef2f6' } },
                },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: { callbacks: { label: (ctx) => ` ${ctx.dataset.label} : ${fcfa(ctx.parsed.y)}` } },
                },
            },
        });
    });
}
