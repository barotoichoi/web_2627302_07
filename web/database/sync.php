<?php

/**
 * uniStationery - Database Synchronizer
 *
 * Automatically executes new SQL statements
 * from schema/ and data/ directories.
 */

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

// 1. Connect to database
require_once __DIR__ . '/../../config/database.php';
$conn->exec("
    CREATE DATABASE IF NOT EXISTS `unistationary`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci
");

// Select database
$conn->exec("USE `unistationary`");

if (!isset($conn) || !($conn instanceof PDO)) {
    throw new RuntimeException(
        'Database connection $conn not found. Check config/database.php'
    );
}

// 2. Directories
$directories = [
    __DIR__ . '/schema',
    __DIR__ . '/data'
];

// 3. Split SQL file into individual statements
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);
    $lineComment = false;
    $blockComment = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $sql[$i + 1] ?? '';

        if ($lineComment) {
            if ($char === "\n") {
                $lineComment = false;
                $buffer .= "\n";
            }
            continue;
        }

        if ($blockComment) {
            if ($char === '*' && $next === '/') {
                $blockComment = false;
                $i++;
            }
            continue;
        }

        if ($quote !== null) {
            $buffer .= $char;

            if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }

            if ($char === $quote) {
                if ($next === $quote) {
                    $buffer .= $sql[++$i];
                } else {
                    $quote = null;
                }
            }

            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }

        if ($char === '-' && $next === '-' &&
            ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
            $lineComment = true;
            $i++;
            continue;
        }

        if ($char === '#') {
            $lineComment = true;
            continue;
        }

        if ($char === '/' && $next === '*') {
            $blockComment = true;
            $i++;
            continue;
        }

        if ($char === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }

            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return $statements;
}

// 4. Create migration history table
$conn->exec("
    CREATE TABLE IF NOT EXISTS schema_sync_history (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        file_path VARCHAR(500) NOT NULL,
        statement_hash CHAR(64) NOT NULL,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_statement (file_path, statement_hash)
    ) ENGINE=InnoDB
");

// 5. Acquire lock to prevent simultaneous synchronization
$lockName = 'unistationery_database_sync';

$lock = $conn->prepare("SELECT GET_LOCK(?, 30)");
$lock->execute([$lockName]);

if ((int)$lock->fetchColumn() !== 1) {
    throw new RuntimeException('Cannot acquire database synchronization lock.');
}

try {

    require_once __DIR__ . '/user_data_sync.php';
    require_once __DIR__ . '/product_data_sync.php';
    require_once __DIR__ . '/promotion_data_sync.php';
    require_once __DIR__ . '/cart_data_sync.php';
    require_once __DIR__ . '/order_data_sync.php';

    // 6. Process schema first, sync TXT data in FK order, then process remaining seed data
    foreach ($directories as $directory) {

        if (!is_dir($directory)) {
            continue;
        }

        $dirName = basename($directory);
        if ($dirName === 'data') {
            syncUsersFromTxtToDatabase($conn);
            syncProductsFromTxtToDatabase($conn);
            syncPromotionsFromTxtToDatabase($conn);
            syncCartsFromTxtToDatabase($conn);
            syncCartItemsFromTxtToDatabase($conn);
            syncOrdersFromTxtToDatabase($conn);
            syncOrderItemsFromTxtToDatabase($conn);
        }

        $files = glob($directory . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {

            $relativePath = $dirName . '/' . basename($file);

            // Bỏ qua các file SQL đã chuyển sang .txt để tránh import trùng 2 lần
            if ($relativePath === 'data/data_user.sql' && is_file(getUsersTxtFilePath())) {
                continue;
            }
            if ($relativePath === 'data/data_products.sql' && is_file(getProductsTxtFilePath())) {
                continue;
            }
            if ($relativePath === 'data/data_promotion.sql' && is_file(getPromotionsTxtFilePath())) {
                continue;
            }
            if ($relativePath === 'data/data_cart.sql' && is_file(getCartsTxtFilePath())) {
                continue;
            }
            if (in_array($relativePath, ['data/data_cart_item.sql', 'data/data_cart_items.sql'], true) && is_file(getCartItemsTxtFilePath())) {
                continue;
            }
            if (in_array($relativePath, ['data/data_orders.sql', 'data/data_order.sql'], true) && is_file(getOrdersTxtFilePath())) {
                continue;
            }
            if (in_array($relativePath, ['data/data_order_item.sql', 'data/data_order_items.sql'], true) && is_file(getOrderItemsTxtFilePath())) {
                continue;
            }

            $sqlContent = file_get_contents($file);

            if ($sqlContent === false) {
                throw new RuntimeException(
                    'Cannot read SQL file: ' . $file
                );
            }

            $statements = splitSqlStatements($sqlContent);

            foreach ($statements as $statement) {

                // Generate statement fingerprint
                $hash = hash('sha256', $statement);

                // Check whether this statement was executed
                $check = $conn->prepare("
                    SELECT COUNT(*)
                    FROM schema_sync_history
                    WHERE file_path = ?
                    AND statement_hash = ?
                ");

                $check->execute([$relativePath, $hash]);

                if ((int)$check->fetchColumn() > 0) {
                    continue;
                }

                // Execute SQL
                try {
                    $conn->exec($statement);

                    // Save execution history
                    $save = $conn->prepare("
                        INSERT INTO schema_sync_history
                        (file_path, statement_hash)
                        VALUES (?, ?)
                    ");

                    $save->execute([$relativePath, $hash]);

                } catch (PDOException $e) {
                    throw new RuntimeException(
                        "SQL synchronization failed in {$relativePath}: "
                        . $e->getMessage(),
                        0,
                        $e
                    );
                }
            }
        }
    }

    // Đảm bảo vẫn đồng bộ file .txt kể cả khi không có thư mục data
    if (!is_dir(__DIR__ . '/data')) {
        syncUsersFromTxtToDatabase($conn);
        syncProductsFromTxtToDatabase($conn);
        syncPromotionsFromTxtToDatabase($conn);
        syncCartsFromTxtToDatabase($conn);
        syncCartItemsFromTxtToDatabase($conn);
        syncOrdersFromTxtToDatabase($conn);
        syncOrderItemsFromTxtToDatabase($conn);
    }

} finally {

    // 7. Release lock
    $release = $conn->prepare("SELECT RELEASE_LOCK(?)");
    $release->execute([$lockName]);
}
