<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
    $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    if ($databaseName !== 'computer_sales_db') {
        throw new RuntimeException('This migration is restricted to computer_sales_db.');
    }

    $columnStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.columns
         WHERE table_schema = :database_name
           AND table_name = :table_name
           AND column_name = :column_name'
    );
    $columnStatement->execute([
        'database_name' => $databaseName,
        'table_name' => 'users',
        'column_name' => 'email',
    ]);

    if ((int) $columnStatement->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email VARCHAR(254) NULL AFTER username');
    }

    $columnStatement->execute([
        'database_name' => $databaseName,
        'table_name' => 'users',
        'column_name' => 'auth_version',
    ]);
    if ((int) $columnStatement->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE users ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER is_active');
    }

    $indexStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.statistics
         WHERE table_schema = :database_name
           AND table_name = :table_name
           AND index_name = :index_name'
    );
    $indexStatement->execute([
        'database_name' => $databaseName,
        'table_name' => 'users',
        'index_name' => 'uq_users_email',
    ]);

    if ((int) $indexStatement->fetchColumn() === 0) {
        $pdo->exec('CREATE UNIQUE INDEX uq_users_email ON users (email)');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS remember_tokens (
            token_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (token_id),
            UNIQUE KEY uq_remember_tokens_hash (token_hash),
            KEY idx_remember_tokens_user (user_id),
            KEY idx_remember_tokens_expiry (expires_at),
            CONSTRAINT fk_remember_tokens_user
                FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS password_reset_tokens (
            user_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id),
            UNIQUE KEY uq_password_reset_tokens_hash (token_hash),
            KEY idx_password_reset_tokens_expiry (expires_at),
            CONSTRAINT fk_password_reset_tokens_user
                FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    echo "Authentication schema enhancements are ready in {$databaseName}.", PHP_EOL;
} catch (PDOException | RuntimeException $exception) {
    error_log('Authentication schema migration failed. Check local database settings and schema.');
    fwrite(STDERR, "Migration failed. Check the PHP/server logs for details.", PHP_EOL);
    exit(1);
}
