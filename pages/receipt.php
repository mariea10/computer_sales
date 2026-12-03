<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin', 'manager', 'staff']);

function receipt_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function receipt_currency(string $amount): string
{
    if (!preg_match('/\A([0-9]+)\.([0-9]{2})\z/', $amount, $parts)) {
        return '₱0.00';
    }

    return '₱' . number_format((int) $parts[1], 0, '.', ',') . '.' . $parts[2];
}

$saleIdValue = $_GET['id'] ?? '';
$saleId = is_string($saleIdValue) && preg_match('/\A[1-9][0-9]{0,18}\z/', $saleIdValue)
    ? filter_var($saleIdValue, FILTER_VALIDATE_INT)
    : false;
$sale = false;

if ($saleId !== false) {
    try {
        $pdo = require __DIR__ . '/../config/database.php';
        $statement = $pdo->prepare(
            'SELECT
                s.transaction_id,
                s.sale_date,
                s.created_at,
                p.product_name,
                s.quantity,
                s.unit_price,
                s.total_amount,
                pm.method_name AS payment_method,
                b.branch_name,
                sp.salesperson_name
             FROM sales s
             INNER JOIN products p ON p.product_id = s.product_id
             INNER JOIN payment_methods pm ON pm.payment_method_id = s.payment_method_id
             INNER JOIN branches b ON b.branch_id = s.branch_id
             INNER JOIN salespersons sp ON sp.salesperson_id = s.salesperson_id
             WHERE s.sale_id = :sale_id
             LIMIT 1'
        );
        $statement->execute(['sale_id' => $saleId]);
        $sale = $statement->fetch();
    } catch (PDOException | RuntimeException $exception) {
        error_log('Receipt lookup failed. Check local database settings.');
        http_response_code(503);
    }
}

if ($sale === false && http_response_code() !== 503) {
    http_response_code(404);
}

$user = $_SESSION['user'];
$pageTitle = $sale ? 'Receipt ' . $sale['transaction_id'] : 'Receipt unavailable';
$pageHeading = 'Sale receipt';
$pageBreadcrumb = 'Sales / Receipt';
$pageClass = 'receipt-page';
$assetRoot = '../';
$activePage = 'sales-history';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/receipt.css'];
$pageScripts = ['../assets/js/receipt.js'];
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
            <section class="receipt-content">
                <?php if ($sale): ?>
                    <article class="receipt-paper">
                        <div class="receipt-brand">
                            <span class="receipt-mark">CS</span>
                            <div><strong>Computer Sales</strong><small>Sales receipt</small></div>
                        </div>
                        <div class="receipt-status"><span class="status-dot"></span> COMPLETED</div>
                        <div class="receipt-transaction">
                            <span>Transaction ID</span>
                            <strong><?= receipt_escape($sale['transaction_id']) ?></strong>
                            <span>Sale date</span>
                            <strong><?= receipt_escape($sale['sale_date']) ?></strong>
                        </div>
                        <div class="receipt-rule"></div>
                        <div class="receipt-item">
                            <div><strong><?= receipt_escape($sale['product_name']) ?></strong><span><?= (int) $sale['quantity'] ?> × <?= receipt_currency((string) $sale['unit_price']) ?></span></div>
                            <strong><?= receipt_currency((string) $sale['total_amount']) ?></strong>
                        </div>
                        <div class="receipt-rule"></div>
                        <div class="receipt-total"><span>Total paid</span><strong><?= receipt_currency((string) $sale['total_amount']) ?></strong></div>
                        <dl class="receipt-details">
                            <div><dt>Payment method</dt><dd><?= receipt_escape($sale['payment_method']) ?></dd></div>
                            <div><dt>Branch</dt><dd><?= receipt_escape($sale['branch_name']) ?></dd></div>
                            <div><dt>Salesperson</dt><dd><?= receipt_escape($sale['salesperson_name']) ?></dd></div>
                            <div><dt>Recorded at</dt><dd><?= receipt_escape($sale['created_at']) ?></dd></div>
                        </dl>
                        <p class="receipt-thanks">Thank you for your purchase.</p>
                        <div class="receipt-actions">
                            <a class="receipt-secondary" href="sales.php">Back to sales</a>
                            <button class="receipt-primary" id="print-receipt" type="button">Print receipt</button>
                        </div>
                    </article>
                <?php else: ?>
                    <section class="receipt-missing">
                        <p class="eyebrow">SALES</p>
                        <h2>Receipt unavailable</h2>
                        <p><?= http_response_code() === 503 ? 'Sales data is temporarily unavailable. Please try again later.' : 'The requested transaction could not be found.' ?></p>
                        <a class="receipt-primary" href="sales.php">Return to sales</a>
                    </section>
                <?php endif; ?>
            </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
