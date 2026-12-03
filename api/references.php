<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function references_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function references_parse_id($value): ?int
{
    if (!is_int($value) && !is_string($value)) {
        return null;
    }

    $value = (string) $value;
    if (!preg_match('/\A[1-9][0-9]*\z/', $value)) {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT);
    return $id !== false && $id <= 4294967295 ? $id : null;
}

function references_parse_active_flag($value): ?int
{
    if ((!is_int($value) && !is_string($value)) || !in_array((string) $value, ['0', '1'], true)) {
        return null;
    }

    return (int) $value;
}

function references_fetch_all(PDO $pdo, string $sql, array $parameters = []): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function references_usage_count(PDO $pdo, string $entity, int $id): int
{
    $usageQueries = [
        'categories' => 'SELECT COUNT(*) FROM products WHERE category_id = :id',
        'brands' => 'SELECT COUNT(*) FROM products WHERE brand_id = :id',
        'branches' => '
            SELECT
                (SELECT COUNT(*) FROM sales WHERE branch_id = :sales_branch_id) +
                (SELECT COUNT(*) FROM salespersons WHERE branch_id = :person_branch_id)',
        'salespersons' => 'SELECT COUNT(*) FROM sales WHERE salesperson_id = :id',
        'payment_methods' => 'SELECT COUNT(*) FROM sales WHERE payment_method_id = :id',
    ];

    $statement = $pdo->prepare($usageQueries[$entity]);
    if ($entity === 'branches') {
        $statement->execute([
            'sales_branch_id' => $id,
            'person_branch_id' => $id,
        ]);
    } else {
        $statement->execute(['id' => $id]);
    }

    return (int) $statement->fetchColumn();
}

if (!app_is_authenticated()) {
    references_respond(401, ['error' => 'Please sign in to manage reference data.']);
}
if (!app_user_has_role(['admin'])) {
    references_respond(403, ['error' => 'Only administrators can manage reference data.']);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    references_respond(405, ['error' => 'Method not allowed.']);
}

if ($method === 'POST' && !app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    references_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

$entities = [
    'categories' => [
        'table' => 'categories',
        'id_column' => 'category_id',
        'name_column' => 'category_name',
        'name_field' => 'category_name',
        'name_max' => 80,
        'display_name' => 'Category',
    ],
    'brands' => [
        'table' => 'brands',
        'id_column' => 'brand_id',
        'name_column' => 'brand_name',
        'name_field' => 'brand_name',
        'name_max' => 80,
        'display_name' => 'Brand',
    ],
    'branches' => [
        'table' => 'branches',
        'id_column' => 'branch_id',
        'name_column' => 'branch_name',
        'name_field' => 'branch_name',
        'name_max' => 120,
        'display_name' => 'Branch',
    ],
    'salespersons' => [
        'table' => 'salespersons',
        'id_column' => 'salesperson_id',
        'name_column' => 'salesperson_name',
        'name_field' => 'salesperson_name',
        'name_max' => 120,
        'display_name' => 'Salesperson',
    ],
    'payment_methods' => [
        'table' => 'payment_methods',
        'id_column' => 'payment_method_id',
        'name_column' => 'method_name',
        'name_field' => 'method_name',
        'name_max' => 60,
        'display_name' => 'Payment method',
    ],
];

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('Reference module database connection failed. Check local database settings.');
    references_respond(503, ['error' => 'Reference data is temporarily unavailable.']);
}

