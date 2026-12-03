<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
app_require_roles(['admin', 'manager']);

$user = $_SESSION['user'];
$safeName = htmlspecialchars($user['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Dashboard';
$pageHeading = 'Dashboard';
$pageBreadcrumb = 'Overview';
$pageClass = 'dashboard-home';
$assetRoot = '';
$activePage = 'dashboard';
$extraStyles = ['assets/css/dashboard.css'];
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
    'assets/js/dashboard.js',
];
$topbarControl = '<label class="year-filter" for="year-filter">'
    . '<span>Sales period</span><select id="year-filter" name="year">'
    . '<option value="all">All years</option>'
    . '<option value="2022">2022</option><option value="2023">2023</option>'
    . '<option value="2024">2024</option><option value="2025">2025</option>'
    . '<option value="2026">2026</option></select></label>';
?>
<?php require __DIR__ . '/includes/header.php'; ?>

            <section id="overview" class="dashboard-content">
                <div class="welcome-row">
                    <div>
                        <p class="eyebrow">SALES OVERVIEW</p>
                        <h2>Welcome back, <?= $safeName ?></h2>
                        <p class="subheading">Here is what is happening across your business.</p>
                    </div>
                    <div class="data-status"><span class="status-dot"></span><span id="data-status">Loading database figures...</span></div>
                </div>

                <div class="kpi-grid" aria-live="polite">
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-blue">₱</div>
                        <p class="kpi-label">Total Sales Revenue</p>
                        <p class="kpi-value" id="kpi-revenue">—</p>
                        <p class="kpi-footnote">For <span class="selected-period">all years</span></p>
                    </article>
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-violet">↗</div>
                        <p class="kpi-label">Total Transactions</p>
                        <p class="kpi-value" id="kpi-transactions">—</p>
                        <p class="kpi-footnote">Recorded sales transactions</p>
                    </article>
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-green">▤</div>
                        <p class="kpi-label">Total Units Sold</p>
                        <p class="kpi-value" id="kpi-units">—</p>
                        <p class="kpi-footnote">Items sold in selected period</p>
                    </article>
                    <article class="kpi-card">
                        <div class="kpi-icon kpi-icon-orange">□</div>
                        <p class="kpi-label">Total Products</p>
                        <p class="kpi-value" id="kpi-products">—</p>
                        <p class="kpi-footnote">Products in your catalogue</p>
                    </article>
                </div>

                <div id="dashboard-error" class="dashboard-error" role="alert" hidden></div>

                <div class="charts-grid">
                    <article id="yearly-sales" class="chart-card chart-card-wide">
                        <div class="chart-heading">
                            <div><p class="chart-kicker">REVENUE TREND</p><h3>Yearly sales</h3></div>
                            <span class="chart-caption">2022–2026 · Philippine peso</span>
                        </div>
                        <div class="chart-wrap chart-wrap-tall"><canvas id="yearly-chart" aria-label="Yearly sales revenue from 2022 to 2026"></canvas></div>
                    </article>

                    <article id="monthly-sales" class="chart-card chart-card-wide">
                        <div class="chart-heading">
                            <div><p class="chart-kicker">MONTHLY TREND</p><h3>Monthly sales</h3></div>
                            <span class="chart-caption">Revenue by month · selected period</span>
                        </div>
                        <div class="chart-wrap"><canvas id="monthly-chart" aria-label="Monthly sales revenue"></canvas></div>
                    </article>

                    <article id="category-sales" class="chart-card">
                        <div class="chart-heading"><div><p class="chart-kicker">PRODUCT MIX</p><h3>Sales by category</h3></div></div>
                        <div class="chart-wrap"><canvas id="category-chart" aria-label="Sales revenue by category"></canvas></div>
                    </article>

                    <article id="brand-sales" class="chart-card">
                        <div class="chart-heading"><div><p class="chart-kicker">PRODUCT MIX</p><h3>Sales by brand</h3></div></div>
                        <div class="chart-wrap"><canvas id="brand-chart" aria-label="Sales revenue by brand"></canvas></div>
                    </article>

                    <article id="branch-sales" class="chart-card">
                        <div class="chart-heading"><div><p class="chart-kicker">LOCATION PERFORMANCE</p><h3>Branch performance</h3></div></div>
                        <div class="chart-wrap"><canvas id="branch-chart" aria-label="Sales revenue by branch"></canvas></div>
                    </article>

                    <article id="salesperson-sales" class="chart-card">
                        <div class="chart-heading"><div><p class="chart-kicker">TEAM PERFORMANCE</p><h3>Top five salespersons</h3></div></div>
                        <div class="chart-wrap"><canvas id="salesperson-chart" aria-label="Top five salespersons by sales revenue"></canvas></div>
                    </article>

                    <article id="payment-sales" class="chart-card chart-card-wide">
                        <div class="chart-heading">
                            <div><p class="chart-kicker">PAYMENT BREAKDOWN</p><h3>Sales by payment method</h3></div>
                        </div>
                        <div class="chart-wrap chart-wrap-short"><canvas id="payment-chart" aria-label="Sales revenue by payment method"></canvas></div>
                    </article>
                </div>

                <section class="recent-card" aria-labelledby="recent-transactions-title">
                    <div class="recent-heading">
                        <div><p class="chart-kicker">LATEST ACTIVITY</p><h3 id="recent-transactions-title">Recent transactions</h3></div>
                        <a class="recent-link" href="pages/sales.php#history-title">View all sales <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                    <div class="recent-table-scroll">
                        <table class="recent-table">
                            <thead><tr><th scope="col">Transaction</th><th scope="col">Product</th><th scope="col">Date</th><th scope="col">Units</th><th scope="col">Total</th></tr></thead>
                            <tbody id="recent-transactions-body"><tr><td colspan="5" class="recent-state">Loading recent transactions...</td></tr></tbody>
                        </table>
                    </div>
                </section>

                <footer class="dashboard-footer">Computer Sales Management System <span>·</span> Figures retrieved from your database</footer>
            </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
