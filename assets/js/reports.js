(() => {
    const apiUrl = '../api/reports.php';
    const filterForm = document.getElementById('report-filters');
    const reportError = document.getElementById('report-error');
    const tableHead = document.getElementById('report-table-head');
    const tableBody = document.getElementById('report-table-body');
    const tableFoot = document.getElementById('report-table-foot');
    const currency = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2
    });
    const numberFormat = new Intl.NumberFormat('en-PH');

    let reportData = null;
    let barChart = null;
    let lineChart = null;
    let requestSequence = 0;

    async function request(url) {
        const response = await fetch(url, { cache: 'no-store' });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || 'Could not load sales reports.');
        }
        return result;
    }

    function setError(message) {
        reportError.textContent = message;
        reportError.hidden = message === '';
    }

    function appendCell(row, value, className = '') {
        const cell = document.createElement('td');
        if (className) {
            cell.className = className;
        }
        cell.textContent = value;
        row.appendChild(cell);
        return cell;
    }

    function renderTable(data) {
        const columns = [
            { key: 'label', label: data.report.period_label },
            { key: 'transactions', label: 'Transactions' },
            { key: 'units_sold', label: 'Units sold' },
            { key: 'total_revenue', label: 'Revenue (PHP)' }
        ];
        tableHead.replaceChildren();
        tableBody.replaceChildren();
        tableFoot.replaceChildren();

        columns.forEach((column) => {
            const cell = document.createElement('th');
            cell.scope = 'col';
            cell.textContent = column.label;
            tableHead.appendChild(cell);
        });

        if (data.rows.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'report-table-state';
            cell.colSpan = columns.length;
            cell.textContent = 'No sales were found for the selected filters.';
            row.appendChild(cell);
            tableBody.appendChild(row);
        } else {
            data.rows.forEach((item) => {
                const row = document.createElement('tr');
                appendCell(row, item.label, 'report-row-label');
                appendCell(row, numberFormat.format(item.transactions), 'report-numeric');
                appendCell(row, numberFormat.format(item.units_sold), 'report-numeric');
                appendCell(row, currency.format(Number(item.total_revenue)), 'report-money');
                tableBody.appendChild(row);
            });
        }

        const totalRow = document.createElement('tr');
        totalRow.className = 'report-total-row';
        appendCell(totalRow, 'Total');
        appendCell(totalRow, numberFormat.format(data.kpis.total_transactions), 'report-numeric');
        appendCell(totalRow, numberFormat.format(data.kpis.units_sold), 'report-numeric');
        appendCell(totalRow, currency.format(Number(data.kpis.total_revenue)), 'report-money');
        tableFoot.appendChild(totalRow);
    }

    function renderCharts(data) {
        if (barChart) {
            barChart.destroy();
        }
        if (lineChart) {
            lineChart.destroy();
        }

        const chartUnavailable = document.getElementById('chart-unavailable');
        if (typeof Chart === 'undefined') {
            chartUnavailable.hidden = false;
            return;
        }
        chartUnavailable.hidden = true;

        document.getElementById('bar-chart-title').textContent = `${data.report.title} revenue`;
        document.getElementById('bar-chart-note').textContent = data.report.is_top_twenty_chart
            ? 'Top 20 by revenue'
            : 'Philippine peso';

        const trendUnit = data.report.key === 'daily'
            ? 'day'
            : data.report.key === 'yearly'
                ? 'year'
                : 'month';
        document.getElementById('line-chart-title').textContent = `${trendUnit[0].toUpperCase()}${trendUnit.slice(1)} revenue trend`;

        const tooltipOptions = {
            callbacks: {
                label: (context) => ` Revenue: ${currency.format(context.parsed.y)}`
            }
        };
        const chartOptions = () => ({
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: tooltipOptions
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => currency.format(value)
                    },
                    grid: { color: '#edf0f5' }
                },
                x: { grid: { display: false } }
            }
        });

        barChart = new Chart(document.getElementById('report-bar-chart'), {
            type: 'bar',
            data: {
                labels: data.charts.by_report.labels,
                datasets: [{
                    label: 'Revenue',
                    data: data.charts.by_report.values,
                    backgroundColor: 'rgba(73, 104, 232, .78)',
                    borderRadius: 5,
                    maxBarThickness: 42
                }]
            },
            options: chartOptions()
        });

        lineChart = new Chart(document.getElementById('report-line-chart'), {
            type: 'line',
            data: {
                labels: data.charts.revenue_trend.labels,
                datasets: [{
                    label: 'Revenue',
                    data: data.charts.revenue_trend.values,
                    borderColor: '#24a77a',
                    backgroundColor: 'rgba(36, 167, 122, .12)',
                    pointBackgroundColor: '#24a77a',
                    pointRadius: data.charts.revenue_trend.labels.length > 50 ? 0 : 3,
                    pointHoverRadius: 5,
                    borderWidth: 2,
                    fill: true,
                    tension: .28
                }]
            },
            options: chartOptions()
        });
    }

    function currentPeriodCaption() {
        const year = document.getElementById('report-year').value;
        const fromDate = document.getElementById('report-from').value;
        const toDate = document.getElementById('report-to').value;
        const parts = [year === 'all' ? 'All years' : year];
        if (fromDate) {
            parts.push(`from ${fromDate}`);
        }
        if (toDate) {
            parts.push(`through ${toDate}`);
        }
        return parts.join(' · ');
    }

    function renderReport(data) {
        reportData = data;
        document.getElementById('report-period-title').textContent = data.report.title;
        document.getElementById('report-period-caption').textContent = currentPeriodCaption();
        document.getElementById('report-row-count').textContent =
            `${numberFormat.format(data.rows.length)} rows`;
        document.getElementById('report-revenue').textContent =
            currency.format(Number(data.kpis.total_revenue));
        document.getElementById('report-transactions').textContent =
            numberFormat.format(data.kpis.total_transactions);
        document.getElementById('report-units').textContent =
            numberFormat.format(data.kpis.units_sold);
        document.getElementById('report-table-title').textContent = data.report.title;
        renderTable(data);
        renderCharts(data);
        document.getElementById('export-csv').disabled = false;
        document.getElementById('print-report').disabled = false;
    }

    async function loadReport() {
        const sequence = ++requestSequence;
        const params = new URLSearchParams({
            report: document.getElementById('report-type').value,
            year: document.getElementById('report-year').value,
            from_date: document.getElementById('report-from').value,
            to_date: document.getElementById('report-to').value
        });
        const submitButton = filterForm.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Loading...';
        setError('');

        try {
            const data = await request(`${apiUrl}?${params.toString()}`);
            if (sequence !== requestSequence) {
                return;
            }
            renderReport(data);
        } catch (error) {
            if (sequence !== requestSequence) {
                return;
            }
            reportData = null;
            setError(error.message || 'Could not load sales reports.');
            document.getElementById('export-csv').disabled = true;
            document.getElementById('print-report').disabled = true;
            tableBody.replaceChildren();
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'report-table-state';
            cell.colSpan = 4;
            cell.textContent = 'Report data could not be loaded.';
            row.appendChild(cell);
            tableBody.appendChild(row);
        } finally {
            if (sequence === requestSequence) {
                submitButton.disabled = false;
                submitButton.textContent = 'Run report';
            }
        }
    }

    function csvCell(value) {
        let text = String(value ?? '');
        if (/^[=+\-@]/.test(text)) {
            text = `'${text}`;
        }
        return `"${text.replace(/"/g, '""')}"`;
    }

    function exportCsv() {
        if (!reportData) {
            return;
        }

        const headers = [
            reportData.report.period_label,
            'Transactions',
            'Units sold',
            'Revenue (PHP)'
        ];
        const lines = [
            [reportData.report.title],
            [currentPeriodCaption()],
            [],
            headers,
            ...reportData.rows.map((row) => [
                row.label,
                row.transactions,
                row.units_sold,
                row.total_revenue
            ]),
            [
                'Total',
                reportData.kpis.total_transactions,
                reportData.kpis.units_sold,
                reportData.kpis.total_revenue
            ]
        ];
        const csv = '\uFEFF' + lines.map((line) => line.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = `sales-${reportData.report.key}-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadReport();
    });
    document.getElementById('reset-filters').addEventListener('click', () => {
        filterForm.reset();
        loadReport();
    });
    document.getElementById('export-csv').addEventListener('click', exportCsv);
    document.getElementById('print-report').addEventListener('click', () => window.print());

    loadReport();
})();
