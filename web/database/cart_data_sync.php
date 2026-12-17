<?php

/**
 * UniStationery - Bộ đồng bộ 2 chiều dữ liệu giỏ hàng & chi tiết giỏ hàng
 * giữa MySQL (bảng cart, cart_item) và 2 file văn bản:
 * - web/database/data/data_cart.txt
 * - web/database/data/data_cart_item.txt
 */

function getCartsTxtFilePath(): string
{
    return __DIR__ . '/data/data_cart.txt';
}

function getCartItemsTxtFilePath(): string
{
    return __DIR__ . '/data/data_cart_item.txt';
}

function sanitizeCartTxtField(string $value): string
{
    $clean = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $value);
    return trim($clean);
}

/**
 * Xuất toàn bộ dữ liệu bảng cart từ MySQL ra file data_cart.txt
 */
function exportCartsFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getCartsTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            cart_id,
            customer_id,
            created_at,
            updated_at
        FROM cart
        ORDER BY cart_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Cart Data (data_cart.txt)',
        '# Format: cart_id | customer_id | created_at | updated_at',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng cart) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $cartId = (int)$row['cart_id'];
        $customerId = (int)$row['customer_id'];
        $createdAt = sanitizeCartTxtField((string)($row['created_at'] ?? date('Y-m-d H:i:s')));
        $updatedAt = sanitizeCartTxtField((string)($row['updated_at'] ?? $createdAt));

        $lines[] = implode(' | ', [
            $cartId,
            $customerId,
            $createdAt,
            $updatedAt
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Xuất toàn bộ dữ liệu bảng cart_item từ MySQL ra file data_cart_item.txt
 */
function exportCartItemsFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getCartItemsTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            cart_item_id,
            cart_id,
            product_id,
            quantity
        FROM cart_item
        ORDER BY cart_item_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Cart Item Data (data_cart_item.txt)',
        '# Format: cart_item_id | cart_id | product_id | quantity',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng cart_item) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $cartItemId = (int)$row['cart_item_id'];
        $cartId = (int)$row['cart_id'];
        $productId = (int)$row['product_id'];
        $quantity = max(1, (int)($row['quantity'] ?? 1));

        $lines[] = implode(' | ', [
            $cartItemId,
            $cartId,
            $productId,
            $quantity
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Xuất đồng thời cả bảng cart và cart_item ra 2 file data_cart.txt & data_cart_item.txt
 */
function exportAllCartsDataToTxt(PDO $conn): void
{
    exportCartsFromDatabaseToTxt($conn);
    exportCartItemsFromDatabaseToTxt($conn);
}

/**
 * Đọc và phân tích file data_cart.txt
 * Hỗ trợ 4 cột (cart_id | customer_id | created_at | updated_at),
 * 3 cột, 2 cột (cart_id | customer_id) hoặc 1 cột (customer_id).
 */
function parseCartsTxtFile(string $filePath): array
{
    if (!is_file($filePath)) {
        return [];
    }

    $rawLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($rawLines === false) {
        return [];
    }

    $items = [];

    foreach ($rawLines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed) ?? $trimmed;
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $trimmed));
        $now = date('Y-m-d H:i:s');

        if (count($parts) >= 4 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $cartId = max(0, (int)$parts[0]);
            $customerId = max(0, (int)$parts[1]);
            $createdAt = $parts[2] !== '' ? $parts[2] : $now;
            $updatedAt = $parts[3] !== '' ? $parts[3] : $createdAt;
        } elseif (count($parts) === 3 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $cartId = max(0, (int)$parts[0]);
            $customerId = max(0, (int)$parts[1]);
            $createdAt = $parts[2] !== '' ? $parts[2] : $now;
            $updatedAt = $createdAt;
        } elseif (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $cartId = max(0, (int)$parts[0]);
            $customerId = max(0, (int)$parts[1]);
            $createdAt = $now;
            $updatedAt = $now;
        } elseif (count($parts) === 1 && is_numeric($parts[0])) {
            $cartId = 0;
            $customerId = max(0, (int)$parts[0]);
            $createdAt = $now;
            $updatedAt = $now;
        } else {
            continue;
        }

        if ($customerId <= 0) {
            continue;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $createdAt)) {
            $createdAt = $now;
        } elseif (strlen($createdAt) === 10) {
            $createdAt .= ' 00:00:00';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $updatedAt)) {
            $updatedAt = $createdAt;
        } elseif (strlen($updatedAt) === 10) {
            $updatedAt .= ' 00:00:00';
        }

        $items[] = [
            'cart_id' => $cartId,
            'customer_id' => $customerId,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt
        ];
    }

    return $items;
}

/**
 * Đọc và phân tích file data_cart_item.txt
 * Hỗ trợ 4 cột (cart_item_id | cart_id | product_id | quantity)
 * hoặc 3 cột thêm tay không ghi cart_item_id (cart_id | product_id | quantity).
 */
