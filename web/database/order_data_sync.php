<?php

/**
 * UniStationery - Bộ đồng bộ 2 chiều dữ liệu đơn hàng & chi tiết đơn hàng
 * giữa MySQL (bảng orders, order_item) và 2 file văn bản:
 * - web/database/data/data_order.txt
 * - web/database/data/data_order_item.txt
 */

function getOrdersTxtFilePath(): string
{
    return __DIR__ . '/data/data_order.txt';
}

function getOrderItemsTxtFilePath(): string
{
    return __DIR__ . '/data/data_order_item.txt';
}

function sanitizeOrderTxtField(string $value): string
{
    $clean = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $value);
    return trim($clean);
}

function normalizeOrderCodeKey(string $code): string
{
    $collapsed = preg_replace('/\s+/u', '', ltrim(trim($code), '#')) ?? trim($code);
    return function_exists('mb_strtoupper')
        ? mb_strtoupper($collapsed, 'UTF-8')
        : strtoupper($collapsed);
}

function normalizeOrderItemNameKey(string $name): string
{
    $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);
    return function_exists('mb_strtolower')
        ? mb_strtolower($collapsed, 'UTF-8')
        : strtolower($collapsed);
}

/**
 * Xuất toàn bộ đơn hàng hiện có trong bảng orders ra file data_order.txt
 */
function exportOrdersFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getOrdersTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            order_id,
            order_number,
            customer_id,
            promotion_id,
            discount_amount,
            order_note,
            delivery_method,
            payment_method,
            shipping_phone,
            shipping_address,
            shipping_ward,
            shipping_district,
            shipping_city,
            subtotal,
            shipping_fee,
            total_amount,
            order_status,
            payment_status,
            created_at
        FROM `orders`
        ORDER BY order_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Order Data (data_order.txt)',
        '# Format: order_id | order_number | customer_id | promotion_id | discount_amount | order_note | delivery_method | payment_method | shipping_phone | shipping_address | shipping_ward | shipping_district | shipping_city | subtotal | shipping_fee | total_amount | order_status | payment_status | created_at',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng orders) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $orderId = (int)$row['order_id'];
        $orderNumber = sanitizeOrderTxtField((string)($row['order_number'] ?? ''));
        $customerId = ($row['customer_id'] !== null && $row['customer_id'] !== '')
            ? (string)(int)$row['customer_id']
            : '';
        $promotionId = ($row['promotion_id'] !== null && $row['promotion_id'] !== '')
            ? (string)(int)$row['promotion_id']
            : '';
        $discountAmount = number_format(max(0.0, (float)($row['discount_amount'] ?? 0)), 2, '.', '');
        $orderNote = sanitizeOrderTxtField((string)($row['order_note'] ?? ''));
        $deliveryMethod = sanitizeOrderTxtField((string)($row['delivery_method'] ?? 'standard'));
        $paymentMethod = sanitizeOrderTxtField((string)($row['payment_method'] ?? 'cod'));
        $shippingPhone = sanitizeOrderTxtField((string)($row['shipping_phone'] ?? ''));
        $shippingAddress = sanitizeOrderTxtField((string)($row['shipping_address'] ?? ''));
        $shippingWard = sanitizeOrderTxtField((string)($row['shipping_ward'] ?? ''));
        $shippingDistrict = sanitizeOrderTxtField((string)($row['shipping_district'] ?? ''));
        $shippingCity = sanitizeOrderTxtField((string)($row['shipping_city'] ?? ''));
        $subtotal = number_format(max(0.0, (float)($row['subtotal'] ?? 0)), 2, '.', '');
        $shippingFee = number_format(max(0.0, (float)($row['shipping_fee'] ?? 0)), 2, '.', '');
        $totalAmount = number_format(max(0.0, (float)($row['total_amount'] ?? 0)), 2, '.', '');
        $orderStatus = sanitizeOrderTxtField((string)($row['order_status'] ?? 'pending'));
        $paymentStatus = sanitizeOrderTxtField((string)($row['payment_status'] ?? 'unpaid'));
        $createdAt = sanitizeOrderTxtField((string)($row['created_at'] ?? date('Y-m-d H:i:s')));

        $lines[] = implode(' | ', [
            $orderId,
            $orderNumber,
            $customerId,
            $promotionId,
            $discountAmount,
            $orderNote,
            $deliveryMethod,
            $paymentMethod,
            $shippingPhone,
            $shippingAddress,
            $shippingWard,
            $shippingDistrict,
            $shippingCity,
            $subtotal,
            $shippingFee,
            $totalAmount,
            $orderStatus,
            $paymentStatus,
            $createdAt
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Xuất toàn bộ chi tiết đơn hàng hiện có trong bảng order_item ra file data_order_item.txt
 */
function exportOrderItemsFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getOrderItemsTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            order_item_id,
            order_id,
            product_id,
            product_name,
            unit_price,
            quantity
        FROM order_item
        ORDER BY order_item_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Order Item Data (data_order_item.txt)',
        '# Format: order_item_id | order_id | product_id | product_name | unit_price | quantity',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng order_item) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $orderItemId = (int)$row['order_item_id'];
        $orderId = (int)$row['order_id'];
        $productId = ($row['product_id'] !== null && $row['product_id'] !== '')
            ? (string)(int)$row['product_id']
            : '';
        $productName = sanitizeOrderTxtField((string)($row['product_name'] ?? ''));
        $unitPrice = number_format(max(0.0, (float)($row['unit_price'] ?? 0)), 2, '.', '');
        $quantity = max(1, (int)($row['quantity'] ?? 1));

        $lines[] = implode(' | ', [
            $orderItemId,
            $orderId,
            $productId,
            $productName,
            $unitPrice,
            $quantity
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Xuất đồng thời cả bảng orders và order_item ra 2 file data_order.txt & data_order_item.txt
 */
function exportAllOrdersDataToTxt(PDO $conn): void
{
    exportOrdersFromDatabaseToTxt($conn);
    exportOrderItemsFromDatabaseToTxt($conn);
}

/**
 * Đọc và phân tích file data_order.txt
 * Hỗ trợ 19 cột (đầy đủ order_id..created_at) hoặc 18 cột (thêm tay không ghi order_id).
 */
function parseOrdersTxtFile(string $filePath): array
{
    if (!is_file($filePath)) {
        return [];
    }

    $rawLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($rawLines === false) {
        return [];
    }

    $validDeliveries = ['standard', 'express'];
    $validPayments = ['cod', 'bank_transfer', 'e_wallet'];
    $validOrderStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    $validPaymentStatuses = ['unpaid', 'paid', 'failed', 'refunded'];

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

        if (count($parts) >= 19 && is_numeric($parts[0])) {
            $orderId = max(0, (int)$parts[0]);
            $offset = 1;
        } elseif (count($parts) >= 18 && !is_numeric($parts[0])) {
            $orderId = 0;
            $offset = 0;
        } elseif (count($parts) === 18 && is_numeric($parts[0])) {
            // 18 cột có order_id nhưng lược bỏ created_at ở cuối
            $orderId = max(0, (int)$parts[0]);
            $offset = 1;
            $parts[] = date('Y-m-d H:i:s');
        } else {
            continue;
        }

        $orderNumber = normalizeOrderCodeKey($parts[$offset]);
        $customerId = ($parts[$offset + 1] !== '' && is_numeric($parts[$offset + 1]))
            ? max(1, (int)$parts[$offset + 1])
            : null;
        $promotionId = ($parts[$offset + 2] !== '' && is_numeric($parts[$offset + 2]))
            ? max(1, (int)$parts[$offset + 2])
            : null;
        $discountAmount = round(max(0.0, (float)($parts[$offset + 3] !== '' ? $parts[$offset + 3] : 0)), 2);
        $orderNote = $parts[$offset + 4] !== '' ? $parts[$offset + 4] : null;
        $rawDelivery = strtolower($parts[$offset + 5]);
        $deliveryMethod = in_array($rawDelivery, $validDeliveries, true) ? $rawDelivery : 'standard';
        $rawPayment = strtolower($parts[$offset + 6]);
        $paymentMethod = in_array($rawPayment, $validPayments, true) ? $rawPayment : 'cod';
        $shippingPhone = $parts[$offset + 7];
        $shippingAddress = $parts[$offset + 8];
        $shippingWard = $parts[$offset + 9] !== '' ? $parts[$offset + 9] : null;
        $shippingDistrict = $parts[$offset + 10] !== '' ? $parts[$offset + 10] : null;
        $shippingCity = $parts[$offset + 11] !== '' ? $parts[$offset + 11] : null;
        $subtotal = round(max(0.0, (float)($parts[$offset + 12] !== '' ? $parts[$offset + 12] : 0)), 2);
        $shippingFee = round(max(0.0, (float)($parts[$offset + 13] !== '' ? $parts[$offset + 13] : 0)), 2);
        $totalAmount = round(max(0.0, (float)($parts[$offset + 14] !== '' ? $parts[$offset + 14] : ($subtotal + $shippingFee - $discountAmount))), 2);
        $rawOrdStatus = strtolower($parts[$offset + 15]);
        $orderStatus = in_array($rawOrdStatus, $validOrderStatuses, true) ? $rawOrdStatus : 'pending';
        $rawPayStatus = strtolower($parts[$offset + 16]);
        $paymentStatus = in_array($rawPayStatus, $validPaymentStatuses, true) ? $rawPayStatus : 'unpaid';
        $createdAt = ($parts[$offset + 17] ?? '') !== '' ? $parts[$offset + 17] : date('Y-m-d H:i:s');

        if ($orderNumber === '' || $shippingPhone === '' || $shippingAddress === '') {
            continue;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $createdAt)) {
            $createdAt = date('Y-m-d H:i:s');
        } elseif (strlen($createdAt) === 10) {
            $createdAt .= ' 00:00:00';
        }

        $items[] = [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'customer_id' => $customerId,
            'promotion_id' => $promotionId,
            'discount_amount' => $discountAmount,
            'order_note' => $orderNote,
            'delivery_method' => $deliveryMethod,
            'payment_method' => $paymentMethod,
            'shipping_phone' => $shippingPhone,
            'shipping_address' => $shippingAddress,
            'shipping_ward' => $shippingWard,
            'shipping_district' => $shippingDistrict,
            'shipping_city' => $shippingCity,
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total_amount' => $totalAmount,
            'order_status' => $orderStatus,
            'payment_status' => $paymentStatus,
            'created_at' => $createdAt
        ];
    }

    return $items;
}

/**
 * Đọc và phân tích file data_order_item.txt
 * Hỗ trợ 6 cột (có order_item_id) và 5 cột (thêm tay không ghi order_item_id).
 */
function parseOrderItemsTxtFile(string $filePath): array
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

        if (count($parts) >= 6 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $orderItemId = max(0, (int)$parts[0]);
            $orderId = max(0, (int)$parts[1]);
            $productId = ($parts[2] !== '' && is_numeric($parts[2])) ? max(1, (int)$parts[2]) : null;
            $productName = $parts[3];
            $unitPrice = round(max(0.0, (float)$parts[4]), 2);
            $quantity = max(1, (int)$parts[5]);
        } elseif (count($parts) >= 5 && is_numeric($parts[0])) {
            $orderItemId = 0;
            $orderId = max(0, (int)$parts[0]);
            $productId = ($parts[1] !== '' && is_numeric($parts[1])) ? max(1, (int)$parts[1]) : null;
            $productName = $parts[2];
            $unitPrice = round(max(0.0, (float)$parts[3]), 2);
            $quantity = max(1, (int)$parts[4]);
        } else {
            continue;
        }

        if ($orderId <= 0 || $productName === '') {
            continue;
        }

        $items[] = [
            'order_item_id' => $orderItemId,
            'order_id' => $orderId,
            'product_id' => $productId,
            'product_name' => $productName,
            'unit_price' => $unitPrice,
            'quantity' => $quantity
        ];
    }

    return $items;
}

