<?php

/**
 * UniStationery - Bộ đồng bộ 2 chiều dữ liệu khuyến mãi giữa MySQL (bảng promotion)
 * và file văn bản web/database/data/data_promotions.txt
 */

function getPromotionsTxtFilePath(): string
{
    return __DIR__ . '/data/data_promotions.txt';
}

function sanitizePromotionTxtField(string $value): string
{
    $clean = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $value);
    return trim($clean);
}

function normalizePromotionCodeKey(string $code): string
{
    $collapsed = preg_replace('/\s+/u', '', trim($code)) ?? trim($code);
    return function_exists('mb_strtoupper')
        ? mb_strtoupper($collapsed, 'UTF-8')
        : strtoupper($collapsed);
}

/**
 * Xuất toàn bộ khuyến mãi hiện có trong bảng promotion ra file data_promotions.txt
 * Tự động gọi mỗi khi Thêm mới / Cập nhật / Xóa promotion trên Database.
 */
function exportPromotionsFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getPromotionsTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            promotion_id,
            promotion_code,
            promotion_name,
            description,
            discount_type,
            discount_value,
            max_discount,
            min_order_amount,
            usage_limit,
            used_count,
            start_date,
            end_date,
            status
        FROM promotion
        ORDER BY promotion_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - Promotion Data (data_promotions.txt)',
        '# Format: promotion_id | promotion_code | promotion_name | description | discount_type | discount_value | max_discount | min_order_amount | usage_limit | used_count | start_date | end_date | status',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng promotion) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $id = (int)$row['promotion_id'];
        $code = sanitizePromotionTxtField(strtoupper((string)($row['promotion_code'] ?? '')));
        $name = sanitizePromotionTxtField((string)($row['promotion_name'] ?? ''));
        $desc = sanitizePromotionTxtField((string)($row['description'] ?? ''));
        $rawType = strtolower(trim((string)($row['discount_type'] ?? 'percent')));
        $type = in_array($rawType, ['percent', 'fixed'], true) ? $rawType : 'percent';
        $value = number_format(max(0.0, (float)($row['discount_value'] ?? 0)), 2, '.', '');
        $maxDiscount = ($row['max_discount'] !== null && $row['max_discount'] !== '')
            ? number_format(max(0.0, (float)$row['max_discount']), 2, '.', '')
            : '';
        $minOrder = number_format(max(0.0, (float)($row['min_order_amount'] ?? 0)), 2, '.', '');
        $usageLimit = ($row['usage_limit'] !== null && $row['usage_limit'] !== '')
            ? (string)max(0, (int)$row['usage_limit'])
            : '';
        $usedCount = max(0, (int)($row['used_count'] ?? 0));
        $startDate = sanitizePromotionTxtField((string)($row['start_date'] ?? date('Y-m-d')));
        $endDate = sanitizePromotionTxtField((string)($row['end_date'] ?? date('Y-m-d')));
        $status = !empty($row['status']) ? 1 : 0;

        $lines[] = implode(' | ', [
            $id,
            $code,
            $name,
            $desc,
            $type,
            $value,
            $maxDiscount,
            $minOrder,
            $usageLimit,
            $usedCount,
            $startDate,
            $endDate,
            $status
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Đọc và phân tích từng dòng promotion từ file data_promotions.txt
 * Hỗ trợ cả định dạng 13 cột (có promotion_id) và 12 cột (thêm tay không cần ghi promotion_id).
 */
function parsePromotionsTxtFile(string $filePath): array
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

        // Loại bỏ BOM UTF-8 nếu có ở đầu file
        $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $trimmed) ?? $trimmed;
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $trimmed));

        if (count($parts) >= 13 && is_numeric($parts[0])) {
            $promotionId = max(0, (int)$parts[0]);
            $offset = 1;
        } elseif (count($parts) >= 12) {
            $promotionId = 0;
            $offset = 0;
        } else {
            continue;
        }

        $code = normalizePromotionCodeKey($parts[$offset]);
        $name = $parts[$offset + 1];
        $description = $parts[$offset + 2] !== '' ? $parts[$offset + 2] : null;
        $rawType = strtolower($parts[$offset + 3]);
        $discountType = in_array($rawType, ['percent', 'fixed'], true) ? $rawType : 'percent';
        $discountValue = round(max(0.0, (float)$parts[$offset + 4]), 2);
        $maxDiscount = ($parts[$offset + 5] !== '' && is_numeric($parts[$offset + 5]))
            ? round(max(0.0, (float)$parts[$offset + 5]), 2)
            : null;
        $minOrderAmount = round(max(0.0, (float)($parts[$offset + 6] !== '' ? $parts[$offset + 6] : 0)), 2);
        $usageLimit = ($parts[$offset + 7] !== '' && is_numeric($parts[$offset + 7]))
            ? max(0, (int)$parts[$offset + 7])
            : null;
        $usedCount = max(0, (int)($parts[$offset + 8] !== '' ? $parts[$offset + 8] : 0));
        $startDate = $parts[$offset + 9];
        $endDate = $parts[$offset + 10];
        $rawStatus = strtolower($parts[$offset + 11]);
        $status = in_array($rawStatus, ['1', 'true', 'active', 'yes'], true) ? 1 : 0;

        if ($code === '' || $name === '') {
            continue;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) || $endDate < $startDate) {
            $endDate = $startDate;
        }

        $items[] = [
            'promotion_id' => $promotionId,
            'promotion_code' => $code,
            'promotion_name' => $name,
            'description' => $description,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'max_discount' => $maxDiscount,
            'min_order_amount' => $minOrderAmount,
            'usage_limit' => $usageLimit,
            'used_count' => $usedCount,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status
        ];
    }

    return $items;
}

