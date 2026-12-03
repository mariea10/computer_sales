(() => {
    const yearFilter = document.getElementById('year-filter');
    const errorBox = document.getElementById('dashboard-error');
    const statusText = document.getElementById('data-status');
    const currency = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2
    });
    const number = new Intl.NumberFormat('en-PH');
    const charts = {};
    const palette = ['#7c3aed', '#ec4899', '#26a780', '#f2a64a', '#e87583', '#49a5bd', '#9d8bd0', '#ce78a9'];

    function peso(value) {
        return currency.format(Number(value) || 0);
    }

    function setChartStatus(canvasId, text) {
        const canvas = document.getElementById(canvasId);
        const container = canvas.parentElement;
        let emptyState = container.querySelector('.chart-empty');

        if (!emptyState) {
            emptyState = document.createElement('p');
            emptyState.className = 'chart-empty';
            container.appendChild(emptyState);
        }

        emptyState.textContent = text;
        canvas.hidden = true;
    }

    function drawChart(id, chart, type, horizontal) {
        const canvas = document.getElementById(id);
        const hasData = chart.labels.length > 0 && chart.values.some((value) => Number(value) > 0);

        if (!hasData) {
            setChartStatus(id, 'No sales data for this period.');
            return;
        }

        canvas.hidden = false;
        const context = canvas.getContext('2d');
        const isCircular = type === 'doughnut';
        const isLine = type === 'line';
        const dataset = {
            data: chart.values,
            backgroundColor: isCircular ? palette : (isLine ? 'rgba(124, 58, 237, .12)' : palette[0]),
            borderColor: isCircular ? '#ffffff' : palette[0],
            borderWidth: isCircular ? 3 : (isLine ? 3 : 0),
            borderRadius: isCircular || isLine ? 0 : 7,
            maxBarThickness: horizontal ? 30 : 42
        };
        if (isLine) {
            dataset.fill = true;
            dataset.tension = 0.35;
            dataset.pointRadius = 3;
            dataset.pointHoverRadius = 5;
        }

        charts[id] = new Chart(context, {
            type,
            data: {
                labels: chart.labels,
                datasets: [{
                    ...dataset,
                    label: 'Sales revenue'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: horizontal ? 'y' : 'x',
                cutout: isCircular ? '68%' : undefined,
                plugins: {
                    legend: {
                        display: isCircular,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            color: '#66738b',
                            font: { family: 'Inter', size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const label = context.label ? `${context.label}: ` : '';
                                const parsed = context.parsed;
                                const value = typeof parsed === 'number'
                                    ? parsed
                                    : (context.chart.options.indexAxis === 'y' ? parsed.x : parsed.y);
                                return `${label}${peso(value)}`;
                            }
                        }
                    }
                },
                scales: isCircular ? {} : horizontal ? {
                    x: {
                        beginAtZero: true,
                        grid: { color: '#edf0f5' },
                        ticks: {
                            color: '#8792a5',
                            callback(value) {
                                return `₱${number.format(value)}`;
                            }
                        },
                        border: { display: false }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#66738b', font: { family: 'Inter', size: 11 } },
                        border: { display: false }
                    }
                } : {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#66738b', font: { family: 'Inter', size: 11 } },
                        border: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#edf0f5' },
                        ticks: {
                            color: '#8792a5',
                            callback(value) {
                                return `₱${number.format(value)}`;
                            }
                        },
                        border: { display: false }
                    }
                }
            }
        });
    }

    function render(data) {
        document.getElementById('kpi-revenue').textContent = peso(data.kpis.totalSalesRevenue);
        document.getElementById('kpi-transactions').textContent = number.format(data.kpis.totalTransactions);
        document.getElementById('kpi-units').textContent = number.format(data.kpis.totalUnitsSold);
        document.getElementById('kpi-products').textContent = number.format(data.kpis.totalProducts);

        const selectedPeriod = data.selectedYear === 'all' ? 'all years' : data.selectedYear;
        document.querySelectorAll('.selected-period').forEach((element) => {
            element.textContent = selectedPeriod;
        });

        Object.values(charts).forEach((chart) => chart.destroy());
        Object.keys(charts).forEach((key) => delete charts[key]);
        document.querySelectorAll('.chart-empty').forEach((element) => element.remove());
        document.querySelectorAll('.chart-wrap canvas').forEach((canvas) => {
            canvas.hidden = false;
        });

        if (typeof Chart === 'undefined') {
            throw new Error('Chart.js could not be loaded. Check your internet connection and refresh the page.');
        }

        drawChart('yearly-chart', data.charts.yearlySales, 'bar', false);
        drawChart('monthly-chart', data.charts.monthlySales, 'line', false);
        drawChart('category-chart', data.charts.categories, 'doughnut', false);
        drawChart('brand-chart', data.charts.brands, 'doughnut', false);
        drawChart('branch-chart', data.charts.branches, 'bar', true);
        drawChart('salesperson-chart', data.charts.salespersons, 'bar', true);
        drawChart('payment-chart', data.charts.paymentMethods, 'doughnut', false);
        renderRecentTransactions(data.recentTransactions);
        statusText.textContent = `Database figures loaded · ${selectedPeriod}`;
        errorBox.hidden = true;
    }

    function renderRecentTransactions(transactions) {
        const tableBody = document.getElementById('recent-transactions-body');
        tableBody.replaceChildren();

        if (!Array.isArray(transactions) || transactions.length === 0) {
            const row = tableBody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = 5;
            cell.className = 'recent-state';
            cell.textContent = 'No transactions for this period.';
            return;
        }

        transactions.forEach((transaction) => {
            const row = tableBody.insertRow();
            const transactionCell = row.insertCell();
            const transactionLink = document.createElement('a');
            transactionLink.className = 'recent-transaction-link';
            transactionLink.href = `pages/receipt.php?id=${encodeURIComponent(transaction.sale_id)}`;
            transactionLink.textContent = transaction.transaction_id;
            transactionCell.appendChild(transactionLink);

            const productCell = row.insertCell();
            productCell.textContent = transaction.product_name;
            const dateCell = row.insertCell();
            dateCell.textContent = transaction.sale_date;
            const quantityCell = row.insertCell();
            quantityCell.textContent = number.format(transaction.quantity);
            const totalCell = row.insertCell();
            totalCell.className = 'recent-total';
            totalCell.textContent = peso(transaction.total_amount);
        });
    }

    async function loadDashboard() {
        yearFilter.disabled = true;
        statusText.textContent = 'Loading database figures...';
        errorBox.hidden = true;

        try {
            const params = new URLSearchParams({ year: yearFilter.value });
            const response = await fetch(`api/dashboard.php?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.error || 'Could not load dashboard data.');
            }

            render(data);
        } catch (error) {
            errorBox.textContent = error.message || 'Could not load dashboard data.';
            errorBox.hidden = false;
            statusText.textContent = 'Data unavailable';
        } finally {
            yearFilter.disabled = false;
        }
    }

    yearFilter.addEventListener('change', loadDashboard);

    loadDashboard();
})();
