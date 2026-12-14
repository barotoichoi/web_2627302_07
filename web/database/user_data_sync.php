<?php

/**
 * UniStationery - Bộ đồng bộ 2 chiều dữ liệu người dùng giữa MySQL (bảng user)
 * và file văn bản web/database/data/data_users.txt
 */

function getUsersTxtFilePath(): string
{
    return __DIR__ . '/data/data_users.txt';
}

function sanitizeUserTxtField(string $value): string
{
    $clean = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], $value);
    return trim($clean);
}

function normalizeUserKey(string $value): string
{
    $collapsed = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    return function_exists('mb_strtolower')
        ? mb_strtolower($collapsed, 'UTF-8')
        : strtolower($collapsed);
}

/**
 * Xuất toàn bộ người dùng hiện có trong bảng user ra file data_users.txt
 * Tự động gọi mỗi khi Đăng ký / Thêm mới / Cập nhật / Xóa user trên Database.
 */
function exportUsersFromDatabaseToTxt(PDO $conn, ?string $filePath = null): void
{
    $targetFile = $filePath ?? getUsersTxtFilePath();
    $dir = dirname($targetFile);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $stmt = $conn->query("
        SELECT
            user_id,
            account,
            password_hash,
            name,
            email,
            phone,
            account_type
        FROM `user`
        ORDER BY user_id ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [
        '# ==============================================================================',
        '# UniStationery - User Data (data_users.txt)',
        '# Format: user_id | account | password_hash | name | email | phone | account_type',
        '# Tự động đồng bộ 2 chiều giữa Database (bảng user) và file .txt',
        '# ==============================================================================',
        ''
    ];

    foreach ($rows as $row) {
        $id = (int)$row['user_id'];
        $account = sanitizeUserTxtField((string)($row['account'] ?? ''));
        $passwordHash = sanitizeUserTxtField((string)($row['password_hash'] ?? ''));
        $name = sanitizeUserTxtField((string)($row['name'] ?? ''));
        $email = sanitizeUserTxtField((string)($row['email'] ?? ''));
        $phone = sanitizeUserTxtField((string)($row['phone'] ?? ''));
        $rawRole = strtolower(trim((string)($row['account_type'] ?? 'customer')));
        $accountType = in_array($rawRole, ['admin', 'customer'], true) ? $rawRole : 'customer';

        $lines[] = implode(' | ', [
            $id,
            $account,
            $passwordHash,
            $name,
            $email,
            $phone,
            $accountType
        ]);
    }

    $content = implode(PHP_EOL, $lines) . PHP_EOL;
    file_put_contents($targetFile, $content, LOCK_EX);
}

/**
 * Đọc và phân tích từng dòng user từ file data_users.txt
 * Hỗ trợ cả định dạng 7 cột (có user_id) và 6 cột (thêm tay không cần ghi user_id).
 */
function parseUsersTxtFile(string $filePath): array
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

        if (count($parts) >= 7 && is_numeric($parts[0])) {
            $userId = max(0, (int)$parts[0]);
            $account = $parts[1];
            $passwordHash = $parts[2];
            $name = $parts[3] !== '' ? $parts[3] : $parts[1];
            $email = $parts[4] !== '' ? $parts[4] : null;
            $phone = $parts[5] !== '' ? $parts[5] : null;
            $rawRole = strtolower($parts[6]);
            $accountType = in_array($rawRole, ['admin', 'customer'], true) ? $rawRole : 'customer';
        } elseif (count($parts) >= 6) {
            $userId = 0;
            $account = $parts[0];
            $passwordHash = $parts[1];
            $name = $parts[2] !== '' ? $parts[2] : $parts[0];
            $email = $parts[3] !== '' ? $parts[3] : null;
            $phone = $parts[4] !== '' ? $parts[4] : null;
            $rawRole = strtolower($parts[5]);
            $accountType = in_array($rawRole, ['admin', 'customer'], true) ? $rawRole : 'customer';
        } else {
            continue;
        }

        if ($account === '' || $passwordHash === '') {
            continue;
        }

        $items[] = [
            'user_id' => $userId,
            'account' => $account,
            'password_hash' => $passwordHash,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'account_type' => $accountType
        ];
    }

    return $items;
}

/**
 * Sàng lọc người dùng đang có trong Database và đồng bộ từ data_users.txt:
 * - Kiểm tra theo account, user_id và email để TRÁNH IMPORT TRÙNG 2 LẦN.
 * - Nếu user chưa có trong DB: tự động INSERT (và tạo bản ghi customer nếu account_type = customer).
 * - Nếu user đã có nhưng thông tin trong file .txt được chỉnh sửa khác DB: tự động UPDATE.
 */