/**
 * Sàng lọc khuyến mãi đang có trong Database và đồng bộ từ data_promotions.txt:
 * - Kiểm tra theo promotion_code và promotion_id để TRÁNH IMPORT TRÙNG 2 LẦN.
 * - Nếu chưa có trong DB: tự động INSERT.
 * - Nếu đã có nhưng thông tin trong file .txt thay đổi: tự động UPDATE.
 */
function syncPromotionsFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getPromotionsTxtFilePath();

    if (!is_file($targetFile)) {
        exportPromotionsFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parsePromotionsTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $stmt = $conn->query("
        SELECT
            promotion_id,
            promotion_code,
            promotion_name,
            description,
            discount_type,
            discount_value,
            max_discount,
            min_order_amount,
            usage_limit,
            used_count,
            start_date,
            end_date,
            status
        FROM promotion
        ORDER BY promotion_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByCode = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['promotion_id'];
        $existingById[$id] = $row;

        $codeKey = normalizePromotionCodeKey((string)$row['promotion_code']);
        if ($codeKey !== '' && !isset($existingByCode[$codeKey])) {
            $existingByCode[$codeKey] = $row;
        }
    }

    $insWithId = $conn->prepare("
        INSERT INTO promotion (
            promotion_id,
            promotion_code,
            promotion_name,
            description,
            discount_type,
            discount_value,
            max_discount,
            min_order_amount,
            usage_limit,
            used_count,
            start_date,
            end_date,
            status
        ) VALUES (
            :promotion_id,
            :promotion_code,
            :promotion_name,
            :description,
            :discount_type,
            :discount_value,
            :max_discount,
            :min_order_amount,
            :usage_limit,
            :used_count,
            :start_date,
            :end_date,
            :status
        )
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO promotion (
            promotion_code,
            promotion_name,
            description,
            discount_type,
            discount_value,
            max_discount,
            min_order_amount,
            usage_limit,
            used_count,
            start_date,
            end_date,
            status
        ) VALUES (
            :promotion_code,
            :promotion_name,
            :description,
            :discount_type,
            :discount_value,
            :max_discount,
            :min_order_amount,
            :usage_limit,
            :used_count,
            :start_date,
            :end_date,
            :status
        )
    ");

    $updStmt = $conn->prepare("
        UPDATE promotion
        SET
            promotion_code = :promotion_code,
            promotion_name = :promotion_name,
            description = :description,
            discount_type = :discount_type,
            discount_value = :discount_value,
            max_discount = :max_discount,
            min_order_amount = :min_order_amount,
            usage_limit = :usage_limit,
            used_count = :used_count,
            start_date = :start_date,
            end_date = :end_date,
            status = :status
        WHERE promotion_id = :promotion_id
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenCodesInTxt = [];

    foreach ($txtItems as $item) {
        $codeKey = normalizePromotionCodeKey($item['promotion_code']);
        if ($codeKey === '' || isset($seenCodesInTxt[$codeKey])) {
            $skipped++;
            continue;
        }
        $seenCodesInTxt[$codeKey] = true;

        $matchedRow = null;
        if (isset($existingByCode[$codeKey])) {
            $matchedRow = $existingByCode[$codeKey];
        } elseif ($item['promotion_id'] > 0 && isset($existingById[$item['promotion_id']])) {
            $matchedRow = $existingById[$item['promotion_id']];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['promotion_id'];

            $dbDesc = ($matchedRow['description'] !== null && trim((string)$matchedRow['description']) !== '')
                ? trim((string)$matchedRow['description'])
                : null;
            $dbMax = ($matchedRow['max_discount'] !== null && $matchedRow['max_discount'] !== '')
                ? round((float)$matchedRow['max_discount'], 2)
                : null;
            $dbLimit = ($matchedRow['usage_limit'] !== null && $matchedRow['usage_limit'] !== '')
                ? (int)$matchedRow['usage_limit']
                : null;

            $sameCode = normalizePromotionCodeKey((string)$matchedRow['promotion_code']) === $codeKey;
            $sameName = trim((string)$matchedRow['promotion_name']) === $item['promotion_name'];
            $sameDesc = $dbDesc === $item['description'];
            $sameType = strtolower(trim((string)$matchedRow['discount_type'])) === $item['discount_type'];
            $sameVal = abs((float)$matchedRow['discount_value'] - (float)$item['discount_value']) < 0.005;
            $sameMax = ($dbMax === null && $item['max_discount'] === null)
                || ($dbMax !== null && $item['max_discount'] !== null && abs($dbMax - $item['max_discount']) < 0.005);
            $sameMin = abs((float)$matchedRow['min_order_amount'] - (float)$item['min_order_amount']) < 0.005;
            $sameLimit = $dbLimit === $item['usage_limit'];
            $sameUsed = (int)$matchedRow['used_count'] === (int)$item['used_count'];
            $sameStart = trim((string)$matchedRow['start_date']) === $item['start_date'];
            $sameEnd = trim((string)$matchedRow['end_date']) === $item['end_date'];
            $sameStatus = ((int)!empty($matchedRow['status'])) === (int)$item['status'];

            if (
                $sameCode && $sameName && $sameDesc && $sameType && $sameVal
                && $sameMax && $sameMin && $sameLimit && $sameUsed
                && $sameStart && $sameEnd && $sameStatus
            ) {
                $skipped++;
                continue;
            }

            $oldCodeKey = normalizePromotionCodeKey((string)$matchedRow['promotion_code']);

            $updStmt->execute([
                ':promotion_code' => $item['promotion_code'],
                ':promotion_name' => $item['promotion_name'],
                ':description' => $item['description'],
                ':discount_type' => $item['discount_type'],
                ':discount_value' => $item['discount_value'],
                ':max_discount' => $item['max_discount'],
                ':min_order_amount' => $item['min_order_amount'],
                ':usage_limit' => $item['usage_limit'],
                ':used_count' => $item['used_count'],
                ':start_date' => $item['start_date'],
                ':end_date' => $item['end_date'],
                ':status' => $item['status'],
                ':promotion_id' => $matchedId
            ]);

            if ($oldCodeKey !== '' && isset($existingByCode[$oldCodeKey])) {
                unset($existingByCode[$oldCodeKey]);
            }

            $updatedRow = array_merge($item, ['promotion_id' => $matchedId]);
            $existingById[$matchedId] = $updatedRow;
            $existingByCode[$codeKey] = $updatedRow;
            $updated++;
            continue;
        }

        if ($item['promotion_id'] > 0 && !isset($existingById[$item['promotion_id']])) {
            $insWithId->execute([
                ':promotion_id' => $item['promotion_id'],
                ':promotion_code' => $item['promotion_code'],
                ':promotion_name' => $item['promotion_name'],
                ':description' => $item['description'],
                ':discount_type' => $item['discount_type'],
                ':discount_value' => $item['discount_value'],
                ':max_discount' => $item['max_discount'],
                ':min_order_amount' => $item['min_order_amount'],
                ':usage_limit' => $item['usage_limit'],
                ':used_count' => $item['used_count'],
                ':start_date' => $item['start_date'],
                ':end_date' => $item['end_date'],
                ':status' => $item['status']
            ]);
            $newId = (int)$item['promotion_id'];
        } else {
            $insAutoId->execute([
                ':promotion_code' => $item['promotion_code'],
                ':promotion_name' => $item['promotion_name'],
                ':description' => $item['description'],
                ':discount_type' => $item['discount_type'],
                ':discount_value' => $item['discount_value'],
                ':max_discount' => $item['max_discount'],
                ':min_order_amount' => $item['min_order_amount'],
                ':usage_limit' => $item['usage_limit'],
                ':used_count' => $item['used_count'],
                ':start_date' => $item['start_date'],
                ':end_date' => $item['end_date'],
                ':status' => $item['status']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        $newRow = array_merge($item, ['promotion_id' => $newId]);
        $existingById[$newId] = $newRow;
        $existingByCode[$codeKey] = $newRow;
        $inserted++;
    }

    if ($needRewriteIds) {
        exportPromotionsFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}
