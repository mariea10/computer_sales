<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reports_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function reports_parse_date($value): ?string
{
    if ($value === '') {
        return null;
    }

    if (!is_string($value) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        reports_respond(422, ['error' => 'Enter valid dates for the report.']);
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === false ||
        ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
        $date->format('Y-m-d') !== $value
    ) {
        reports_respond(422, ['error' => 'Enter valid dates for the report.']);
    }

    return $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    reports_respond(405, ['error' => 'Method not allowed.']);
}

if (!app_is_authenticated()) {
    reports_respond(401, ['error' => 'Please sign in to view sales reports.']);
}
if (!app_user_has_role(['admin', 'manager'])) {
    reports_respond(403, ['error' => 'Your account does not have permission to view sales reports.']);
}

$reportKey = $_GET['report'] ?? 'yearly';
$year = $_GET['year'] ?? 'all';
$fromDate = reports_parse_date($_GET['from_date'] ?? '');
$toDate = reports_parse_date($_GET['to_date'] ?? '');

$reportDefinitions = [
    'daily' => [
        'title' => 'Daily sales',
        'label' => 'Date',
        'select' => "DATE_FORMAT(s.sale_date, '%Y-%m-%d')",
        'group' => "DATE_FORMAT(s.sale_date, '%Y-%m-%d')",
        'order' => 's.sale_date ASC',
        'from' => 'sales s',
        'time_report' => true,
        'trend_unit' => 'daily',
    ],
    'monthly' => [
        'title' => 'Monthly sales',
        'label' => 'Month',
        'select' => "DATE_FORMAT(s.sale_date, '%Y-%m')",
        'group' => "DATE_FORMAT(s.sale_date, '%Y-%m')",
        'order' => 'YEAR(s.sale_date) ASC, MONTH(s.sale_date) ASC',
        'from' => 'sales s',
        'time_report' => true,
        'trend_unit' => 'monthly',
    ],
    'yearly' => [
        'title' => 'Yearly sales',
        'label' => 'Year',
        'select' => 'YEAR(s.sale_date)',
        'group' => 'YEAR(s.sale_date)',
        'order' => 'YEAR(s.sale_date) ASC',
        'from' => 'sales s',
        'time_report' => true,
        'trend_unit' => 'yearly',
    ],
    'products' => [
        'title' => 'Product performance',
        'label' => 'Product',
        'select' => 'p.product_name',
        'group' => 'p.product_id, p.product_name',
        'order' => 'total_revenue DESC, p.product_name ASC',
        'from' => 'sales s INNER JOIN products p ON p.product_id = s.product_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
    'categories' => [
        'title' => 'Category sales',
        'label' => 'Category',
        'select' => 'c.category_name',
        'group' => 'c.category_id, c.category_name',
        'order' => 'total_revenue DESC, c.category_name ASC',
        'from' => 'sales s
            INNER JOIN products p ON p.product_id = s.product_id
            INNER JOIN categories c ON c.category_id = p.category_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
    'brands' => [
        'title' => 'Brand performance',
        'label' => 'Brand',
        'select' => 'b.brand_name',
        'group' => 'b.brand_id, b.brand_name',
        'order' => 'total_revenue DESC, b.brand_name ASC',
        'from' => 'sales s
            INNER JOIN products p ON p.product_id = s.product_id
            INNER JOIN brands b ON b.brand_id = p.brand_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
    'branches' => [
        'title' => 'Branch performance',
        'label' => 'Branch',
        'select' => 'br.branch_name',
        'group' => 'br.branch_id, br.branch_name',
        'order' => 'total_revenue DESC, br.branch_name ASC',
        'from' => 'sales s INNER JOIN branches br ON br.branch_id = s.branch_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
    'salespersons' => [
        'title' => 'Salesperson performance',
        'label' => 'Salesperson',
        'select' => 'sp.salesperson_name',
        'group' => 'sp.salesperson_id, sp.salesperson_name',
        'order' => 'total_revenue DESC, sp.salesperson_name ASC',
        'from' => 'sales s INNER JOIN salespersons sp ON sp.salesperson_id = s.salesperson_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
    'payment_methods' => [
        'title' => 'Payment method report',
        'label' => 'Payment method',
        'select' => 'pm.method_name',
        'group' => 'pm.payment_method_id, pm.method_name',
        'order' => 'total_revenue DESC, pm.method_name ASC',
        'from' => 'sales s INNER JOIN payment_methods pm ON pm.payment_method_id = s.payment_method_id',
        'time_report' => false,
        'trend_unit' => 'monthly',
    ],
];

if (!is_string($reportKey) || !isset($reportDefinitions[$reportKey])) {
    reports_respond(422, ['error' => 'Choose a supported sales report.']);
}
if (!is_string($year) || !in_array($year, ['all', '2022', '2023', '2024', '2025', '2026'], true)) {
    reports_respond(422, ['error' => 'Choose a year between 2022 and 2026, or select all years.']);
}
if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
    reports_respond(422, ['error' => 'The start date must not be after the end date.']);
}

$definition = $reportDefinitions[$reportKey];
$filters = [];
$parameters = [];
if ($year !== 'all') {
    $filters[] = 's.sale_date >= :year_start AND s.sale_date < :year_end';
    $parameters['year_start'] = $year . '-01-01';
    $parameters['year_end'] = ((int) $year + 1) . '-01-01';
}
if ($fromDate !== null) {
    $filters[] = 's.sale_date >= :from_date';
    $parameters['from_date'] = $fromDate;
}
if ($toDate !== null) {
    $filters[] = 's.sale_date <= :to_date';
    $parameters['to_date'] = $toDate;
}
$whereClause = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);

try {
    $pdo = require __DIR__ . '/../config/database.php';

    $kpiStatement = $pdo->prepare(
        'SELECT
            COALESCE(SUM(s.total_amount), 0) AS total_revenue,
            COUNT(DISTINCT s.transaction_id) AS total_transactions,
            COALESCE(SUM(s.quantity), 0) AS units_sold
         FROM sales s' . $whereClause
    );
    $kpiStatement->execute($parameters);
    $kpis = $kpiStatement->fetch();

    $rowsStatement = $pdo->prepare(
        'SELECT
            ' . $definition['select'] . ' AS label,
            COUNT(DISTINCT s.transaction_id) AS transactions,
            COALESCE(SUM(s.quantity), 0) AS units_sold,
            COALESCE(SUM(s.total_amount), 0) AS total_revenue
         FROM ' . $definition['from'] . $whereClause . '
         GROUP BY ' . $definition['group'] . '
         ORDER BY ' . $definition['order']
    );
    $rowsStatement->execute($parameters);
    $rows = $rowsStatement->fetchAll();

    $trendExpression = match ($definition['trend_unit']) {
        'daily' => "DATE_FORMAT(s.sale_date, '%Y-%m-%d')",
        'yearly' => 'YEAR(s.sale_date)',
        default => "DATE_FORMAT(s.sale_date, '%Y-%m')",
    };
    $trendStatement = $pdo->prepare(
        'SELECT ' . $trendExpression . ' AS label,
                COALESCE(SUM(s.total_amount), 0) AS total_revenue
         FROM sales s' . $whereClause . '
         GROUP BY ' . $trendExpression . '
         ORDER BY ' . $trendExpression . ' ASC'
    );
    $trendStatement->execute($parameters);
    $trendRows = $trendStatement->fetchAll();
} catch (PDOException | RuntimeException $exception) {
    error_log('Sales report query failed. Check local database settings and report schema.');
    reports_respond(500, ['error' => 'Sales report data is temporarily unavailable.']);
}

foreach ($rows as &$row) {
    $row['label'] = (string) $row['label'];
    $row['transactions'] = (int) $row['transactions'];
    $row['units_sold'] = (int) $row['units_sold'];
    $row['total_revenue'] = (string) $row['total_revenue'];
}
unset($row);

$chartRows = $definition['time_report'] ? $rows : array_slice($rows, 0, 20);
$chartTrend = [
    'labels' => [],
    'values' => [],
];
foreach ($trendRows as $row) {
    $chartTrend['labels'][] = (string) $row['label'];
    $chartTrend['values'][] = round((float) $row['total_revenue'], 2);
}

reports_respond(200, [
    'report' => [
        'key' => $reportKey,
        'title' => $definition['title'],
        'period_label' => $definition['label'],
        'is_top_twenty_chart' => !$definition['time_report'] && count($rows) > 20,
    ],
    'filters' => [
        'year' => $year,
        'from_date' => $fromDate,
        'to_date' => $toDate,
    ],
    'kpis' => [
        'total_revenue' => (string) $kpis['total_revenue'],
        'total_transactions' => (int) $kpis['total_transactions'],
        'units_sold' => (int) $kpis['units_sold'],
    ],
    'rows' => $rows,
    'charts' => [
        'by_report' => [
            'labels' => array_map(static fn (array $row): string => $row['label'], $chartRows),
            'values' => array_map(static fn (array $row): float => round((float) $row['total_revenue'], 2), $chartRows),
        ],
        'revenue_trend' => $chartTrend,
    ],
]);
