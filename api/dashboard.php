<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function dashboard_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    dashboard_respond(405, ['error' => 'Method not allowed.']);
}

if (!app_is_authenticated()) {
    dashboard_respond(401, ['error' => 'Please sign in to view dashboard data.']);
}
if (!app_user_has_role(['admin', 'manager'])) {
    dashboard_respond(403, ['error' => 'Your account does not have permission to view dashboard data.']);
}

$year = $_GET['year'] ?? 'all';
if (!is_string($year) || !in_array($year, ['all', '2022', '2023', '2024', '2025', '2026'], true)) {
    dashboard_respond(422, ['error' => 'Choose a year between 2022 and 2026, or select all years.']);
}

function dashboard_fetch_all(PDO $pdo, string $sql, array $parameters): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function dashboard_chart_data(array $rows): array
{
    return [
        'labels' => array_map(static fn (array $row): string => (string) $row['label'], $rows),
        'values' => array_map(static fn (array $row): float => round((float) $row['value'], 2), $rows),
    ];
}

$periodClause = '';
$periodParameters = [];
if ($year !== 'all') {
    $periodClause = ' WHERE s.sale_date >= :start_date AND s.sale_date < :end_date';
    $periodParameters = [
        'start_date' => $year . '-01-01',
        'end_date' => ((int) $year + 1) . '-01-01',
    ];
}

try {
    $pdo = require __DIR__ . '/../config/database.php';

    $kpiRows = dashboard_fetch_all(
        $pdo,
        'SELECT
            COALESCE(SUM(s.total_amount), 0) AS total_revenue,
            COUNT(DISTINCT s.transaction_id) AS total_transactions,
            COALESCE(SUM(s.quantity), 0) AS total_units
         FROM sales s' . $periodClause,
        $periodParameters
    );

    $productStatement = $pdo->prepare('SELECT COUNT(*) FROM products');
    $productStatement->execute();

    $chartQueries = [
        'categories' => '
            SELECT c.category_name AS label, SUM(s.total_amount) AS value
            FROM sales s
            INNER JOIN products p ON p.product_id = s.product_id
            INNER JOIN categories c ON c.category_id = p.category_id' . $periodClause . '
            GROUP BY c.category_id, c.category_name
            ORDER BY value DESC',
        'brands' => '
            SELECT b.brand_name AS label, SUM(s.total_amount) AS value
            FROM sales s
            INNER JOIN products p ON p.product_id = s.product_id
            INNER JOIN brands b ON b.brand_id = p.brand_id' . $periodClause . '
            GROUP BY b.brand_id, b.brand_name
            ORDER BY value DESC',
        'branches' => '
            SELECT br.branch_name AS label, SUM(s.total_amount) AS value
            FROM sales s
            INNER JOIN branches br ON br.branch_id = s.branch_id' . $periodClause . '
            GROUP BY br.branch_id, br.branch_name
            ORDER BY value DESC',
        'salespersons' => '
            SELECT sp.salesperson_name AS label, SUM(s.total_amount) AS value
            FROM sales s
            INNER JOIN salespersons sp ON sp.salesperson_id = s.salesperson_id' . $periodClause . '
            GROUP BY sp.salesperson_id, sp.salesperson_name
            ORDER BY value DESC
            LIMIT 5',
        'paymentMethods' => '
            SELECT pm.method_name AS label, SUM(s.total_amount) AS value
            FROM sales s
            INNER JOIN payment_methods pm ON pm.payment_method_id = s.payment_method_id' . $periodClause . '
            GROUP BY pm.payment_method_id, pm.method_name
            ORDER BY value DESC',
    ];

    $charts = [];
    foreach ($chartQueries as $name => $sql) {
        $charts[$name] = dashboard_chart_data(
            dashboard_fetch_all($pdo, $sql, $periodParameters)
        );
    }

    $yearlyRows = dashboard_fetch_all(
        $pdo,
        'SELECT YEAR(sale_date) AS sales_year, SUM(total_amount) AS total_revenue
         FROM sales
         WHERE sale_date >= :start_date AND sale_date < :end_date
         GROUP BY YEAR(sale_date)
         ORDER BY sales_year',
        ['start_date' => '2022-01-01', 'end_date' => '2027-01-01']
    );
    $monthlyRows = dashboard_fetch_all(
        $pdo,
        'SELECT MONTH(s.sale_date) AS sales_month, SUM(s.total_amount) AS total_revenue
         FROM sales s' . $periodClause . '
         GROUP BY MONTH(s.sale_date)
         ORDER BY sales_month',
        $periodParameters
    );
    $recentTransactions = dashboard_fetch_all(
        $pdo,
        'SELECT s.sale_id, s.transaction_id, s.sale_date, p.product_name, s.quantity, s.total_amount
         FROM sales s
         INNER JOIN products p ON p.product_id = s.product_id' . $periodClause . '
         ORDER BY s.sale_date DESC, s.sale_id DESC
         LIMIT 5',
        $periodParameters
    );
} catch (PDOException | RuntimeException $exception) {
    error_log('Dashboard data query failed. Check the local database settings and dashboard schema.');
    dashboard_respond(500, ['error' => 'Dashboard data is temporarily unavailable.']);
}

$yearlyValues = array_fill_keys(range(2022, 2026), 0.0);
foreach ($yearlyRows as $row) {
    $salesYear = (int) $row['sales_year'];
    if (array_key_exists($salesYear, $yearlyValues)) {
        $yearlyValues[$salesYear] = round((float) $row['total_revenue'], 2);
    }
}

$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$monthlyValues = array_fill(1, 12, 0.0);
foreach ($monthlyRows as $row) {
    $salesMonth = (int) $row['sales_month'];
    if ($salesMonth >= 1 && $salesMonth <= 12) {
        $monthlyValues[$salesMonth] = round((float) $row['total_revenue'], 2);
    }
}
foreach ($recentTransactions as &$transaction) {
    $transaction['sale_id'] = (int) $transaction['sale_id'];
    $transaction['quantity'] = (int) $transaction['quantity'];
    $transaction['total_amount'] = number_format((float) $transaction['total_amount'], 2, '.', '');
}
unset($transaction);

$kpis = $kpiRows[0];
dashboard_respond(200, [
    'selectedYear' => $year,
    'kpis' => [
        'totalSalesRevenue' => number_format((float) $kpis['total_revenue'], 2, '.', ''),
        'totalTransactions' => (int) $kpis['total_transactions'],
        'totalUnitsSold' => (int) $kpis['total_units'],
        'totalProducts' => (int) $productStatement->fetchColumn(),
    ],
    'charts' => [
        'yearlySales' => [
            'labels' => array_map('strval', array_keys($yearlyValues)),
            'values' => array_values($yearlyValues),
        ],
        'monthlySales' => [
            'labels' => $monthNames,
            'values' => array_values($monthlyValues),
        ],
        'categories' => $charts['categories'],
        'brands' => $charts['brands'],
        'branches' => $charts['branches'],
        'salespersons' => $charts['salespersons'],
        'paymentMethods' => $charts['paymentMethods'],
    ],
    'recentTransactions' => $recentTransactions,
]);
