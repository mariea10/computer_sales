<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

class SalesApiException extends RuntimeException
{
    public int $httpStatus;

    public function __construct(int $httpStatus, string $message)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

function sales_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function sales_parse_integer($value, int $minimum, int $maximum): ?int
{
    if (!is_int($value) && !is_string($value)) {
        return null;
    }

    $stringValue = (string) $value;
    if (!preg_match('/\A(?:0|[1-9][0-9]*)\z/', $stringValue)) {
        return null;
    }

    $integer = filter_var($stringValue, FILTER_VALIDATE_INT);
    if ($integer === false || $integer < $minimum || $integer > $maximum) {
        return null;
    }

    return $integer;
}

function sales_valid_date_filter($value, string $fieldName): ?string
{
    if ($value === '') {
        return null;
    }

    if (!is_string($value) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        sales_respond(422, ['error' => 'Enter valid dates for the sales history filter.']);
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        $date === false ||
        ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
        $date->format('Y-m-d') !== $value
    ) {
        sales_respond(422, ['error' => 'Enter valid dates for the sales history filter.']);
    }

    return $value;
}

function sales_fetch_all(PDO $pdo, string $sql, array $parameters = []): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

if (!app_is_authenticated()) {
    sales_respond(401, ['error' => 'Please sign in to manage sales.']);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    sales_respond(405, ['error' => 'Method not allowed.']);
}

if ($method === 'POST' && !app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    sales_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('Sales module database connection failed. Check local database settings.');
    sales_respond(503, ['error' => 'Sales data is temporarily unavailable.']);
}

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'history';
    if (!is_string($action)) {
        sales_respond(400, ['error' => 'Invalid sales action.']);
    }

    try {
        if ($action === 'options') {
            $products = sales_fetch_all(
                $pdo,
                'SELECT product_id, product_name, unit_price, stock_quantity
                 FROM products
                 WHERE is_active = 1
                 ORDER BY product_name'
            );
            $paymentMethods = sales_fetch_all(
                $pdo,
                'SELECT payment_method_id, method_name
                 FROM payment_methods
                 ORDER BY method_name'
            );
            $branches = sales_fetch_all(
                $pdo,
                'SELECT branch_id, branch_name
                 FROM branches
                 WHERE is_active = 1
                 ORDER BY branch_name'
            );
            $salespersons = sales_fetch_all(
                $pdo,
                'SELECT salesperson_id, salesperson_name, branch_id
                 FROM salespersons
                 WHERE is_active = 1
                 ORDER BY salesperson_name'
            );

            foreach ($products as &$product) {
                $product['product_id'] = (int) $product['product_id'];
                $product['stock_quantity'] = (int) $product['stock_quantity'];
            }
            unset($product);
            foreach ($branches as &$branch) {
                $branch['branch_id'] = (int) $branch['branch_id'];
            }
            unset($branch);
            foreach ($salespersons as &$salesperson) {
                $salesperson['salesperson_id'] = (int) $salesperson['salesperson_id'];
                $salesperson['branch_id'] = $salesperson['branch_id'] === null
                    ? null
                    : (int) $salesperson['branch_id'];
            }
            unset($salesperson);
            foreach ($paymentMethods as &$paymentMethod) {
                $paymentMethod['payment_method_id'] = (int) $paymentMethod['payment_method_id'];
            }
            unset($paymentMethod);

            sales_respond(200, [
                'products' => $products,
                'payment_methods' => $paymentMethods,
                'branches' => $branches,
                'salespersons' => $salespersons,
            ]);
        }

        if ($action !== 'history') {
            sales_respond(404, ['error' => 'Unknown sales action.']);
        }

        $transactionSearch = $_GET['transaction_id'] ?? '';
        $fromDate = sales_valid_date_filter($_GET['from_date'] ?? '', 'from_date');
        $toDate = sales_valid_date_filter($_GET['to_date'] ?? '', 'to_date');

        if (!is_string($transactionSearch) || strlen($transactionSearch) > 40) {
            sales_respond(422, ['error' => 'Transaction ID search must be 40 characters or fewer.']);
        }
        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            sales_respond(422, ['error' => 'The start date must not be after the end date.']);
        }

