<?php
// Loại bỏ khoảng trắng thừa trước thẻ <?php từ file cấu hình
ob_start();
require_once __DIR__ . '/../../config/database.php';
if (trim((string)ob_get_contents()) === '') {
    ob_end_clean();
} else {
    ob_end_flush();
}

// Chọn database unistationary
$conn->exec("USE `$dbname`");

require_once __DIR__ . '/../database/promotion_data_sync.php';

/**
 * Lấy toàn bộ danh sách khuyến mãi từ bảng promotion
 */
function getAllPromotions(PDO $conn): array
{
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

    foreach ($rows as &$row) {
        $row['promotion_id'] = (int)$row['promotion_id'];
        $row['discount_value'] = (float)$row['discount_value'];
        $row['max_discount'] = ($row['max_discount'] !== null && $row['max_discount'] !== '')
            ? (float)$row['max_discount']
            : null;
        $row['min_order_amount'] = (float)$row['min_order_amount'];
        $row['usage_limit'] = ($row['usage_limit'] !== null && $row['usage_limit'] !== '')
            ? (int)$row['usage_limit']
            : null;
        $row['used_count'] = (int)$row['used_count'];
        $row['status'] = !empty($row['status']) ? 1 : 0;
    }
    unset($row);

    return $rows;
}

// Chỉ chạy JSON API khi file promotions.php được gọi trực tiếp qua HTTP
$promoScriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$promoCurrentFile = realpath(__FILE__);