if ($method === 'GET') {
    $entity = $_GET['entity'] ?? '';
    $search = $_GET['search'] ?? '';

    if (!is_string($entity) || !isset($entities[$entity])) {
        references_respond(422, ['error' => 'Choose a valid reference type.']);
    }
    if (!is_string($search) || strlen($search) > 400) {
        references_respond(422, ['error' => 'Search must be 100 characters or fewer.']);
    }

    $search = trim($search);
    $searchParameter = '%' . $search . '%';

    try {
        switch ($entity) {
            case 'categories':
                $records = references_fetch_all(
                    $pdo,
                    'SELECT c.category_id AS id, c.category_name AS name,
                            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS reference_count
                     FROM categories c
                     WHERE c.category_name LIKE :search
                     ORDER BY c.category_name',
                    ['search' => $searchParameter]
                );
                break;
            case 'brands':
                $records = references_fetch_all(
                    $pdo,
                    'SELECT b.brand_id AS id, b.brand_name AS name,
                            (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.brand_id) AS reference_count
                     FROM brands b
                     WHERE b.brand_name LIKE :search
                     ORDER BY b.brand_name',
                    ['search' => $searchParameter]
                );
                break;
            case 'branches':
                $records = references_fetch_all(
                    $pdo,
                    'SELECT br.branch_id AS id, br.branch_name AS name, br.address, br.contact_number,
                            br.is_active,
                            ((SELECT COUNT(*) FROM sales s WHERE s.branch_id = br.branch_id) +
                             (SELECT COUNT(*) FROM salespersons sp WHERE sp.branch_id = br.branch_id)) AS reference_count
                     FROM branches br
                     WHERE br.branch_name LIKE :search
                     ORDER BY br.branch_name',
                    ['search' => $searchParameter]
                );
                break;
            case 'salespersons':
                $records = references_fetch_all(
                    $pdo,
                    'SELECT sp.salesperson_id AS id, sp.salesperson_name AS name,
                            sp.branch_id, br.branch_name, sp.is_active,
                            (SELECT COUNT(*) FROM sales s WHERE s.salesperson_id = sp.salesperson_id) AS reference_count
                     FROM salespersons sp
                     LEFT JOIN branches br ON br.branch_id = sp.branch_id
                     WHERE sp.salesperson_name LIKE :search
                     ORDER BY sp.salesperson_name',
                    ['search' => $searchParameter]
                );
                break;
            case 'payment_methods':
                $records = references_fetch_all(
                    $pdo,
                    'SELECT pm.payment_method_id AS id, pm.method_name AS name,
                            (SELECT COUNT(*) FROM sales s WHERE s.payment_method_id = pm.payment_method_id) AS reference_count
                     FROM payment_methods pm
                     WHERE pm.method_name LIKE :search
                     ORDER BY pm.method_name',
                    ['search' => $searchParameter]
                );
                break;
        }
    } catch (PDOException $exception) {
        error_log('Reference list query failed.');
        references_respond(500, ['error' => 'Could not load reference records.']);
    }

    foreach ($records as &$record) {
        $record['id'] = (int) $record['id'];
        $record['reference_count'] = (int) $record['reference_count'];
        if (array_key_exists('is_active', $record)) {
            $record['is_active'] = (int) $record['is_active'];
        }
        if (array_key_exists('branch_id', $record) && $record['branch_id'] !== null) {
            $record['branch_id'] = (int) $record['branch_id'];
        }
    }
    unset($record);

    references_respond(200, [
        'entity' => $entity,
        'records' => $records,
        'count' => count($records),
    ]);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    references_respond(400, ['error' => 'Invalid request body.']);
}

$action = $payload['action'] ?? '';
$entity = $payload['entity'] ?? '';
if (!is_string($action) || !is_string($entity) || !isset($entities[$entity])) {
    references_respond(422, ['error' => 'Choose a valid reference type and action.']);
}

$definition = $entities[$entity];
$table = $definition['table'];
$idColumn = $definition['id_column'];
$nameColumn = $definition['name_column'];
$nameField = $definition['name_field'];

