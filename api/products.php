<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function products_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function products_parse_integer($value, int $minimum, int $maximum): ?int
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

function products_validate_input(array $payload): array
{
    $productName = $payload['product_name'] ?? null;
    if (
        !is_string($productName) ||
        ($productName = trim($productName)) === '' ||
        strlen($productName) > 720 ||
        preg_match('/\A[^\p{C}]{1,180}\z/u', $productName) !== 1
    ) {
        products_respond(422, ['error' => 'Product name is required and must be 1–180 characters.']);
    }

    $categoryId = products_parse_integer($payload['category_id'] ?? null, 1, 4294967295);
    if ($categoryId === null) {
        products_respond(422, ['error' => 'Select a valid category.']);
    }

    $brandId = products_parse_integer($payload['brand_id'] ?? null, 1, 4294967295);
    if ($brandId === null) {
        products_respond(422, ['error' => 'Select a valid brand.']);
    }

    $price = $payload['unit_price'] ?? null;
    if ((!is_string($price) && !is_int($price)) || !preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', (string) $price)) {
        products_respond(422, ['error' => 'Unit price must be a non-negative amount with up to 10 whole digits and 2 decimals.']);
    }

    $stockQuantity = products_parse_integer($payload['stock_quantity'] ?? null, 0, 2147483647);
    if ($stockQuantity === null) {
        products_respond(422, ['error' => 'Stock quantity must be a non-negative whole number.']);
    }

    $reorderLevel = products_parse_integer($payload['reorder_level'] ?? null, 0, 2147483647);
    if ($reorderLevel === null) {
        products_respond(422, ['error' => 'Reorder level must be a non-negative whole number.']);
    }

    $isActive = products_parse_integer($payload['is_active'] ?? null, 0, 1);
    if ($isActive === null) {
        products_respond(422, ['error' => 'Choose whether the product is active.']);
    }

    return [
        'product_name' => $productName,
        'category_id' => $categoryId,
        'brand_id' => $brandId,
        'unit_price' => (string) $price,
        'stock_quantity' => $stockQuantity,
        'reorder_level' => $reorderLevel,
        'is_active' => $isActive,
    ];
}

function products_category_and_brand_exist(PDO $pdo, int $categoryId, int $brandId): bool
{
    $categoryStatement = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = :category_id');
    $categoryStatement->execute(['category_id' => $categoryId]);

    $brandStatement = $pdo->prepare('SELECT 1 FROM brands WHERE brand_id = :brand_id');
    $brandStatement->execute(['brand_id' => $brandId]);

    return $categoryStatement->fetchColumn() !== false
        && $brandStatement->fetchColumn() !== false;
}

function products_fetch_all(PDO $pdo, string $sql, array $parameters = []): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

if (!app_is_authenticated()) {
    products_respond(401, ['error' => 'Please sign in to manage products.']);
}
if (!app_user_has_role(['admin', 'manager'])) {
    products_respond(403, ['error' => 'Your account does not have permission to manage products.']);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    products_respond(405, ['error' => 'Method not allowed.']);
}

if ($method === 'POST' && !app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    products_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('Product module database connection failed. Check local database settings.');
    products_respond(503, ['error' => 'Product data is temporarily unavailable.']);
}

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    if ($action !== 'list') {
        products_respond(404, ['error' => 'Unknown product action.']);
    }

    $search = $_GET['search'] ?? '';
    $categoryFilter = $_GET['category_id'] ?? '';
    $brandFilter = $_GET['brand_id'] ?? '';

    if (!is_string($search) || strlen($search) > 400) {
        products_respond(422, ['error' => 'Search must be 100 characters or fewer.']);
    }

    $filters = [];
    $parameters = [];
    $search = trim($search);
    if ($search !== '') {
        $filters[] = 'p.product_name LIKE :search';
        $parameters['search'] = '%' . $search . '%';
    }

    if ($categoryFilter !== '') {
        $categoryId = products_parse_integer($categoryFilter, 1, 4294967295);
        if ($categoryId === null) {
            products_respond(422, ['error' => 'Choose a valid category filter.']);
        }
        $filters[] = 'p.category_id = :category_id';
        $parameters['category_id'] = $categoryId;
    }

    if ($brandFilter !== '') {
        $brandId = products_parse_integer($brandFilter, 1, 4294967295);
        if ($brandId === null) {
            products_respond(422, ['error' => 'Choose a valid brand filter.']);
        }
        $filters[] = 'p.brand_id = :brand_id';
        $parameters['brand_id'] = $brandId;
    }

    $whereClause = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);

    try {
        $products = products_fetch_all(
            $pdo,
            'SELECT
                p.product_id,
                p.product_name,
                p.category_id,
                c.category_name,
                p.brand_id,
                b.brand_name,
                p.unit_price,
                p.stock_quantity,
                p.reorder_level,
                p.is_active
             FROM products p
             INNER JOIN categories c ON c.category_id = p.category_id
             INNER JOIN brands b ON b.brand_id = p.brand_id' .
            $whereClause .
            ' ORDER BY p.product_id DESC',
            $parameters
        );

        $categories = products_fetch_all(
            $pdo,
            'SELECT category_id, category_name FROM categories ORDER BY category_name'
        );
        $brands = products_fetch_all(
            $pdo,
            'SELECT brand_id, brand_name FROM brands ORDER BY brand_name'
        );
    } catch (PDOException $exception) {
        error_log('Product list query failed.');
        products_respond(500, ['error' => 'Could not load products. Please try again.']);
    }

    foreach ($products as &$product) {
        $product['product_id'] = (int) $product['product_id'];
        $product['category_id'] = (int) $product['category_id'];
        $product['brand_id'] = (int) $product['brand_id'];
        $product['stock_quantity'] = (int) $product['stock_quantity'];
        $product['reorder_level'] = (int) $product['reorder_level'];
        $product['is_active'] = (int) $product['is_active'];
        $product['is_low_stock'] = $product['stock_quantity'] <= $product['reorder_level'];
    }
    unset($product);

    products_respond(200, [
        'products' => $products,
        'categories' => $categories,
        'brands' => $brands,
        'total' => count($products),
        'low_stock_count' => count(array_filter(
            $products,
            static fn (array $product): bool => $product['is_low_stock']
        )),
    ]);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    products_respond(400, ['error' => 'Invalid request body.']);
}