/**
 * Sàng lọc và đồng bộ đơn hàng từ data_order.txt vào bảng orders:
 * - Nếu file chưa tồn tại hoặc đang rỗng 0 byte trong khi DB đã có đơn: tự xuất dữ liệu từ SQL xuống txt.
 * - Kiểm tra theo order_number & order_id để TRÁNH IMPORT TRÙNG 2 LẦN.
 */
function syncOrdersFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getOrdersTxtFilePath();

    if (!is_file($targetFile) || trim((string)@file_get_contents($targetFile)) === '') {
        exportOrdersFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseOrdersTxtFile($targetFile);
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

    $validPromotions = [];
    try {
        foreach ($conn->query("SELECT promotion_id FROM promotion")->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $validPromotions[(int)$pid] = true;
        }
    } catch (PDOException $e) {
    }

    $stmt = $conn->query("
        SELECT
            order_id,
            order_number,
            customer_id,
            promotion_id,
            discount_amount,
            order_note,
            delivery_method,
            payment_method,
            shipping_phone,
            shipping_address,
            shipping_ward,
            shipping_district,
            shipping_city,
            subtotal,
            shipping_fee,
            total_amount,
            order_status,
            payment_status,
            created_at
        FROM `orders`
        ORDER BY order_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByNumber = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['order_id'];
        $existingById[$id] = $row;

        $numKey = normalizeOrderCodeKey((string)$row['order_number']);
        if ($numKey !== '' && !isset($existingByNumber[$numKey])) {
            $existingByNumber[$numKey] = $row;
        }
    }

    $insWithId = $conn->prepare("
        INSERT INTO `orders` (
            order_id, order_number, customer_id, promotion_id, discount_amount,
            order_note, delivery_method, payment_method, shipping_phone, shipping_address,
            shipping_ward, shipping_district, shipping_city, subtotal, shipping_fee,
            total_amount, order_status, payment_status, created_at
        ) VALUES (
            :order_id, :order_number, :customer_id, :promotion_id, :discount_amount,
            :order_note, :delivery_method, :payment_method, :shipping_phone, :shipping_address,
            :shipping_ward, :shipping_district, :shipping_city, :subtotal, :shipping_fee,
            :total_amount, :order_status, :payment_status, :created_at
        )
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO `orders` (
            order_number, customer_id, promotion_id, discount_amount,
            order_note, delivery_method, payment_method, shipping_phone, shipping_address,
            shipping_ward, shipping_district, shipping_city, subtotal, shipping_fee,
            total_amount, order_status, payment_status, created_at
        ) VALUES (
            :order_number, :customer_id, :promotion_id, :discount_amount,
            :order_note, :delivery_method, :payment_method, :shipping_phone, :shipping_address,
            :shipping_ward, :shipping_district, :shipping_city, :subtotal, :shipping_fee,
            :total_amount, :order_status, :payment_status, :created_at
        )
    ");

    $updStmt = $conn->prepare("
        UPDATE `orders`
        SET
            order_number = :order_number,
            customer_id = :customer_id,
            promotion_id = :promotion_id,
            discount_amount = :discount_amount,
            order_note = :order_note,
            delivery_method = :delivery_method,
            payment_method = :payment_method,
            shipping_phone = :shipping_phone,
            shipping_address = :shipping_address,
            shipping_ward = :shipping_ward,
            shipping_district = :shipping_district,
            shipping_city = :shipping_city,
            subtotal = :subtotal,
            shipping_fee = :shipping_fee,
            total_amount = :total_amount,
            order_status = :order_status,
            payment_status = :payment_status,
            created_at = :created_at
        WHERE order_id = :order_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenNumbersInTxt = [];

    foreach ($txtItems as $item) {
        $numKey = normalizeOrderCodeKey($item['order_number']);
        if ($numKey === '' || isset($seenNumbersInTxt[$numKey])) {
            $skipped++;
            continue;
        }
        $seenNumbersInTxt[$numKey] = true;

        $safeCustomerId = ($item['customer_id'] !== null && isset($validCustomers[$item['customer_id']]))
            ? $item['customer_id']
            : null;
        $safePromotionId = ($item['promotion_id'] !== null && isset($validPromotions[$item['promotion_id']]))
            ? $item['promotion_id']
            : null;

        $matchedRow = null;
        if (isset($existingByNumber[$numKey])) {
            $matchedRow = $existingByNumber[$numKey];
        } elseif ($item['order_id'] > 0 && isset($existingById[$item['order_id']])) {
            $matchedRow = $existingById[$item['order_id']];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['order_id'];

            $dbCust = ($matchedRow['customer_id'] !== null && $matchedRow['customer_id'] !== '')
                ? (int)$matchedRow['customer_id']
                : null;
            $dbPromo = ($matchedRow['promotion_id'] !== null && $matchedRow['promotion_id'] !== '')
                ? (int)$matchedRow['promotion_id']
                : null;
            $dbNote = ($matchedRow['order_note'] !== null && trim((string)$matchedRow['order_note']) !== '')
                ? trim((string)$matchedRow['order_note'])
                : null;
            $dbWard = ($matchedRow['shipping_ward'] !== null && trim((string)$matchedRow['shipping_ward']) !== '')
                ? trim((string)$matchedRow['shipping_ward'])
                : null;
            $dbDist = ($matchedRow['shipping_district'] !== null && trim((string)$matchedRow['shipping_district']) !== '')
                ? trim((string)$matchedRow['shipping_district'])
                : null;
            $dbCity = ($matchedRow['shipping_city'] !== null && trim((string)$matchedRow['shipping_city']) !== '')
                ? trim((string)$matchedRow['shipping_city'])
                : null;

            $isSame = normalizeOrderCodeKey((string)$matchedRow['order_number']) === $numKey
                && $dbCust === $safeCustomerId
                && $dbPromo === $safePromotionId
                && abs((float)$matchedRow['discount_amount'] - $item['discount_amount']) < 0.005
                && $dbNote === $item['order_note']
                && strtolower(trim((string)$matchedRow['delivery_method'])) === $item['delivery_method']
                && strtolower(trim((string)$matchedRow['payment_method'])) === $item['payment_method']
                && trim((string)$matchedRow['shipping_phone']) === $item['shipping_phone']
                && trim((string)$matchedRow['shipping_address']) === $item['shipping_address']
                && $dbWard === $item['shipping_ward']
                && $dbDist === $item['shipping_district']
                && $dbCity === $item['shipping_city']
                && abs((float)$matchedRow['subtotal'] - $item['subtotal']) < 0.005
                && abs((float)$matchedRow['shipping_fee'] - $item['shipping_fee']) < 0.005
                && abs((float)$matchedRow['total_amount'] - $item['total_amount']) < 0.005
                && strtolower(trim((string)$matchedRow['order_status'])) === $item['order_status']
                && strtolower(trim((string)$matchedRow['payment_status'])) === $item['payment_status']
                && trim((string)$matchedRow['created_at']) === $item['created_at'];

            if ($isSame) {
                $skipped++;
                continue;
            }

            $oldNumKey = normalizeOrderCodeKey((string)$matchedRow['order_number']);

            $updStmt->execute([
                ':order_number' => $item['order_number'],
                ':customer_id' => $safeCustomerId,
                ':promotion_id' => $safePromotionId,
                ':discount_amount' => $item['discount_amount'],
                ':order_note' => $item['order_note'],
                ':delivery_method' => $item['delivery_method'],
                ':payment_method' => $item['payment_method'],
                ':shipping_phone' => $item['shipping_phone'],
                ':shipping_address' => $item['shipping_address'],
                ':shipping_ward' => $item['shipping_ward'],
                ':shipping_district' => $item['shipping_district'],
                ':shipping_city' => $item['shipping_city'],
                ':subtotal' => $item['subtotal'],
                ':shipping_fee' => $item['shipping_fee'],
                ':total_amount' => $item['total_amount'],
                ':order_status' => $item['order_status'],
                ':payment_status' => $item['payment_status'],
                ':created_at' => $item['created_at'],
                ':order_id' => $matchedId
            ]);

            if ($oldNumKey !== '' && isset($existingByNumber[$oldNumKey])) {
                unset($existingByNumber[$oldNumKey]);
            }

            $updatedRow = array_merge($item, [
                'order_id' => $matchedId,
                'customer_id' => $safeCustomerId,
                'promotion_id' => $safePromotionId
            ]);
            $existingById[$matchedId] = $updatedRow;
            $existingByNumber[$numKey] = $updatedRow;
            $updated++;
            continue;
        }

        $params = [
            ':order_number' => $item['order_number'],
            ':customer_id' => $safeCustomerId,
            ':promotion_id' => $safePromotionId,
            ':discount_amount' => $item['discount_amount'],
            ':order_note' => $item['order_note'],
            ':delivery_method' => $item['delivery_method'],
            ':payment_method' => $item['payment_method'],
            ':shipping_phone' => $item['shipping_phone'],
            ':shipping_address' => $item['shipping_address'],
            ':shipping_ward' => $item['shipping_ward'],
            ':shipping_district' => $item['shipping_district'],
            ':shipping_city' => $item['shipping_city'],
            ':subtotal' => $item['subtotal'],
            ':shipping_fee' => $item['shipping_fee'],
            ':total_amount' => $item['total_amount'],
            ':order_status' => $item['order_status'],
            ':payment_status' => $item['payment_status'],
            ':created_at' => $item['created_at']
        ];

        if ($item['order_id'] > 0 && !isset($existingById[$item['order_id']])) {
            $params[':order_id'] = $item['order_id'];
            $insWithId->execute($params);
            $newId = (int)$item['order_id'];
        } else {
            $insAutoId->execute($params);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = array_merge($item, [
            'order_id' => $newId,
            'customer_id' => $safeCustomerId,
            'promotion_id' => $safePromotionId
        ]);
        $existingById[$newId] = $newRow;
        $existingByNumber[$numKey] = $newRow;
        $inserted++;
    }

    if ($needRewriteIds) {
        exportOrdersFromDatabaseToTxt($conn, $targetFile);
    }

    syncCustomerPointsForExistingOrders($conn);

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}

/**
 * Tự động cộng điểm tích lũy (1,000 VNĐ = 1 point) cho các đơn hàng hợp lệ của customer
 * chưa được ghi nhận trong bảng point_transaction (chống cộng trùng theo order_id).
 */
function syncCustomerPointsForExistingOrders(PDO $conn): void
{
    try {
        $uncredited = $conn->query("
            SELECT o.order_id, o.order_number, o.customer_id, o.total_amount
            FROM `orders` o
            INNER JOIN customer c ON c.customer_id = o.customer_id
            WHERE o.customer_id IS NOT NULL
              AND o.promotion_id IS NULL
              AND COALESCE(o.discount_amount, 0) <= 0
              AND o.order_status <> 'cancelled'
              AND o.total_amount >= 1000
              AND NOT EXISTS (
                  SELECT 1
                  FROM point_transaction pt
                  WHERE pt.customer_id = o.customer_id
                    AND pt.order_id = o.order_id
              )
            ORDER BY o.order_id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($uncredited)) {
            return;
        }

        $updCust = $conn->prepare("
            UPDATE customer
            SET loyalty_points = loyalty_points + :pts
            WHERE customer_id = :cid
        ");
        $getBal = $conn->prepare("
            SELECT COALESCE(loyalty_points, 0)
            FROM customer
            WHERE customer_id = :cid
            LIMIT 1
        ");
        $insTx = $conn->prepare("
            INSERT INTO point_transaction (customer_id, order_id, points, balance_after, description)
            VALUES (:cid, :oid, :pts, :bal, :desc)
        ");

        foreach ($uncredited as $ord) {
            $pts = max(0, (int)floor(((float)$ord['total_amount']) / 1000));
            if ($pts <= 0) {
                continue;
            }
            $cid = (int)$ord['customer_id'];
            $oid = (int)$ord['order_id'];
            $num = (string)$ord['order_number'];

            $updCust->execute([':pts' => $pts, ':cid' => $cid]);
            $getBal->execute([':cid' => $cid]);
            $bal = max(0, (int)$getBal->fetchColumn());

            $insTx->execute([
                ':cid' => $cid,
                ':oid' => $oid,
                ':pts' => $pts,
                ':bal' => $bal,
                ':desc' => "Tích điểm đơn hàng #{$num} (1,000đ = 1 pt)"
            ]);
        }
    } catch (PDOException $e) {
        // Bỏ qua nếu bảng point_transaction chưa được khởi tạo
    }
}

/**
 * Sàng lọc và đồng bộ chi tiết đơn hàng từ data_order_item.txt vào bảng order_item:
 * - Nếu file chưa tồn tại hoặc đang rỗng 0 byte: tự xuất dữ liệu từ SQL xuống txt.
 * - Kiểm tra theo order_item_id và tổ hợp (order_id + product_id + product_name) để TRÁNH IMPORT TRÙNG 2 LẦN.
 */
function syncOrderItemsFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getOrderItemsTxtFilePath();

    if (!is_file($targetFile) || trim((string)@file_get_contents($targetFile)) === '') {
        exportOrderItemsFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseOrderItemsTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $validOrders = [];
    foreach ($conn->query("SELECT order_id FROM `orders`")->fetchAll(PDO::FETCH_COLUMN) as $oid) {
        $validOrders[(int)$oid] = true;
    }

    $validProductsById = [];
    $validProductsByName = [];
    foreach ($conn->query("SELECT product_id, name FROM product")->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $pid = (int)$pr['product_id'];
        $validProductsById[$pid] = true;
        $nk = normalizeOrderItemNameKey((string)$pr['name']);
        if ($nk !== '' && !isset($validProductsByName[$nk])) {
            $validProductsByName[$nk] = $pid;
        }
    }

    $stmt = $conn->query("
        SELECT order_item_id, order_id, product_id, product_name, unit_price, quantity
        FROM order_item
        ORDER BY order_item_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByComposite = [];

    $makeCompositeKey = static function (int $orderId, ?int $productId, string $productName): string {
        return $orderId . '::' . ($productId ?? 0) . '::' . normalizeOrderItemNameKey($productName);
    };

    foreach ($dbRows as $row) {
        $id = (int)$row['order_item_id'];
        $oid = (int)$row['order_id'];
        $pid = ($row['product_id'] !== null && $row['product_id'] !== '') ? (int)$row['product_id'] : null;
        $existingById[$id] = $row;

        $compKey = $makeCompositeKey($oid, $pid, (string)$row['product_name']);
        if (!isset($existingByComposite[$compKey])) {
            $existingByComposite[$compKey] = $row;
        }
    }

    $insWithId = $conn->prepare("
        INSERT INTO order_item (order_item_id, order_id, product_id, product_name, unit_price, quantity)
        VALUES (:order_item_id, :order_id, :product_id, :product_name, :unit_price, :quantity)
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO order_item (order_id, product_id, product_name, unit_price, quantity)
        VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity)
    ");

    $updStmt = $conn->prepare("
        UPDATE order_item
        SET
            order_id = :order_id,
            product_id = :product_id,
            product_name = :product_name,
            unit_price = :unit_price,
            quantity = :quantity
        WHERE order_item_id = :order_item_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenKeysInTxt = [];

    foreach ($txtItems as $item) {
        $orderId = (int)$item['order_id'];
        if (!isset($validOrders[$orderId])) {
            $skipped++;
            continue;
        }

        $safeProductId = null;
        if ($item['product_id'] !== null && isset($validProductsById[$item['product_id']])) {
            $safeProductId = $item['product_id'];
        } else {
            $nk = normalizeOrderItemNameKey($item['product_name']);
            if ($nk !== '' && isset($validProductsByName[$nk])) {
                $safeProductId = $validProductsByName[$nk];
            }
        }

        $dedupKey = $item['order_item_id'] > 0
            ? 'id:' . $item['order_item_id']
            : 'comp:' . $makeCompositeKey($orderId, $safeProductId, $item['product_name']);

        if (isset($seenKeysInTxt[$dedupKey])) {
            $skipped++;
            continue;
        }
        $seenKeysInTxt[$dedupKey] = true;

        $compKey = $makeCompositeKey($orderId, $safeProductId, $item['product_name']);

        $matchedRow = null;
        if ($item['order_item_id'] > 0 && isset($existingById[$item['order_item_id']])) {
            $matchedRow = $existingById[$item['order_item_id']];
        } elseif (isset($existingByComposite[$compKey])) {
            $matchedRow = $existingByComposite[$compKey];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['order_item_id'];
            $dbPid = ($matchedRow['product_id'] !== null && $matchedRow['product_id'] !== '')
                ? (int)$matchedRow['product_id']
                : null;

            $isSame = (int)$matchedRow['order_id'] === $orderId
                && $dbPid === $safeProductId
                && trim((string)$matchedRow['product_name']) === $item['product_name']
                && abs((float)$matchedRow['unit_price'] - $item['unit_price']) < 0.005
                && (int)$matchedRow['quantity'] === (int)$item['quantity'];

            if ($isSame) {
                $skipped++;
                continue;
            }

            $updStmt->execute([
                ':order_id' => $orderId,
                ':product_id' => $safeProductId,
                ':product_name' => $item['product_name'],
                ':unit_price' => $item['unit_price'],
                ':quantity' => $item['quantity'],
                ':order_item_id' => $matchedId
            ]);

            $updatedRow = [
                'order_item_id' => $matchedId,
                'order_id' => $orderId,
                'product_id' => $safeProductId,
                'product_name' => $item['product_name'],
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity']
            ];
            $existingById[$matchedId] = $updatedRow;
            $existingByComposite[$compKey] = $updatedRow;
            $updated++;
            continue;
        }

        if ($item['order_item_id'] > 0 && !isset($existingById[$item['order_item_id']])) {
            $insWithId->execute([
                ':order_item_id' => $item['order_item_id'],
                ':order_id' => $orderId,
                ':product_id' => $safeProductId,
                ':product_name' => $item['product_name'],
                ':unit_price' => $item['unit_price'],
                ':quantity' => $item['quantity']
            ]);
            $newId = (int)$item['order_item_id'];
        } else {
            $insAutoId->execute([
                ':order_id' => $orderId,
                ':product_id' => $safeProductId,
                ':product_name' => $item['product_name'],
                ':unit_price' => $item['unit_price'],
                ':quantity' => $item['quantity']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = [
            'order_item_id' => $newId,
            'order_id' => $orderId,
            'product_id' => $safeProductId,
            'product_name' => $item['product_name'],
            'unit_price' => $item['unit_price'],
            'quantity' => $item['quantity']
        ];
        $existingById[$newId] = $newRow;
        $existingByComposite[$compKey] = $newRow;
        $inserted++;
    }

    if ($needRewriteIds) {
        exportOrderItemsFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}
