<?php

/**
 * UniStationery - Bộ đồng bộ 2 chiều dữ liệu sản phẩm giữa MySQL (bảng product)
 * và file văn bản web/database/data/data_products.txt
 */

function getProductsTxtFilePath(): string
{
    return __DIR__ . '/data/data_products.txt';
}

function sanitizeTxtField(string $value): string
{
    $clean = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $value);
    return trim($clean);
}

function normalizeProductNameKey(string $name): string
{
    $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);
    return function_exists('mb_strtolower')
        ? mb_strtolower($collapsed, 'UTF-8')
        : strtolower($collapsed);
}

/**
 * Xuất toàn bộ sản phẩm hiện có trong bảng product ra file data_products.txt
 * Tự động gọi mỗi khi Thêm mới / Cập nhật / Xóa sản phẩm trên Database.
 */
function exportProductsFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getProductsTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            product_id,
            name,
            category,
            price,
            stock,
            image_url
        FROM product
        ORDER BY product_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Product Data (data_products.txt)',
        '# Format: product_id | name | category | price | stock | image_url',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng product) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $id = (int)$row['product_id'];
        $name = sanitizeTxtField((string)($row['name'] ?? ''));
        $category = sanitizeTxtField((string)($row['category'] ?? ''));
        $price = number_format((float)($row['price'] ?? 0), 2, '.', '');
        $stock = max(0, (int)($row['stock'] ?? 0));
        $imageUrl = sanitizeTxtField((string)($row['image_url'] ?? ''));

        $lines[] = implode(' | ', [$id, $name, $category, $price, $stock, $imageUrl]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Đọc và phân tích từng dòng sản phẩm từ file data_products.txt
 * Hỗ trợ cả định dạng 6 cột (có product_id) và 5 cột (thêm tay không cần ghi id).
 */
function parseProductsTxtFile(string $filePath): array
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
        // Bỏ qua dòng trống hoặc dòng ghi chú bắt đầu bằng #
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        // Loại bỏ BOM UTF-8 nếu có ở đầu file
        $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed) ?? $trimmed;
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $trimmed));

        if (count($parts) >= 6 && is_numeric($parts[0])) {
            $productId = max(0, (int)$parts[0]);
            $name = $parts[1];
            $category = $parts[2];
            $price = max(0.0, (float)$parts[3]);
            $stock = max(0, (int)$parts[4]);
            $imageUrl = $parts[5] !== '' ? $parts[5] : null;
        } elseif (count($parts) >= 5) {
            $productId = 0;
            $name = $parts[0];
            $category = $parts[1];
            $price = max(0.0, (float)$parts[2]);
            $stock = max(0, (int)$parts[3]);
            $imageUrl = $parts[4] !== '' ? $parts[4] : null;
        } else {
            continue;
        }

        if ($name === '' || $category === '') {
            continue;
        }

        $items[] = [
            'product_id' => $productId,
            'name' => $name,
            'category' => $category,
            'price' => round($price, 2),
            'stock' => $stock,
            'image_url' => $imageUrl
        ];
    }

    return $items;
}

/**
 * Sàng lọc sản phẩm đang có trong Database và đồng bộ từ data_products.txt:
 * - Luôn kiểm tra cả theo product_id lẫn tên sản phẩm (name) để TRÁNH IMPORT 2 LẦN.
 * - Nếu sản phẩm chưa có trong DB: tự động INSERT.
 * - Nếu sản phẩm đã có nhưng thông tin trong file .txt được chỉnh sửa khác DB: tự động UPDATE.
 */
function syncProductsFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getProductsTxtFilePath();

    // Nếu chưa có file txt nhưng DB đang có dữ liệu thì tự xuất file txt lần đầu
    if (!is_file($targetFile)) {
        exportProductsFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseProductsTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    // Lấy toàn bộ sản phẩm hiện có trong bảng product để sàng lọc
    $stmt = $conn->query("
        SELECT product_id, name, category, price, stock, image_url
        FROM product
        ORDER BY product_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByName = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['product_id'];
        $existingById[$id] = $row;

        $nameKey = normalizeProductNameKey((string)$row['name']);
        if ($nameKey !== '' && !isset($existingByName[$nameKey])) {
            $existingByName[$nameKey] = $row;
        }
    }

    $insWithId = $conn->prepare("
        INSERT INTO product (product_id, name, category, price, stock, image_url)
        VALUES (:product_id, :name, :category, :price, :stock, :image_url)
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO product (name, category, price, stock, image_url)
        VALUES (:name, :category, :price, :stock, :image_url)
    ");

    $updStmt = $conn->prepare("
        UPDATE product
        SET
            product_id = :new_product_id,
            name = :name,
            category = :category,
            price = :price,
            stock = :stock,
            image_url = :image_url
        WHERE product_id = :old_product_id
    ");

    $moveIdStmt = $conn->prepare("
        UPDATE product
        SET product_id = :new_id
        WHERE product_id = :old_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenNamesInTxt = [];
    $syncedProductIds = [];

    foreach ($txtItems as $item) {
        $nameKey = normalizeProductNameKey($item['name']);

        // Chống trùng lặp ngay bên trong file .txt nếu người dùng vô tình paste 2 dòng giống nhau
        if ($nameKey !== '' && isset($seenNamesInTxt[$nameKey])) {
            $skipped++;
            continue;
        }
        if ($nameKey !== '') {
            $seenNamesInTxt[$nameKey] = true;
        }

        // Sàng lọc sản phẩm đã tồn tại trong DB (khớp theo ID hoặc theo Tên sản phẩm)
        $matchedRow = null;
        if ($item['product_id'] > 0 && isset($existingById[$item['product_id']])) {
            $matchedRow = $existingById[$item['product_id']];
        } elseif ($nameKey !== '' && isset($existingByName[$nameKey])) {
            $matchedRow = $existingByName[$nameKey];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['product_id'];
            $targetId = $item['product_id'] > 0 ? (int)$item['product_id'] : $matchedId;

            // Đã tồn tại -> KHÔNG import lần 2! Chỉ cập nhật nếu ID hoặc thông tin trong file txt khác DB
            $sameId = $matchedId === $targetId;
            $sameName = trim((string)$matchedRow['name']) === $item['name'];
            $sameCat = trim((string)$matchedRow['category']) === $item['category'];
            $samePrice = abs((float)$matchedRow['price'] - (float)$item['price']) < 0.005;
            $sameStock = (int)$matchedRow['stock'] === (int)$item['stock'];
            $dbImg = $matchedRow['image_url'] !== null && $matchedRow['image_url'] !== ''
                ? trim((string)$matchedRow['image_url'])
                : null;
            $sameImg = $dbImg === $item['image_url'];

            if ($sameId && $sameName && $sameCat && $samePrice && $sameStock && $sameImg) {
                $syncedProductIds[$matchedId] = true;
                $skipped++;
                continue;
            }

            // Nếu targetId đang bị một dòng khác chiếm chỗ, dời tạm dòng đó sang ID trống để tránh đụng PK
            if (!$sameId && isset($existingById[$targetId])) {
                $occupant = $existingById[$targetId];
                $tempId = max(array_keys($existingById)) + 1;
                $moveIdStmt->execute([
                    ':new_id' => $tempId,
                    ':old_id' => $targetId
                ]);
                unset($existingById[$targetId]);
                $occupant['product_id'] = $tempId;
                $existingById[$tempId] = $occupant;
                $occNameKey = normalizeProductNameKey((string)($occupant['name'] ?? ''));
                if ($occNameKey !== '' && isset($existingByName[$occNameKey]) && (int)$existingByName[$occNameKey]['product_id'] === $targetId) {
                    $existingByName[$occNameKey] = $occupant;
                }
            }

            $updStmt->execute([
                ':new_product_id' => $targetId,
                ':name' => $item['name'],
                ':category' => $item['category'],
                ':price' => $item['price'],
                ':stock' => $item['stock'],
                ':image_url' => $item['image_url'],
                ':old_product_id' => $matchedId
            ]);

            if (!$sameId) {
                unset($existingById[$matchedId]);
            }

            $updatedRow = [
                'product_id' => $targetId,
                'name' => $item['name'],
                'category' => $item['category'],
                'price' => $item['price'],
                'stock' => $item['stock'],
                'image_url' => $item['image_url']
            ];
            $existingById[$targetId] = $updatedRow;
            if ($nameKey !== '') {
                $existingByName[$nameKey] = $updatedRow;
            }
            $syncedProductIds[$targetId] = true;
            $updated++;
            continue;
        }

        // Chưa tồn tại trong DB -> INSERT mới
        if ($item['product_id'] > 0 && !isset($existingById[$item['product_id']])) {
            $insWithId->execute([
                ':product_id' => $item['product_id'],
                ':name' => $item['name'],
                ':category' => $item['category'],
                ':price' => $item['price'],
                ':stock' => $item['stock'],
                ':image_url' => $item['image_url']
            ]);
            $newId = (int)$item['product_id'];
        } else {
            $insAutoId->execute([
                ':name' => $item['name'],
                ':category' => $item['category'],
                ':price' => $item['price'],
                ':stock' => $item['stock'],
                ':image_url' => $item['image_url']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = [
            'product_id' => $newId,
            'name' => $item['name'],
            'category' => $item['category'],
            'price' => $item['price'],
            'stock' => $item['stock'],
            'image_url' => $item['image_url']
        ];
        $existingById[$newId] = $newRow;
        if ($nameKey !== '') {
            $existingByName[$nameKey] = $newRow;
        }
        $syncedProductIds[$newId] = true;
        $inserted++;
    }

    // Đồng bộ chiều xóa: dọn các dòng trong bảng product không còn nằm trong data_products.txt
    foreach ($existingById as $dbPid => $dbRow) {
        if (isset($syncedProductIds[$dbPid])) {
            continue;
        }
        try {
            $delStale = $conn->prepare("DELETE FROM product WHERE product_id = :id");
            $delStale->execute([':id' => $dbPid]);
        } catch (PDOException $e) {
            // Bỏ qua nếu đang bị ràng buộc khóa ngoại RESTRICT từ cart_item
        }
    }

    // Nếu có dòng thêm tay chưa gắn ID trong file txt, cập nhật lại ID chuẩn từ DB vào file txt
    if ($needRewriteIds) {
        exportProductsFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}