$action = $payload['action'] ?? '';
if (!is_string($action)) {
    products_respond(400, ['error' => 'Invalid product action.']);
}

if ($action === 'create' || $action === 'update') {
    $product = products_validate_input($payload);
    $productId = null;

    if ($action === 'update') {
        $productId = products_parse_integer($payload['product_id'] ?? null, 1, 4294967295);
        if ($productId === null) {
            products_respond(422, ['error' => 'A valid product ID is required.']);
        }
    }

    try {
        if (!products_category_and_brand_exist($pdo, $product['category_id'], $product['brand_id'])) {
            products_respond(422, ['error' => 'The selected category or brand no longer exists.']);
        }

        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO products
                    (product_name, category_id, brand_id, unit_price, stock_quantity, reorder_level, is_active)
                 VALUES
                    (:product_name, :category_id, :brand_id, :unit_price, :stock_quantity, :reorder_level, :is_active)'
            );
            $statement->execute($product);
            products_respond(201, ['message' => 'Product created successfully.', 'product_id' => (int) $pdo->lastInsertId()]);
        }

        $existsStatement = $pdo->prepare('SELECT 1 FROM products WHERE product_id = :product_id');
        $existsStatement->execute(['product_id' => $productId]);
        if ($existsStatement->fetchColumn() === false) {
            products_respond(404, ['error' => 'Product not found.']);
        }

        $product['product_id'] = $productId;
        $statement = $pdo->prepare(
            'UPDATE products
             SET product_name = :product_name,
                 category_id = :category_id,
                 brand_id = :brand_id,
                 unit_price = :unit_price,
                 stock_quantity = :stock_quantity,
                 reorder_level = :reorder_level,
                 is_active = :is_active
             WHERE product_id = :product_id'
        );
        $statement->execute($product);
        products_respond(200, ['message' => 'Product updated successfully.']);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
            products_respond(409, ['error' => 'A product with this name, category, and brand already exists.']);
        }

        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1452) {
            products_respond(422, ['error' => 'The selected category or brand is no longer available.']);
        }

        error_log('Product save query failed.');
        products_respond(500, ['error' => 'Could not save the product. Please try again.']);
    }
}

if ($action === 'delete') {
    $productId = products_parse_integer($payload['product_id'] ?? null, 1, 4294967295);
    if ($productId === null) {
        products_respond(422, ['error' => 'A valid product ID is required.']);
    }

    try {
        $existsStatement = $pdo->prepare('SELECT 1 FROM products WHERE product_id = :product_id');
        $existsStatement->execute(['product_id' => $productId]);
        if ($existsStatement->fetchColumn() === false) {
            products_respond(404, ['error' => 'Product not found.']);
        }

        $salesStatement = $pdo->prepare('SELECT 1 FROM sales WHERE product_id = :product_id LIMIT 1');
        $salesStatement->execute(['product_id' => $productId]);
        if ($salesStatement->fetchColumn() !== false) {
            products_respond(409, ['error' => 'This product has sales history and cannot be deleted. Deactivate it instead.']);
        }

        $deleteStatement = $pdo->prepare('DELETE FROM products WHERE product_id = :product_id');
        $deleteStatement->execute(['product_id' => $productId]);
        products_respond(200, ['message' => 'Product deleted successfully.']);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1451) {
            products_respond(409, ['error' => 'This product is in use and cannot be deleted.']);
        }

        error_log('Product delete query failed.');
        products_respond(500, ['error' => 'Could not delete the product. Please try again.']);
    }
}

products_respond(400, ['error' => 'Unknown product action.']);