function parseCartItemsTxtFile(string $filePath): array
{
    if (!is_file($filePath)) {
        return [];
    }

    $rawLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($rawLines === false) {
        return [];
    }

    $items = [];

    foreach ($rawLines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed) ?? $trimmed;
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $trimmed));

        if (count($parts) >= 4 && is_numeric($parts[0]) && is_numeric($parts[1]) && is_numeric($parts[2])) {
            $cartItemId = max(0, (int)$parts[0]);
            $cartId = max(0, (int)$parts[1]);
            $productId = max(0, (int)$parts[2]);
            $quantity = max(1, (int)($parts[3] !== '' ? $parts[3] : 1));
        } elseif (count($parts) === 3 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $cartItemId = 0;
            $cartId = max(0, (int)$parts[0]);
            $productId = max(0, (int)$parts[1]);
            $quantity = max(1, (int)($parts[2] !== '' ? $parts[2] : 1));
        } else {
            continue;
        }

        if ($cartId <= 0 || $productId <= 0) {
            continue;
        }

        $items[] = [
            'cart_item_id' => $cartItemId,
            'cart_id' => $cartId,
            'product_id' => $productId,
            'quantity' => $quantity
        ];
    }

    return $items;
}

/**
 * Sàng lọc và đồng bộ giỏ hàng từ data_cart.txt vào bảng cart:
 * - Nếu file chưa tồn tại hoặc đang rỗng 0 byte: tự xuất dữ liệu từ SQL xuống txt.
 * - Kiểm tra theo customer_id (UNIQUE) và cart_id để TRÁNH IMPORT TRÙNG 2 LẦN.
 */
function syncCartsFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getCartsTxtFilePath();

    if (!is_file($targetFile) || trim((string)@file_get_contents($targetFile)) === '') {
        exportCartsFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseCartsTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $validCustomers = [];
    try {
        foreach ($conn->query("SELECT customer_id FROM customer")->fetchAll(PDO::FETCH_COLUMN) as $cid) {
            $validCustomers[(int)$cid] = true;
        }
    } catch (PDOException $e) {
    }

    $stmt = $conn->query("
        SELECT cart_id, customer_id, created_at, updated_at
        FROM cart
        ORDER BY cart_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByCustomer = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['cart_id'];
        $cid = (int)$row['customer_id'];
        $existingById[$id] = $row;
        $existingByCustomer[$cid] = $row;
    }

    $insWithId = $conn->prepare("
        INSERT INTO cart (cart_id, customer_id, created_at, updated_at)
        VALUES (:cart_id, :customer_id, :created_at, :updated_at)
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO cart (customer_id, created_at, updated_at)
        VALUES (:customer_id, :created_at, :updated_at)
    ");

    $updStmt = $conn->prepare("
        UPDATE cart
        SET
            customer_id = :customer_id,
            created_at = :created_at,
            updated_at = :updated_at
        WHERE cart_id = :cart_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenCustomersInTxt = [];

    foreach ($txtItems as $item) {
        $cid = (int)$item['customer_id'];
        if (!isset($validCustomers[$cid]) || isset($seenCustomersInTxt[$cid])) {
            $skipped++;
            continue;
        }
        $seenCustomersInTxt[$cid] = true;

        $matchedRow = null;
        if (isset($existingByCustomer[$cid])) {
            $matchedRow = $existingByCustomer[$cid];
        } elseif ($item['cart_id'] > 0 && isset($existingById[$item['cart_id']])) {
            $matchedRow = $existingById[$item['cart_id']];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['cart_id'];

            $isSame = (int)$matchedRow['customer_id'] === $cid
                && trim((string)$matchedRow['created_at']) === $item['created_at']
                && trim((string)$matchedRow['updated_at']) === $item['updated_at'];

            if ($isSame) {
                $skipped++;
                continue;
            }

            $oldCid = (int)$matchedRow['customer_id'];
            $updStmt->execute([
                ':customer_id' => $cid,
                ':created_at' => $item['created_at'],
                ':updated_at' => $item['updated_at'],
                ':cart_id' => $matchedId
            ]);

            if (isset($existingByCustomer[$oldCid])) {
                unset($existingByCustomer[$oldCid]);
            }

            $updatedRow = array_merge($item, ['cart_id' => $matchedId]);
            $existingById[$matchedId] = $updatedRow;
            $existingByCustomer[$cid] = $updatedRow;
            $updated++;
            continue;
        }

        if ($item['cart_id'] > 0 && !isset($existingById[$item['cart_id']])) {
            $insWithId->execute([
                ':cart_id' => $item['cart_id'],
                ':customer_id' => $cid,
                ':created_at' => $item['created_at'],
                ':updated_at' => $item['updated_at']
            ]);
            $newId = (int)$item['cart_id'];
        } else {
            $insAutoId->execute([
                ':customer_id' => $cid,
                ':created_at' => $item['created_at'],
                ':updated_at' => $item['updated_at']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = array_merge($item, ['cart_id' => $newId]);
        $existingById[$newId] = $newRow;
        $existingByCustomer[$cid] = $newRow;
        $inserted++;
    }

    if ($needRewriteIds) {
        exportCartsFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}

/**
 * Sàng lọc và đồng bộ chi tiết giỏ hàng từ data_cart_item.txt vào bảng cart_item:
 * - Nếu file chưa tồn tại hoặc đang rỗng 0 byte: tự xuất dữ liệu từ SQL xuống txt.
 * - Kiểm tra theo tổ hợp UNIQUE (cart_id + product_id) và cart_item_id để TRÁNH IMPORT TRÙNG 2 LẦN.
 */
function syncCartItemsFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getCartItemsTxtFilePath();

    if (!is_file($targetFile) || trim((string)@file_get_contents($targetFile)) === '') {
        exportCartItemsFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseCartItemsTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $validCarts = [];
    foreach ($conn->query("SELECT cart_id FROM cart")->fetchAll(PDO::FETCH_COLUMN) as $cartId) {
        $validCarts[(int)$cartId] = true;
    }

    $validProducts = [];
    foreach ($conn->query("SELECT product_id FROM product")->fetchAll(PDO::FETCH_COLUMN) as $prodId) {
        $validProducts[(int)$prodId] = true;
    }

    $stmt = $conn->query("
        SELECT cart_item_id, cart_id, product_id, quantity
        FROM cart_item
        ORDER BY cart_item_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByPair = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['cart_item_id'];
        $pairKey = ((int)$row['cart_id']) . '::' . ((int)$row['product_id']);
        $existingById[$id] = $row;
        $existingByPair[$pairKey] = $row;
    }

    $insWithId = $conn->prepare("
        INSERT INTO cart_item (cart_item_id, cart_id, product_id, quantity)
        VALUES (:cart_item_id, :cart_id, :product_id, :quantity)
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO cart_item (cart_id, product_id, quantity)
        VALUES (:cart_id, :product_id, :quantity)
    ");

    $updStmt = $conn->prepare("
        UPDATE cart_item
        SET
            cart_id = :cart_id,
            product_id = :product_id,
            quantity = :quantity
        WHERE cart_item_id = :cart_item_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenPairsInTxt = [];

    foreach ($txtItems as $item) {
        $cartId = (int)$item['cart_id'];
        $productId = (int)$item['product_id'];
        $pairKey = $cartId . '::' . $productId;

        if (!isset($validCarts[$cartId]) || !isset($validProducts[$productId]) || isset($seenPairsInTxt[$pairKey])) {
            $skipped++;
            continue;
        }
        $seenPairsInTxt[$pairKey] = true;

        $matchedRow = null;
        if (isset($existingByPair[$pairKey])) {
            $matchedRow = $existingByPair[$pairKey];
        } elseif ($item['cart_item_id'] > 0 && isset($existingById[$item['cart_item_id']])) {
            $matchedRow = $existingById[$item['cart_item_id']];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['cart_item_id'];

            $isSame = (int)$matchedRow['cart_id'] === $cartId
                && (int)$matchedRow['product_id'] === $productId
                && (int)$matchedRow['quantity'] === (int)$item['quantity'];

            if ($isSame) {
                $skipped++;
                continue;
            }

            $oldPairKey = ((int)$matchedRow['cart_id']) . '::' . ((int)$matchedRow['product_id']);
            $updStmt->execute([
                ':cart_id' => $cartId,
                ':product_id' => $productId,
                ':quantity' => $item['quantity'],
                ':cart_item_id' => $matchedId
            ]);

            if (isset($existingByPair[$oldPairKey])) {
                unset($existingByPair[$oldPairKey]);
            }

            $updatedRow = array_merge($item, ['cart_item_id' => $matchedId]);
            $existingById[$matchedId] = $updatedRow;
            $existingByPair[$pairKey] = $updatedRow;
            $updated++;
            continue;
        }

        if ($item['cart_item_id'] > 0 && !isset($existingById[$item['cart_item_id']])) {
            $insWithId->execute([
                ':cart_item_id' => $item['cart_item_id'],
                ':cart_id' => $cartId,
                ':product_id' => $productId,
                ':quantity' => $item['quantity']
            ]);
            $newId = (int)$item['cart_item_id'];
        } else {
            $insAutoId->execute([
                ':cart_id' => $cartId,
                ':product_id' => $productId,
                ':quantity' => $item['quantity']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = array_merge($item, ['cart_item_id' => $newId]);
        $existingById[$newId] = $newRow;
        $existingByPair[$pairKey] = $newRow;
        $inserted++;
    }

    if ($needRewriteIds) {
        exportCartItemsFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}