        $filters = [];
        $parameters = [];
        $transactionSearch = trim($transactionSearch);
        if ($transactionSearch !== '') {
            $filters[] = 's.transaction_id LIKE :transaction_id';
            $parameters['transaction_id'] = '%' . $transactionSearch . '%';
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
        $history = sales_fetch_all(
            $pdo,
            'SELECT
                s.sale_id,
                s.transaction_id,
                s.sale_date,
                p.product_name,
                s.quantity,
                s.unit_price,
                s.total_amount,
                pm.method_name AS payment_method,
                br.branch_name,
                sp.salesperson_name
             FROM sales s
             INNER JOIN products p ON p.product_id = s.product_id
             INNER JOIN payment_methods pm ON pm.payment_method_id = s.payment_method_id
             INNER JOIN branches br ON br.branch_id = s.branch_id
             INNER JOIN salespersons sp ON sp.salesperson_id = s.salesperson_id' .
            $whereClause .
            ' ORDER BY s.sale_date DESC, s.sale_id DESC
             LIMIT 300',
            $parameters
        );

        foreach ($history as &$sale) {
            $sale['sale_id'] = (int) $sale['sale_id'];
            $sale['quantity'] = (int) $sale['quantity'];
        }
        unset($sale);

        sales_respond(200, ['sales' => $history, 'count' => count($history)]);
    } catch (PDOException $exception) {
        error_log('Sales history query failed.');
        sales_respond(500, ['error' => 'Could not load sales history. Please try again.']);
    }
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    sales_respond(400, ['error' => 'Invalid request body.']);
}

if (($payload['action'] ?? '') !== 'checkout') {
    sales_respond(400, ['error' => 'Unknown sales action.']);
}

$productId = sales_parse_integer($payload['product_id'] ?? null, 1, 4294967295);
$quantity = sales_parse_integer($payload['quantity'] ?? null, 1, 2147483647);
$paymentMethodId = sales_parse_integer($payload['payment_method_id'] ?? null, 1, 4294967295);
$branchId = sales_parse_integer($payload['branch_id'] ?? null, 1, 4294967295);
$salespersonId = sales_parse_integer($payload['salesperson_id'] ?? null, 1, 4294967295);

if ($productId === null || $quantity === null || $paymentMethodId === null || $branchId === null || $salespersonId === null) {
    sales_respond(422, ['error' => 'Select a product, positive quantity, payment method, branch and salesperson.']);
}

$lockAcquired = false;
$responseStatus = 500;
$responsePayload = ['error' => 'Could not complete the sale. Please try again.'];