if ($promoScriptFile !== false && $promoCurrentFile !== false && strcasecmp($promoScriptFile, $promoCurrentFile) === 0) {
    header('Content-Type: application/json; charset=utf-8');

    function respondPromotions(bool $success, string $message = '', array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo json_encode([
            'success' => $success,
            'message' => $message,
            ...$data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $currentRole = $_SESSION['user']['account_type'] ?? $_SESSION['user']['role'] ?? '';

    if ($method !== 'GET' && $currentRole !== 'admin') {
        respondPromotions(false, 'Admin only.', [], 403);
    }

    try {
        // GET: Lấy danh sách khuyến mãi
        if ($method === 'GET') {
            respondPromotions(true, 'Promotions loaded.', [
                'promotions' => getAllPromotions($conn)
            ]);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            respondPromotions(false, 'Invalid request data.', [], 400);
        }

        // POST: Thêm khuyến mãi mới
        if ($method === 'POST') {
            $code = normalizePromotionCodeKey((string)($data['promotion_code'] ?? ''));
            $name = trim((string)($data['promotion_name'] ?? ''));
            $description = trim((string)($data['description'] ?? ''));
            $discountType = strtolower(trim((string)($data['discount_type'] ?? 'percent')));
            $discountValue = isset($data['discount_value']) ? (float)$data['discount_value'] : -1;
            $rawMax = $data['max_discount'] ?? null;
            $maxDiscount = ($rawMax !== null && $rawMax !== '' && is_numeric($rawMax))
                ? (float)$rawMax
                : null;
            $minOrder = isset($data['min_order_amount']) && $data['min_order_amount'] !== ''
                ? (float)$data['min_order_amount']
                : 0.0;
            $rawLimit = $data['usage_limit'] ?? null;
            $usageLimit = ($rawLimit !== null && $rawLimit !== '' && is_numeric($rawLimit))
                ? (int)$rawLimit
                : null;
            $startDate = trim((string)($data['start_date'] ?? ''));
            $endDate = trim((string)($data['end_date'] ?? ''));
            $status = isset($data['status']) ? (!empty($data['status']) ? 1 : 0) : 1;

            if ($code === '' || $name === '') {
                respondPromotions(false, 'Please enter promotion code and name.', [], 400);
            }

            if (!in_array($discountType, ['percent', 'fixed'], true)) {
                respondPromotions(false, 'Invalid discount type.', [], 400);
            }

            if ($discountValue <= 0 || ($discountType === 'percent' && $discountValue > 100)) {
                respondPromotions(
                    false,
                    $discountType === 'percent'
                        ? 'Percent discount must be greater than 0 and at most 100%.'
                        : 'Discount amount must be greater than 0.',
                    [],
                    400
                );
            }

            if ($maxDiscount !== null && $maxDiscount < 0) {
                respondPromotions(false, 'Max discount cannot be negative.', [], 400);
            }

            if ($minOrder < 0) {
                respondPromotions(false, 'Minimum order amount cannot be negative.', [], 400);
            }

            if ($usageLimit !== null && $usageLimit < 1) {
                respondPromotions(false, 'Usage limit must be at least 1 (or leave blank for unlimited).', [], 400);
            }

            if (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
                || $endDate < $startDate
            ) {
                respondPromotions(false, 'Invalid date range (End Date must be on or after Start Date).', [], 400);
            }

            if ($discountType === 'fixed') {
                $maxDiscount = null;
            }

            try {
                $stmt = $conn->prepare("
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
                        0,
                        :start_date,
                        :end_date,
                        :status
                    )
                ");

                $stmt->execute([
                    ':promotion_code' => $code,
                    ':promotion_name' => $name,
                    ':description' => $description !== '' ? $description : null,
                    ':discount_type' => $discountType,
                    ':discount_value' => round($discountValue, 2),
                    ':max_discount' => $maxDiscount !== null ? round($maxDiscount, 2) : null,
                    ':min_order_amount' => round($minOrder, 2),
                    ':usage_limit' => $usageLimit,
                    ':start_date' => $startDate,
                    ':end_date' => $endDate,
                    ':status' => $status
                ]);

                $newId = (int)$conn->lastInsertId();

                // Tự động đồng bộ ra file data_promotions.txt
                exportPromotionsFromDatabaseToTxt($conn);

                respondPromotions(true, 'Promotion added successfully.', [
                    'promotion_id' => $newId
                ], 201);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    respondPromotions(false, 'Promotion code already exists.', [], 409);
                }
                throw $e;
            }
        }

        // PUT: Cập nhật khuyến mãi (hoặc bật/tắt nhanh status)
        if ($method === 'PUT') {
            $id = (int)($data['promotion_id'] ?? $data['id'] ?? 0);
            if ($id <= 0) {
                respondPromotions(false, 'Invalid promotion ID.', [], 400);
            }

            // Hỗ trợ bật/tắt nhanh trạng thái khuyến mãi
            if (!empty($data['toggle_status_only'])) {
                $newStatus = !empty($data['status']) ? 1 : 0;
                $stmt = $conn->prepare("UPDATE promotion SET status = :status WHERE promotion_id = :id");
                $stmt->execute([':status' => $newStatus, ':id' => $id]);

                exportPromotionsFromDatabaseToTxt($conn);
                respondPromotions(true, 'Promotion status updated.');
            }

            $code = normalizePromotionCodeKey((string)($data['promotion_code'] ?? ''));
            $name = trim((string)($data['promotion_name'] ?? ''));
            $description = trim((string)($data['description'] ?? ''));
            $discountType = strtolower(trim((string)($data['discount_type'] ?? 'percent')));
            $discountValue = isset($data['discount_value']) ? (float)$data['discount_value'] : -1;
            $rawMax = $data['max_discount'] ?? null;
            $maxDiscount = ($rawMax !== null && $rawMax !== '' && is_numeric($rawMax))
                ? (float)$rawMax
                : null;
            $minOrder = isset($data['min_order_amount']) && $data['min_order_amount'] !== ''
                ? (float)$data['min_order_amount']
                : 0.0;
            $rawLimit = $data['usage_limit'] ?? null;
            $usageLimit = ($rawLimit !== null && $rawLimit !== '' && is_numeric($rawLimit))
                ? (int)$rawLimit
                : null;
            $startDate = trim((string)($data['start_date'] ?? ''));
            $endDate = trim((string)($data['end_date'] ?? ''));
            $status = isset($data['status']) ? (!empty($data['status']) ? 1 : 0) : 1;

            if ($code === '' || $name === '') {
                respondPromotions(false, 'Please enter promotion code and name.', [], 400);
            }

            if (!in_array($discountType, ['percent', 'fixed'], true)) {
                respondPromotions(false, 'Invalid discount type.', [], 400);
            }

            if ($discountValue <= 0 || ($discountType === 'percent' && $discountValue > 100)) {
                respondPromotions(
                    false,
                    $discountType === 'percent'
                        ? 'Percent discount must be greater than 0 and at most 100%.'
                        : 'Discount amount must be greater than 0.',
                    [],
                    400
                );
            }

            if ($maxDiscount !== null && $maxDiscount < 0) {
                respondPromotions(false, 'Max discount cannot be negative.', [], 400);
            }

            if ($minOrder < 0) {
                respondPromotions(false, 'Minimum order amount cannot be negative.', [], 400);
            }

            if ($usageLimit !== null && $usageLimit < 1) {
                respondPromotions(false, 'Usage limit must be at least 1 (or leave blank for unlimited).', [], 400);
            }

            if (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
                || $endDate < $startDate
            ) {
                respondPromotions(false, 'Invalid date range (End Date must be on or after Start Date).', [], 400);
            }

            if ($discountType === 'fixed') {
                $maxDiscount = null;
            }

            try {
                $stmt = $conn->prepare("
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
                        start_date = :start_date,
                        end_date = :end_date,
                        status = :status
                    WHERE promotion_id = :id
                ");

                $stmt->execute([
                    ':promotion_code' => $code,
                    ':promotion_name' => $name,
                    ':description' => $description !== '' ? $description : null,
                    ':discount_type' => $discountType,
                    ':discount_value' => round($discountValue, 2),
                    ':max_discount' => $maxDiscount !== null ? round($maxDiscount, 2) : null,
                    ':min_order_amount' => round($minOrder, 2),
                    ':usage_limit' => $usageLimit,
                    ':start_date' => $startDate,
                    ':end_date' => $endDate,
                    ':status' => $status,
                    ':id' => $id
                ]);

                // Tự động đồng bộ ra file data_promotions.txt
                exportPromotionsFromDatabaseToTxt($conn);

                respondPromotions(true, 'Promotion updated successfully.');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    respondPromotions(false, 'Promotion code already exists.', [], 409);
                }
                throw $e;
            }
        }

        // DELETE: Xóa khuyến mãi
        if ($method === 'DELETE') {
            $id = (int)($data['promotion_id'] ?? $data['id'] ?? 0);
            if ($id <= 0) {
                respondPromotions(false, 'Invalid promotion ID.', [], 400);
            }

            $stmt = $conn->prepare("DELETE FROM promotion WHERE promotion_id = :id");
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                respondPromotions(false, 'Promotion not found.', [], 404);
            }

            // Tự động đồng bộ ra file data_promotions.txt
            exportPromotionsFromDatabaseToTxt($conn);

            respondPromotions(true, 'Promotion deleted successfully.');
        }

        respondPromotions(false, 'Method not allowed.', [], 405);
    } catch (PDOException $e) {
        respondPromotions(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}