function syncUsersFromTxtToDatabase(PDO $conn, ?string $filePath = null): array
{
    $targetFile = $filePath ?? getUsersTxtFilePath();

    // Nếu chưa có file txt nhưng DB đang có dữ liệu thì tự xuất file txt lần đầu
    if (!is_file($targetFile)) {
        exportUsersFromDatabaseToTxt($conn, $targetFile);
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $txtItems = parseUsersTxtFile($targetFile);
    if (empty($txtItems)) {
        return ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $stmt = $conn->query("
        SELECT user_id, account, password_hash, name, email, phone, account_type
        FROM `user`
        ORDER BY user_id ASC
    ");
    $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];
    $existingByAccount = [];
    $existingByEmail = [];

    foreach ($dbRows as $row) {
        $id = (int)$row['user_id'];
        $existingById[$id] = $row;

        $accKey = normalizeUserKey((string)$row['account']);
        if ($accKey !== '' && !isset($existingByAccount[$accKey])) {
            $existingByAccount[$accKey] = $row;
        }

        $emailKey = $row['email'] !== null && trim((string)$row['email']) !== ''
            ? normalizeUserKey((string)$row['email'])
            : '';
        if ($emailKey !== '' && !isset($existingByEmail[$emailKey])) {
            $existingByEmail[$emailKey] = $row;
        }
    }

    // Lấy danh sách user_id đã có trong bảng customer để tự động bổ sung khi cần
    $existingCustomerUserIds = [];
    try {
        $custRows = $conn->query("SELECT user_id FROM customer")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($custRows as $cuid) {
            $existingCustomerUserIds[(int)$cuid] = true;
        }
    } catch (PDOException $e) {
        // Bỏ qua nếu bảng customer chưa được tạo
    }

    $insWithId = $conn->prepare("
        INSERT INTO `user` (user_id, account, password_hash, name, email, phone, account_type)
        VALUES (:user_id, :account, :password_hash, :name, :email, :phone, :account_type)
    ");

    $insAutoId = $conn->prepare("
        INSERT INTO `user` (account, password_hash, name, email, phone, account_type)
        VALUES (:account, :password_hash, :name, :email, :phone, :account_type)
    ");

    $updStmt = $conn->prepare("
        UPDATE `user`
        SET
            account = :account,
            password_hash = :password_hash,
            name = :name,
            email = :email,
            phone = :phone,
            account_type = :account_type
        WHERE user_id = :user_id
    ");

    $insCustomerStmt = $conn->prepare("
        INSERT INTO customer (user_id, loyalty_points)
        VALUES (:user_id, 0)
    ");

    $inserted = 0;
    $updated = 0;
    $skipped = 0;
    $needRewriteIds = false;
    $seenAccountsInTxt = [];
    $seenEmailsInTxt = [];

    foreach ($txtItems as $item) {
        $accKey = normalizeUserKey($item['account']);
        $emailKey = $item['email'] !== null ? normalizeUserKey($item['email']) : '';

        // Chống trùng lặp ngay bên trong file .txt
        if ($accKey === '' || isset($seenAccountsInTxt[$accKey])) {
            $skipped++;
            continue;
        }
        if ($emailKey !== '' && isset($seenEmailsInTxt[$emailKey])) {
            $skipped++;
            continue;
        }

        $seenAccountsInTxt[$accKey] = true;
        if ($emailKey !== '') {
            $seenEmailsInTxt[$emailKey] = true;
        }

        // Sàng lọc user đã tồn tại trong DB (ưu tiên khớp theo account -> user_id -> email)
        $matchedRow = null;
        if (isset($existingByAccount[$accKey])) {
            $matchedRow = $existingByAccount[$accKey];
        } elseif ($item['user_id'] > 0 && isset($existingById[$item['user_id']])) {
            $candidate = $existingById[$item['user_id']];
            $emailConflict = $emailKey !== ''
                && isset($existingByEmail[$emailKey])
                && (int)$existingByEmail[$emailKey]['user_id'] !== (int)$candidate['user_id'];
            if (!$emailConflict) {
                $matchedRow = $candidate;
            }
        } elseif ($emailKey !== '' && isset($existingByEmail[$emailKey])) {
            $matchedRow = $existingByEmail[$emailKey];
        }

        if ($matchedRow !== null) {
            $matchedId = (int)$matchedRow['user_id'];

            // Đảm bảo user thuộc nhóm customer luôn có bản ghi trong bảng customer
            if ($item['account_type'] === 'customer' && !isset($existingCustomerUserIds[$matchedId])) {
                try {
                    $insCustomerStmt->execute([':user_id' => $matchedId]);
                    $existingCustomerUserIds[$matchedId] = true;
                } catch (PDOException $e) {
                    // Bỏ qua nếu đã tồn tại hoặc bảng customer chưa sẵn sàng
                }
            }

            // Tránh lỗi trùng UNIQUE(email) nếu email mới đang thuộc về một user_id khác
            $targetEmail = $item['email'];
            if (
                $emailKey !== ''
                && isset($existingByEmail[$emailKey])
                && (int)$existingByEmail[$emailKey]['user_id'] !== $matchedId
            ) {
                $targetEmail = $matchedRow['email'] !== null && trim((string)$matchedRow['email']) !== ''
                    ? trim((string)$matchedRow['email'])
                    : null;
            }

            // Tránh lỗi trùng UNIQUE(account) nếu account mới đang thuộc về một user_id khác
            $targetAccount = $item['account'];
            if (
                isset($existingByAccount[$accKey])
                && (int)$existingByAccount[$accKey]['user_id'] !== $matchedId
            ) {
                $targetAccount = trim((string)$matchedRow['account']);
            }

            $dbEmail = $matchedRow['email'] !== null && trim((string)$matchedRow['email']) !== ''
                ? trim((string)$matchedRow['email'])
                : null;
            $dbPhone = $matchedRow['phone'] !== null && trim((string)$matchedRow['phone']) !== ''
                ? trim((string)$matchedRow['phone'])
                : null;

            $sameAccount = trim((string)$matchedRow['account']) === $targetAccount;
            $samePass = (string)$matchedRow['password_hash'] === $item['password_hash'];
            $sameName = trim((string)$matchedRow['name']) === $item['name'];
            $sameEmail = $dbEmail === $targetEmail;
            $samePhone = $dbPhone === $item['phone'];
            $sameRole = strtolower(trim((string)$matchedRow['account_type'])) === $item['account_type'];

            if ($sameAccount && $samePass && $sameName && $sameEmail && $samePhone && $sameRole) {
                $skipped++;
                continue;
            }

            $oldAccKey = normalizeUserKey((string)$matchedRow['account']);
            $oldEmailKey = $dbEmail !== null ? normalizeUserKey($dbEmail) : '';

            $updStmt->execute([
                ':account' => $targetAccount,
                ':password_hash' => $item['password_hash'],
                ':name' => $item['name'],
                ':email' => $targetEmail,
                ':phone' => $item['phone'],
                ':account_type' => $item['account_type'],
                ':user_id' => $matchedId
            ]);

            if ($oldAccKey !== '' && isset($existingByAccount[$oldAccKey])) {
                unset($existingByAccount[$oldAccKey]);
            }
            if ($oldEmailKey !== '' && isset($existingByEmail[$oldEmailKey])) {
                unset($existingByEmail[$oldEmailKey]);
            }

            $updatedRow = [
                'user_id' => $matchedId,
                'account' => $targetAccount,
                'password_hash' => $item['password_hash'],
                'name' => $item['name'],
                'email' => $targetEmail,
                'phone' => $item['phone'],
                'account_type' => $item['account_type']
            ];
            $existingById[$matchedId] = $updatedRow;
            $existingByAccount[normalizeUserKey($targetAccount)] = $updatedRow;
            if ($targetEmail !== null) {
                $existingByEmail[normalizeUserKey($targetEmail)] = $updatedRow;
            }
            $updated++;
            continue;
        }

        // Chưa tồn tại trong DB -> INSERT mới
        if ($item['user_id'] > 0 && !isset($existingById[$item['user_id']])) {
            $insWithId->execute([
                ':user_id' => $item['user_id'],
                ':account' => $item['account'],
                ':password_hash' => $item['password_hash'],
                ':name' => $item['name'],
                ':email' => $item['email'],
                ':phone' => $item['phone'],
                ':account_type' => $item['account_type']
            ]);
            $newId = (int)$item['user_id'];
        } else {
            $insAutoId->execute([
                ':account' => $item['account'],
                ':password_hash' => $item['password_hash'],
                ':name' => $item['name'],
                ':email' => $item['email'],
                ':phone' => $item['phone'],
                ':account_type' => $item['account_type']
            ]);
            $newId = (int)$conn->lastInsertId();
            $needRewriteIds = true;
        }

        if ($item['account_type'] === 'customer' && !isset($existingCustomerUserIds[$newId])) {
            try {
                $insCustomerStmt->execute([':user_id' => $newId]);
                $existingCustomerUserIds[$newId] = true;
            } catch (PDOException $e) {
                // Bỏ qua nếu bảng customer chưa sẵn sàng
            }
        }

        $newRow = [
            'user_id' => $newId,
            'account' => $item['account'],
            'password_hash' => $item['password_hash'],
            'name' => $item['name'],
            'email' => $item['email'],
            'phone' => $item['phone'],
            'account_type' => $item['account_type']
        ];
        $existingById[$newId] = $newRow;
        $existingByAccount[$accKey] = $newRow;
        if ($emailKey !== '') {
            $existingByEmail[$emailKey] = $newRow;
        }
        $inserted++;
    }

    // Nếu có dòng thêm tay chưa gắn user_id trong file txt, cập nhật lại user_id chuẩn từ DB vào file txt
    if ($needRewriteIds) {
        exportUsersFromDatabaseToTxt($conn, $targetFile);
    }

    return [
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped
    ];
}