if (in_array($action, ['create', 'update'], true)) {
    $name = $payload[$nameField] ?? null;
    if (
        !is_string($name) ||
        ($name = trim($name)) === '' ||
        strlen($name) > $definition['name_max'] * 4 ||
        preg_match('/\A[^\p{C}]{1,' . $definition['name_max'] . '}\z/u', $name) !== 1
    ) {
        references_respond(
            422,
            ['error' => $definition['display_name'] . ' name is required and must be at most ' . $definition['name_max'] . ' characters.']
        );
    }

    $id = null;
    if ($action === 'update') {
        $id = references_parse_id($payload['id'] ?? null);
        if ($id === null) {
            references_respond(422, ['error' => 'A valid record ID is required.']);
        }
    }

    $values = [$nameField => $name];

    if ($entity === 'branches') {
        $address = $payload['address'] ?? '';
        $contactNumber = $payload['contact_number'] ?? '';
        if (
            !is_string($address) ||
            strlen($address) > 1020 ||
            preg_match('/\A[^\p{C}]{0,255}\z/u', trim($address)) !== 1
        ) {
            references_respond(422, ['error' => 'Address must be 255 characters or fewer.']);
        }
        if (
            !is_string($contactNumber) ||
            strlen($contactNumber) > 120 ||
            preg_match('/\A[^\p{C}]{0,30}\z/u', trim($contactNumber)) !== 1
        ) {
            references_respond(422, ['error' => 'Contact number must be 30 characters or fewer.']);
        }
        $active = references_parse_active_flag($payload['is_active'] ?? 1);
        if ($active === null) {
            references_respond(422, ['error' => 'Choose whether the branch is active.']);
        }
        $values['address'] = trim($address) === '' ? null : trim($address);
        $values['contact_number'] = trim($contactNumber) === '' ? null : trim($contactNumber);
        $values['is_active'] = $active;
    }

    if ($entity === 'salespersons') {
        $branchValue = $payload['branch_id'] ?? '';
        if ($branchValue === '' || $branchValue === null) {
            $values['branch_id'] = null;
        } else {
            $branchId = references_parse_id($branchValue);
            if ($branchId === null) {
                references_respond(422, ['error' => 'Choose a valid branch.']);
            }
            $branchStatement = $pdo->prepare(
                'SELECT is_active FROM branches WHERE branch_id = :branch_id'
            );
            $branchStatement->execute(['branch_id' => $branchId]);
            $branchIsActive = $branchStatement->fetchColumn();
            if ($branchIsActive === false) {
                references_respond(422, ['error' => 'Choose an active branch.']);
            }
            if ((int) $branchIsActive !== 1) {
                $currentBranch = null;
                if ($action === 'update') {
                    $currentBranchStatement = $pdo->prepare(
                        'SELECT branch_id FROM salespersons WHERE salesperson_id = :id'
                    );
                    $currentBranchStatement->execute(['id' => $id]);
                    $currentBranch = $currentBranchStatement->fetchColumn();
                }
                if ($action !== 'update' || $currentBranch === false || (int) $currentBranch !== $branchId) {
                    references_respond(422, ['error' => 'Choose an active branch.']);
                }
            }
            $values['branch_id'] = $branchId;
        }

        $active = references_parse_active_flag($payload['is_active'] ?? 1);
        if ($active === null) {
            references_respond(422, ['error' => 'Choose whether the salesperson is active.']);
        }
        $values['is_active'] = $active;
    }

    try {
        $duplicateSql = 'SELECT 1 FROM ' . $table . ' WHERE ' . $nameColumn . ' = :name';
        $duplicateParameters = ['name' => $name];
        if ($action === 'update') {
            $duplicateSql .= ' AND ' . $idColumn . ' <> :id';
            $duplicateParameters['id'] = $id;

            $existsStatement = $pdo->prepare(
                'SELECT 1 FROM ' . $table . ' WHERE ' . $idColumn . ' = :id'
            );
            $existsStatement->execute(['id' => $id]);
            if ($existsStatement->fetchColumn() === false) {
                references_respond(404, ['error' => $definition['display_name'] . ' not found.']);
            }
        }

        $duplicateStatement = $pdo->prepare($duplicateSql);
        $duplicateStatement->execute($duplicateParameters);
        if ($duplicateStatement->fetchColumn() !== false) {
            references_respond(409, ['error' => 'That ' . strtolower($definition['display_name']) . ' name is already in use.']);
        }

        if ($action === 'create') {
            $columns = array_keys($values);
            $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);
            $insert = $pdo->prepare(
                'INSERT INTO ' . $table .
                ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')'
            );
            $insert->execute($values);
            references_respond(201, [
                'message' => $definition['display_name'] . ' added successfully.',
                'id' => (int) $pdo->lastInsertId(),
            ]);
        }

        $assignments = [];
        foreach (array_keys($values) as $column) {
            $assignments[] = $column . ' = :' . $column;
        }
        $values['id'] = $id;
        $update = $pdo->prepare(
            'UPDATE ' . $table . ' SET ' . implode(', ', $assignments) .
            ' WHERE ' . $idColumn . ' = :id'
        );
        $update->execute($values);
        references_respond(200, ['message' => $definition['display_name'] . ' updated successfully.']);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
            references_respond(409, ['error' => 'That ' . strtolower($definition['display_name']) . ' name is already in use.']);
        }
        error_log('Reference save query failed.');
        references_respond(500, ['error' => 'Could not save this reference record.']);
    }
}