try {
    $pdo->beginTransaction();

    $productStatement = $pdo->prepare(
        'SELECT product_id, product_name, unit_price, stock_quantity, is_active
         FROM products
         WHERE product_id = :product_id
         FOR UPDATE'
    );
    $productStatement->execute(['product_id' => $productId]);
    $product = $productStatement->fetch();

    if (!$product) {
        throw new SalesApiException(404, 'The selected product was not found.');
    }
    if ((int) $product['is_active'] !== 1) {
        throw new SalesApiException(422, 'The selected product is inactive.');
    }
    if ((int) $product['stock_quantity'] < $quantity) {
        throw new SalesApiException(
            409,
            'Insufficient stock. Only ' . (int) $product['stock_quantity'] . ' unit(s) are available.'
        );
    }

    $paymentStatement = $pdo->prepare(
        'SELECT 1 FROM payment_methods WHERE payment_method_id = :payment_method_id'
    );
    $paymentStatement->execute(['payment_method_id' => $paymentMethodId]);
    if ($paymentStatement->fetchColumn() === false) {
        throw new SalesApiException(422, 'Choose a valid payment method.');
    }

    $branchStatement = $pdo->prepare(
        'SELECT 1 FROM branches WHERE branch_id = :branch_id AND is_active = 1'
    );
    $branchStatement->execute(['branch_id' => $branchId]);
    if ($branchStatement->fetchColumn() === false) {
        throw new SalesApiException(422, 'Choose an active branch.');
    }

    $salespersonStatement = $pdo->prepare(
        'SELECT 1
         FROM salespersons
         WHERE salesperson_id = :salesperson_id
           AND is_active = 1
           AND (branch_id IS NULL OR branch_id = :branch_id)'
    );
    $salespersonStatement->execute([
        'salesperson_id' => $salespersonId,
        'branch_id' => $branchId,
    ]);
    if ($salespersonStatement->fetchColumn() === false) {
        throw new SalesApiException(422, 'Choose an active salesperson assigned to the selected branch.');
    }

    $unitPrice = (string) $product['unit_price'];
    if (!preg_match('/\A([0-9]{1,10})\.([0-9]{2})\z/', $unitPrice, $priceParts)) {
        throw new SalesApiException(500, 'The saved product price is invalid. The sale cannot be completed.');
    }

    $unitPriceCents = (int) ($priceParts[1] . $priceParts[2]);
    $maximumTotalCents = 99999999999999;
    if ($unitPriceCents > 0 && $quantity > intdiv($maximumTotalCents, $unitPriceCents)) {
        throw new SalesApiException(422, 'The total exceeds the maximum amount supported for a sale.');
    }

    $totalCents = $unitPriceCents * $quantity;
    $totalAmount = sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);
    $year = (int) $pdo->query('SELECT YEAR(CURRENT_DATE())')->fetchColumn();
    $lockName = 'computer_sales_txn_id_' . $year;
    $lockStatement = $pdo->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lockStatement->execute(['lock_name' => $lockName]);

    if ((int) $lockStatement->fetchColumn() !== 1) {
        throw new SalesApiException(503, 'Sales are busy. Please retry the transaction.');
    }
    $lockAcquired = true;

    $sequenceStatement = $pdo->prepare(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(transaction_id, 9) AS UNSIGNED)), 0)
         FROM sales
         WHERE transaction_id LIKE :prefix
           AND CHAR_LENGTH(transaction_id) BETWEEN 9 AND 14
           AND SUBSTRING(transaction_id, 9) REGEXP '^[0-9]{1,6}$'"
    );
    $sequenceStatement->execute(['prefix' => 'PC-' . $year . '-%']);
    $lastSequence = (int) $sequenceStatement->fetchColumn();

    if ($lastSequence >= 999999) {
        throw new SalesApiException(409, 'The transaction ID sequence for this year is exhausted.');
    }

    $transactionId = sprintf('PC-%04d-%06d', $year, $lastSequence + 1);
    $insertStatement = $pdo->prepare(
        'INSERT INTO sales
            (transaction_id, sale_date, product_id, quantity, unit_price, total_amount,
             payment_method_id, branch_id, salesperson_id)
         VALUES
            (:transaction_id, CURRENT_DATE(), :product_id, :quantity, :unit_price, :total_amount,
             :payment_method_id, :branch_id, :salesperson_id)'
    );
    $insertStatement->execute([
        'transaction_id' => $transactionId,
        'product_id' => $productId,
        'quantity' => $quantity,
        'unit_price' => $unitPrice,
        'total_amount' => $totalAmount,
        'payment_method_id' => $paymentMethodId,
        'branch_id' => $branchId,
        'salesperson_id' => $salespersonId,
    ]);

    $stockUpdate = $pdo->prepare(
        'UPDATE products
         SET stock_quantity = stock_quantity - :quantity
         WHERE product_id = :product_id AND stock_quantity >= :available_quantity'
    );
    $stockUpdate->execute([
        'quantity' => $quantity,
        'product_id' => $productId,
        'available_quantity' => $quantity,
    ]);
    if ($stockUpdate->rowCount() !== 1) {
        throw new SalesApiException(409, 'Stock changed before checkout completed. Refresh and retry the sale.');
    }

    $saleId = (string) $pdo->lastInsertId();
    $saleDate = (string) $pdo->query('SELECT CURRENT_DATE()')->fetchColumn();
    $pdo->commit();
    $responseStatus = 201;
    $responsePayload = [
        'message' => 'Sale recorded successfully.',
        'transaction' => [
            'sale_id' => $saleId,
            'transaction_id' => $transactionId,
            'sale_date' => $saleDate,
            'product_name' => $product['product_name'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
        ],
    ];
} catch (SalesApiException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $responseStatus = $exception->httpStatus;
    $responsePayload = ['error' => $exception->getMessage()];
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
        $responseStatus = 409;
        $responsePayload = ['error' => 'Transaction ID conflict. Please retry checkout.'];
    } else {
        error_log('Sales checkout database operation failed.');
        $responseStatus = 500;
        $responsePayload = ['error' => 'Could not complete the sale. Please try again.'];
    }
} finally {
    if ($lockAcquired) {
        try {
            $releaseStatement = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
            $releaseStatement->execute(['lock_name' => $lockName]);
        } catch (PDOException $exception) {
            error_log('Could not release sales transaction ID lock.');
        }
    }
}

sales_respond($responseStatus, $responsePayload);
