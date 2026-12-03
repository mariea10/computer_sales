<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin', 'manager']);

$user = $_SESSION['user'];
$pageTitle = 'Sales Reports';
$pageHeading = 'Sales reports';
$pageBreadcrumb = 'Analytics';
$pageClass = 'reports-page';
$assetRoot = '../';
$activePage = 'reports';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/reports.css'];
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
    '../assets/js/reports.js',
];
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
            <div id="form-message" class="reports-logout-message" role="alert" aria-live="polite" hidden></div>

            <section class="reports-content">
                <div class="reports-heading">
                    <div>
                        <p class="eyebrow">BUSINESS ANALYTICS</p>
                        <h2>Sales reports</h2>
                        <p class="subheading">Explore sales trends and performance using your recorded transactions.</p>
                    </div>
                    <div class="report-actions">
                        <button id="export-csv" class="report-secondary" type="button" disabled>Export CSV</button>
                        <button id="print-report" class="report-primary" type="button" disabled>Print report</button>
                    </div>
                </div>

                <div id="report-error" class="report-error" role="alert" aria-live="polite" hidden></div>

                <form id="report-filters" class="report-filters">
                    <label class="report-filter report-filter-wide" for="report-type">
                        <span>Report</span>
                        <select id="report-type" name="report">
                            <option value="yearly">Yearly sales</option>
                            <option value="monthly">Monthly sales</option>
                            <option value="daily">Daily sales</option>
                            <option value="products">Product performance</option>
                            <option value="categories">Category sales</option>
                            <option value="brands">Brand performance</option>
                            <option value="branches">Branch performance</option>
                            <option value="salespersons">Salesperson performance</option>
                            <option value="payment_methods">Payment method report</option>
                        </select>
                    </label>
                    <label class="report-filter" for="report-year">
                        <span>Year</span>
                        <select id="report-year" name="year">
                            <option value="all">All years</option>
                            <option value="2022">2022</option>
                            <option value="2023">2023</option>
                            <option value="2024">2024</option>
                            <option value="2025">2025</option>
                            <option value="2026">2026</option>
                        </select>
                    </label>
                    <label class="report-filter" for="report-from">
                        <span>From date</span>
                        <input id="report-from" name="from_date" type="date">
                    </label>
                    <label class="report-filter" for="report-to">
                        <span>To date</span>
                        <input id="report-to" name="to_date" type="date">
                    </label>
                    <div class="report-filter-actions">
                        <button class="report-primary" type="submit">Run report</button>
                        <button id="reset-filters" class="report-reset" type="button">Reset</button>
                    </div>
                </form>

                <div class="report-period" aria-live="polite">
                    <div>
                        <p id="report-period-title" class="report-period-title">Yearly sales</p>
                        <p id="report-period-caption" class="report-period-caption">Loading database records...</p>
                    </div>
                    <span id="report-row-count" class="report-row-count">—</span>
                </div>

                <div class="report-kpis" aria-live="polite">
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-blue">₱</div>
                        <p class="kpi-label">Total revenue</p>
                        <p class="kpi-value" id="report-revenue">—</p>
                        <p class="kpi-footnote">For the selected period</p>
                    </article>
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-violet">↗</div>
                        <p class="kpi-label">Transactions</p>
                        <p class="kpi-value" id="report-transactions">—</p>
                        <p class="kpi-footnote">Distinct sales transactions</p>
                    </article>
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-green">▤</div>
                        <p class="kpi-label">Units sold</p>
                        <p class="kpi-value" id="report-units">—</p>
                        <p class="kpi-footnote">Units in recorded sales</p>
                    </article>
                </div>

                <div class="report-charts">
                    <article class="report-chart-card">
                        <div class="report-chart-heading">
                            <div><p class="chart-kicker">REVENUE BREAKDOWN</p><h3 id="bar-chart-title">Revenue by year</h3></div>
                            <span id="bar-chart-note" class="report-chart-note">Philippine peso</span>
                        </div>
                        <div class="report-chart-wrap"><canvas id="report-bar-chart" aria-label="Revenue breakdown bar chart"></canvas></div>
                    </article>
                    <article class="report-chart-card">
                        <div class="report-chart-heading">
                            <div><p class="chart-kicker">REVENUE TREND</p><h3 id="line-chart-title">Revenue trend</h3></div>
                            <span class="report-chart-note">Philippine peso</span>
                        </div>
                        <div class="report-chart-wrap"><canvas id="report-line-chart" aria-label="Revenue trend line chart"></canvas></div>
                    </article>
                </div>
                <p id="chart-unavailable" class="chart-unavailable" hidden>Charts could not load. The report table and CSV export are still available.</p>

                <section class="report-table-card" aria-labelledby="report-table-title">
                    <div class="report-table-heading">
                        <div><p class="chart-kicker">REPORT DETAILS</p><h3 id="report-table-title">Yearly sales</h3></div>
                        <span class="report-table-note">Revenue is calculated from recorded transactions.</span>
                    </div>
                    <div class="report-table-scroll">
                        <table class="report-table">
                            <thead><tr id="report-table-head"></tr></thead>
                            <tbody id="report-table-body">
                                <tr><td class="report-table-state">Loading report data...</td></tr>
                            </tbody>
                            <tfoot id="report-table-foot"></tfoot>
                        </table>
                    </div>
                </section>
                <footer class="dashboard-footer">Report data is retrieved from your existing database.</footer>
            </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