if ($action === 'deactivate' || $action === 'activate') {
    if (!in_array($entity, ['branches', 'salespersons'], true)) {
        references_respond(422, ['error' => 'This reference type does not support deactivation.']);
    }

    $id = references_parse_id($payload['id'] ?? null);
    if ($id === null) {
        references_respond(422, ['error' => 'A valid record ID is required.']);
    }

    try {
        $existsStatement = $pdo->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $idColumn . ' = :id'
        );
        $existsStatement->execute(['id' => $id]);
        if ($existsStatement->fetchColumn() === false) {
            references_respond(404, ['error' => $definition['display_name'] . ' not found.']);
        }

        if ($action === 'activate' && $entity === 'salespersons') {
            $branchStatement = $pdo->prepare(
                'SELECT branch_id FROM salespersons WHERE salesperson_id = :id'
            );
            $branchStatement->execute(['id' => $id]);
            $branchId = $branchStatement->fetchColumn();
            if ($branchId !== false && $branchId !== null) {
                $activeBranch = $pdo->prepare(
                    'SELECT 1 FROM branches WHERE branch_id = :branch_id AND is_active = 1'
                );
                $activeBranch->execute(['branch_id' => $branchId]);
                if ($activeBranch->fetchColumn() === false) {
                    references_respond(422, ['error' => 'Activate the assigned branch before activating this salesperson.']);
                }
            }
        }

        $newStatus = $action === 'activate' ? 1 : 0;
        $update = $pdo->prepare(
            'UPDATE ' . $table . ' SET is_active = :is_active WHERE ' . $idColumn . ' = :id'
        );
        $update->execute(['is_active' => $newStatus, 'id' => $id]);
        references_respond(200, [
            'message' => $definition['display_name'] . ($newStatus === 1 ? ' activated successfully.' : ' deactivated successfully.'),
        ]);
    } catch (PDOException $exception) {
        error_log('Reference status update failed.');
        references_respond(500, ['error' => 'Could not update this record status.']);
    }
}

if ($action === 'delete') {
    $id = references_parse_id($payload['id'] ?? null);
    if ($id === null) {
        references_respond(422, ['error' => 'A valid record ID is required.']);
    }

    try {
        $existsStatement = $pdo->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $idColumn . ' = :id'
        );
        $existsStatement->execute(['id' => $id]);
        if ($existsStatement->fetchColumn() === false) {
            references_respond(404, ['error' => $definition['display_name'] . ' not found.']);
        }

        if (references_usage_count($pdo, $entity, $id) > 0) {
            references_respond(409, [
                'error' => $definition['display_name'] . ' is referenced by existing records and cannot be deleted. Deactivate it if available.',
            ]);
        }

        $delete = $pdo->prepare(
            'DELETE FROM ' . $table . ' WHERE ' . $idColumn . ' = :id'
        );
        $delete->execute(['id' => $id]);
        references_respond(200, ['message' => $definition['display_name'] . ' deleted successfully.']);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1451) {
            references_respond(409, [
                'error' => $definition['display_name'] . ' is referenced and cannot be deleted. Deactivate it if available.',
            ]);
        }
        error_log('Reference delete query failed.');
        references_respond(500, ['error' => 'Could not delete this reference record.']);
    }
}

references_respond(400, ['error' => 'Unknown reference action.']);
