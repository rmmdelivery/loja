export async function initReportsPage() {
    const root = document.querySelector('[data-reports-page]');
    if (!root) {
        return;
    }

    const { Chart } = await import('chart.js/auto');

    const parseData = () => {
        const raw = root.getAttribute('data-reports') || '{}';
        try {
            return JSON.parse(raw);
        } catch (_) {
            return {};
        }
    };

    const DATA = parseData();
    const labels = DATA.monthLabels || ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    const year = DATA.year ?? new Date().getFullYear();
    const prevYear = DATA.prevYear ?? year - 1;
    const compare = Boolean(DATA.compare);

    const fmtBRL = (value) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value ?? 0);
    const fmtInt = (value) => new Intl.NumberFormat('pt-BR').format(value ?? 0);

    const setText = (id, text) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = text;
        }
    };

    setText('salesSub', compare ? `${prevYear} x ${year}` : '');
    setText('profitSub', compare ? `${prevYear} x ${year}` : '');
    setText('statusTitle', `Conversao de pedidos (${year})`);
    setText('topProductsTitle', `Produtos mais vendidos (${year})`);
    setText('topCustomersTitle', `Clientes que mais compram (${year})`);
    setText('customersSub', `por mes de ${year}`);

    const baseOpts = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'bottom' },
        },
    };

    const salesDatasets = [];
    if (compare) {
        salesDatasets.push({ label: `Receita ${prevYear}`, data: DATA.sales?.revenue_prev || [], borderWidth: 2, tension: 0.2 });
    }
    salesDatasets.push(
        { label: `Receita ${year}`, data: DATA.sales?.revenue_current || [], borderWidth: 2, tension: 0.2 },
        { label: `# Pedidos ${year}`, data: DATA.sales?.orders_count || [], borderWidth: 1, borderDash: [5, 5], yAxisID: 'y1', tension: 0.2 }
    );

    new Chart(document.getElementById('chartSales'), {
        type: 'line',
        data: { labels, datasets: salesDatasets },
        options: {
            ...baseOpts,
            scales: {
                y: { beginAtZero: true, ticks: { callback: (v) => fmtBRL(v) } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } },
            },
            plugins: {
                ...baseOpts.plugins,
                tooltip: {
                    callbacks: {
                        label: (ctx) =>
                            ctx.dataset.label.includes('Receita')
                                ? `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.y)}`
                                : `${ctx.dataset.label}: ${fmtInt(ctx.parsed.y)}`,
                    },
                },
            },
        },
    });

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: ['Pagos', 'Pendentes', 'Cancelados'],
            datasets: [
                {
                    data: [DATA.ordersByStatus?.paid ?? 0, DATA.ordersByStatus?.pending ?? 0, DATA.ordersByStatus?.cancelled ?? 0],
                },
            ],
        },
        options: baseOpts,
    });

    const profitDatasets = [];
    if (compare) {
        profitDatasets.push({ label: `Lucro ${prevYear}`, data: DATA.margin?.profit_prev || [] });
    }
    profitDatasets.push({ label: `Lucro ${year}`, data: DATA.margin?.profit_current || [] });

    new Chart(document.getElementById('chartProfit'), {
        type: 'bar',
        data: { labels, datasets: profitDatasets },
        options: {
            ...baseOpts,
            scales: { y: { beginAtZero: true, ticks: { callback: (v) => fmtBRL(v) } } },
            plugins: {
                ...baseOpts.plugins,
                tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.y)}` } },
            },
        },
    });

    new Chart(document.getElementById('chartMarginPct'), {
        type: 'line',
        data: {
            labels,
            datasets: [{ label: 'Margem (%)', data: DATA.margin?.margin_pct || [], borderWidth: 2, tension: 0.2 }],
        },
        options: {
            ...baseOpts,
            scales: { y: { beginAtZero: true, ticks: { callback: (v) => `${v} %` } } },
        },
    });

    new Chart(document.getElementById('chartSAC'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Abertos', data: DATA.sac?.open || [] },
                { label: 'Respondidos', data: DATA.sac?.answered || [] },
                { label: 'Fechados', data: DATA.sac?.closed || [] },
            ],
        },
        options: {
            ...baseOpts,
            scales: { y: { beginAtZero: true } },
        },
    });

    new Chart(document.getElementById('chartTopProducts'), {
        type: 'bar',
        data: {
            labels: DATA.topProducts?.labels || [],
            datasets: [
                { label: 'Quantidade', data: DATA.topProducts?.qty || [] },
                { label: 'Receita (R$)', data: DATA.topProducts?.revenue || [] },
            ],
        },
        options: {
            ...baseOpts,
            indexAxis: 'y',
            scales: { x: { beginAtZero: true } },
            plugins: {
                ...baseOpts.plugins,
                tooltip: {
                    callbacks: {
                        label: (ctx) =>
                            ctx.dataset.label.includes('Receita')
                                ? `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.x)}`
                                : `${ctx.dataset.label}: ${fmtInt(ctx.parsed.x)}`,
                    },
                },
            },
        },
    });

    new Chart(document.getElementById('chartTopCustomers'), {
        type: 'bar',
        data: {
            labels: DATA.topCustomers?.labels || [],
            datasets: [
                { label: 'Receita (R$)', data: DATA.topCustomers?.revenue || [] },
                { label: '# Pedidos', data: DATA.topCustomers?.orders_count || [] },
            ],
        },
        options: {
            ...baseOpts,
            indexAxis: 'y',
            scales: { x: { beginAtZero: true } },
            plugins: {
                ...baseOpts.plugins,
                tooltip: {
                    callbacks: {
                        label: (ctx) =>
                            ctx.dataset.label.includes('Receita')
                                ? `${ctx.dataset.label}: ${fmtBRL(ctx.parsed.x)}`
                                : `${ctx.dataset.label}: ${fmtInt(ctx.parsed.x)}`,
                    },
                },
            },
        },
    });

    new Chart(document.getElementById('chartCustomers'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Cadastrados', data: DATA.customers?.registered || [] },
                { label: 'Compraram', data: DATA.customers?.buyers || [] },
                { label: 'Abandonados', data: DATA.customers?.abandoned || [] },
            ],
        },
        options: {
            ...baseOpts,
            scales: { y: { beginAtZero: true } },
        },
    });
}
