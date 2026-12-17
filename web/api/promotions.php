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

require_once __DIR__ . '/users.php';
require_once __DIR__ . '/../database/promotion_data_sync.php';

/**
 * Đảm bảo bảng customer_promotion (lưu các mã khuyến mãi khách đã đổi bằng điểm) đã tồn tại
 */
function ensureCustomerPromotionTable(PDO $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    // Kiểm tra bằng SELECT (không chạy DDL khi bảng đã tồn tại để tránh MySQL tự động implicit commit transaction)
    $existsStmt = $conn->query("
        SELECT 1
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'customer_promotion'
        LIMIT 1
    ");
    if ($existsStmt && $existsStmt->fetchColumn() !== false) {
        $checked = true;
        return;
    }

    if ($conn->inTransaction()) {
        return;
    }

    $conn->exec("
        CREATE TABLE IF NOT EXISTS customer_promotion (
            customer_promotion_id INT(11) NOT NULL AUTO_INCREMENT,
            customer_id INT(11) NOT NULL,
            promotion_id INT(11) NOT NULL,
            points_spent INT(11) NOT NULL DEFAULT 0,
            is_used TINYINT(1) NOT NULL DEFAULT 0,
            order_id INT(11) DEFAULT NULL,
            redeemed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            used_at TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (customer_promotion_id),
            KEY idx_cp_customer (customer_id),
            KEY idx_cp_promotion (promotion_id),
            CONSTRAINT fk_cp_customer FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_cp_promotion FOREIGN KEY (promotion_id) REFERENCES promotion(promotion_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_cp_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $checked = true;
}

/**
 * Tính số điểm cần để đổi 1 mã khuyến mãi theo quy tắc quy đổi 1,000 VNĐ = 1 point
 */
function getPromotionPointsCost(array $promo): int
{
    $type = strtolower((string)($promo['discount_type'] ?? 'percent'));
    $value = max(0.0, (float)($promo['discount_value'] ?? 0));
    $maxDiscount = ($promo['max_discount'] !== null && $promo['max_discount'] !== '')
        ? max(0.0, (float)$promo['max_discount'])
        : 0.0;
    $minOrder = max(0.0, (float)($promo['min_order_amount'] ?? 0));

    if ($type === 'fixed') {
        return max(1, (int)ceil($value / 1000));
    }

    if ($maxDiscount > 0) {
        return max(1, (int)ceil($maxDiscount / 1000));
    }

    if ($minOrder > 0 && $value > 0) {
        return max(1, (int)ceil(($minOrder * $value / 100) / 1000));
    }

    return max(10, (int)round($value));
}

/**
 * Lấy điểm tích lũy hiện tại của user
 */
function getCustomerLoyaltyPointsByUserId(PDO $conn, int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    $stmt = $conn->prepare("SELECT COALESCE(loyalty_points, 0) FROM customer WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $userId]);
    $pts = $stmt->fetchColumn();

    return $pts !== false ? max(0, (int)$pts) : 0;
}

/**
 * Lấy danh sách các mã khuyến mãi đang active để hiển thị trong hộp Đổi điểm
 */
function getActiveRedeemablePromotions(PDO $conn, int $userId = 0): array
{
    ensureCustomerPromotionTable($conn);

    $ownedCountsByPromoId = [];
    if ($userId > 0) {
        $ownStmt = $conn->prepare("
            SELECT cp.promotion_id, COUNT(*) AS cnt
            FROM customer_promotion cp
            INNER JOIN customer cu ON cu.customer_id = cp.customer_id
            WHERE cu.user_id = :uid
              AND cp.is_used = 0
            GROUP BY cp.promotion_id
        ");
        $ownStmt->execute([':uid' => $userId]);
        foreach ($ownStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ownedCountsByPromoId[(int)$r['promotion_id']] = (int)$r['cnt'];
        }
    }

    $today = date('Y-m-d');
    $stmt = $conn->prepare("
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
        WHERE status = 1
          AND start_date <= :today_start
          AND end_date >= :today_end
          AND (usage_limit IS NULL OR used_count < usage_limit)
        ORDER BY promotion_id ASC
    ");
    $stmt->execute([
        ':today_start' => $today,
        ':today_end' => $today
    ]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $list = [];
    foreach ($rows as $row) {
        $pid = (int)$row['promotion_id'];
        $list[] = [
            'promotion_id' => $pid,
            'promotion_code' => (string)$row['promotion_code'],
            'promotion_name' => (string)$row['promotion_name'],
            'description' => $row['description'] ?? '',
            'discount_type' => (string)$row['discount_type'],
            'discount_value' => (float)$row['discount_value'],
            'max_discount' => ($row['max_discount'] !== null && $row['max_discount'] !== '') ? (float)$row['max_discount'] : null,
            'min_order_amount' => (float)$row['min_order_amount'],
            'usage_limit' => ($row['usage_limit'] !== null && $row['usage_limit'] !== '') ? (int)$row['usage_limit'] : null,
            'used_count' => (int)$row['used_count'],
            'start_date' => (string)$row['start_date'],
            'end_date' => (string)$row['end_date'],
            'points_cost' => getPromotionPointsCost($row),
            'owned_count' => $ownedCountsByPromoId[$pid] ?? 0
        ];
    }

    return $list;
}

/**
 * Lấy danh sách các mã khuyến mãi khách hàng đang sở hữu (chưa dùng và mã vẫn đang active)
 */
function getCustomerOwnedPromotions(PDO $conn, int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    ensureCustomerPromotionTable($conn);
    $today = date('Y-m-d');

    $stmt = $conn->prepare("
        SELECT
            cp.customer_promotion_id,
            cp.promotion_id,
            cp.points_spent,
            cp.redeemed_at,
            p.promotion_code,
            p.promotion_name,
            p.description,
            p.discount_type,
            p.discount_value,
            p.max_discount,
            p.min_order_amount,
            p.start_date,
            p.end_date
        FROM customer_promotion cp
        INNER JOIN customer cu ON cu.customer_id = cp.customer_id
        INNER JOIN promotion p ON p.promotion_id = cp.promotion_id
        WHERE cu.user_id = :uid
          AND cp.is_used = 0
          AND p.status = 1
          AND p.start_date <= :today_start
          AND p.end_date >= :today_end
          AND (p.usage_limit IS NULL OR p.used_count < p.usage_limit)
        ORDER BY cp.customer_promotion_id DESC
    ");
    $stmt->execute([
        ':uid' => $userId,
        ':today_start' => $today,
        ':today_end' => $today
    ]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $owned = [];
    foreach ($rows as $row) {
        $owned[] = [
            'customer_promotion_id' => (int)$row['customer_promotion_id'],
            'promotion_id' => (int)$row['promotion_id'],
            'promotion_code' => (string)$row['promotion_code'],
            'promotion_name' => (string)$row['promotion_name'],
            'description' => $row['description'] ?? '',
            'discount_type' => (string)$row['discount_type'],
            'discount_value' => (float)$row['discount_value'],
            'max_discount' => ($row['max_discount'] !== null && $row['max_discount'] !== '') ? (float)$row['max_discount'] : null,
            'min_order_amount' => (float)$row['min_order_amount'],
            'start_date' => (string)$row['start_date'],
            'end_date' => (string)$row['end_date'],
            'points_spent' => (int)$row['points_spent'],
            'redeemed_at' => (string)$row['redeemed_at']
        ];
    }

    return $owned;
}

/**
 * Đánh dấu 1 voucher đang sở hữu của khách là đã dùng khi đặt đơn thành công
 */
function markCustomerOwnedPromotionUsed(
    PDO $conn,
    int $customerId,
    int $promotionId,
    int $orderId,
    int $preferredCustomerPromotionId = 0
): void {
    if ($customerId <= 0 || $promotionId <= 0) {
        return;
    }

    $targetCpId = 0;
    if ($preferredCustomerPromotionId > 0) {
        $chk = $conn->prepare("
            SELECT customer_promotion_id
            FROM customer_promotion
            WHERE customer_promotion_id = :cpid
              AND customer_id = :cid
              AND promotion_id = :pid
              AND is_used = 0
            LIMIT 1
            FOR UPDATE
        ");
        $chk->execute([
            ':cpid' => $preferredCustomerPromotionId,
            ':cid' => $customerId,
            ':pid' => $promotionId
        ]);
        $found = $chk->fetchColumn();
        if ($found !== false) {
            $targetCpId = (int)$found;
        }
    }

    if ($targetCpId <= 0) {
        $fallback = $conn->prepare("
            SELECT customer_promotion_id
            FROM customer_promotion
            WHERE customer_id = :cid
              AND promotion_id = :pid
              AND is_used = 0
            ORDER BY customer_promotion_id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $fallback->execute([
            ':cid' => $customerId,
            ':pid' => $promotionId
        ]);
        $found = $fallback->fetchColumn();
        if ($found !== false) {
            $targetCpId = (int)$found;
        }
    }

    if ($targetCpId > 0) {
        $upd = $conn->prepare("
            UPDATE customer_promotion
            SET is_used = 1,
                order_id = :oid,
                used_at = CURRENT_TIMESTAMP
            WHERE customer_promotion_id = :cpid
        ");
        $upd->execute([
            ':oid' => $orderId > 0 ? $orderId : null,
            ':cpid' => $targetCpId
        ]);
    }
}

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

/**
 * Kiểm tra mã khuyến mãi có áp dụng được cho đơn hàng với subtotal cho trước hay không
 * và tính số tiền được giảm.
 * Trả về: ['valid' => bool, 'message' => string, 'promotion' => ?array, 'discount' => float]
 * $forUpdate = true để khóa dòng (SELECT ... FOR UPDATE) khi đang trong transaction đặt hàng.
 */
function validatePromotionForOrder(PDO $conn, string $rawCode, float $subtotal, bool $forUpdate = false): array
{
    $code = normalizePromotionCodeKey($rawCode);
    $fail = fn(string $msg) => ['valid' => false, 'message' => $msg, 'promotion' => null, 'discount' => 0.0];

    if ($code === '') {
        return $fail('Vui lòng nhập mã khuyến mãi.');
    }

    $sql = "
        SELECT promotion_id, promotion_code, promotion_name, description, discount_type,
               discount_value, max_discount, min_order_amount, usage_limit, used_count,
               start_date, end_date, status
        FROM promotion
        WHERE promotion_code = :code
        LIMIT 1
    " . ($forUpdate ? ' FOR UPDATE' : '');
    $stmt = $conn->prepare($sql);
    $stmt->execute([':code' => $code]);
    $promo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$promo) {
        return $fail('Mã khuyến mãi không tồn tại.');
    }
    if (empty($promo['status'])) {
        return $fail('Mã khuyến mãi hiện không còn hoạt động.');
    }

    $today = date('Y-m-d');
    if ($today < (string)$promo['start_date']) {
        return $fail('Mã khuyến mãi chưa đến thời gian áp dụng (từ ' . $promo['start_date'] . ').');
    }
    if ($today > (string)$promo['end_date']) {
        return $fail('Mã khuyến mãi đã hết hạn.');
    }

    $usageLimit = ($promo['usage_limit'] !== null && $promo['usage_limit'] !== '') ? (int)$promo['usage_limit'] : null;
    if ($usageLimit !== null && (int)$promo['used_count'] >= $usageLimit) {
        return $fail('Mã khuyến mãi đã hết lượt sử dụng.');
    }

    $minOrder = (float)$promo['min_order_amount'];
    if ($subtotal < $minOrder) {
        return $fail('Đơn hàng cần tối thiểu ' . number_format($minOrder, 0, '.', ',') . ' VNĐ để dùng mã này.');
    }

    $value = (float)$promo['discount_value'];
    $maxDiscount = ($promo['max_discount'] !== null && $promo['max_discount'] !== '') ? (float)$promo['max_discount'] : null;

    if ($promo['discount_type'] === 'percent') {
        $discount = $subtotal * $value / 100;
        if ($maxDiscount !== null && $maxDiscount > 0) {
            $discount = min($discount, $maxDiscount);
        }
    } else {
        $discount = $value;
    }
    $discount = round(max(0, min($discount, $subtotal)), 2);

    return [
        'valid' => true,
        'message' => 'Áp dụng mã khuyến mãi thành công!',
        'promotion' => [
            'promotion_id' => (int)$promo['promotion_id'],
            'promotion_code' => (string)$promo['promotion_code'],
            'promotion_name' => (string)$promo['promotion_name'],
            'description' => $promo['description'],
            'discount_type' => (string)$promo['discount_type'],
            'discount_value' => $value,
            'max_discount' => $maxDiscount,
            'min_order_amount' => $minOrder
        ],
        'discount' => $discount
    ];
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
    $actionParam = strtolower(trim((string)($_GET['action'] ?? '')));
    $sessionUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);
    $currentRole = $_SESSION['user']['account_type'] ?? $_SESSION['user']['role'] ?? '';

    $isCustomerRedeemAction = ($method === 'POST' && $actionParam === 'redeem');
    if ($method !== 'GET' && !$isCustomerRedeemAction && $currentRole !== 'admin') {
        respondPromotions(false, 'Admin only.', [], 403);
    }

    try {
        // GET ?action=redeemable: Lấy danh sách promotion đang active để khách đổi bằng điểm tích lũy
        if ($method === 'GET' && $actionParam === 'redeemable') {
            respondPromotions(true, 'Redeemable promotions loaded.', [
                'loyalty_points' => getCustomerLoyaltyPointsByUserId($conn, $sessionUserId),
                'promotions' => getActiveRedeemablePromotions($conn, $sessionUserId),
                'owned_promotions' => getCustomerOwnedPromotions($conn, $sessionUserId)
            ]);
        }

        // GET ?action=owned: Lấy danh sách promotion khách đang sở hữu (hiển thị tại Checkout)
        if ($method === 'GET' && $actionParam === 'owned') {
            respondPromotions(true, 'Owned promotions loaded.', [
                'loyalty_points' => getCustomerLoyaltyPointsByUserId($conn, $sessionUserId),
                'owned_promotions' => getCustomerOwnedPromotions($conn, $sessionUserId)
            ]);
        }

        // POST ?action=redeem: Khách hàng dùng điểm tích lũy để đổi 1 mã khuyến mãi đang active
        if ($isCustomerRedeemAction) {
            if ($sessionUserId <= 0) {
                respondPromotions(false, 'Vui lòng đăng nhập để đổi điểm lấy mã khuyến mãi.', [], 401);
            }

            $redeemData = json_decode(file_get_contents('php://input'), true);
            $promotionId = (int)($redeemData['promotion_id'] ?? 0);
            if ($promotionId <= 0) {
                respondPromotions(false, 'Mã khuyến mãi không hợp lệ.', [], 400);
            }

            ensureCustomerPromotionTable($conn);
            $conn->beginTransaction();

            try {
                $customerId = ensureCustomerRecord($conn, $sessionUserId);

                $custLock = $conn->prepare("SELECT COALESCE(loyalty_points, 0) FROM customer WHERE customer_id = :cid LIMIT 1 FOR UPDATE");
                $custLock->execute([':cid' => $customerId]);
                $currentPoints = max(0, (int)$custLock->fetchColumn());

                $promoLock = $conn->prepare("SELECT * FROM promotion WHERE promotion_id = :pid LIMIT 1 FOR UPDATE");
                $promoLock->execute([':pid' => $promotionId]);
                $promo = $promoLock->fetch(PDO::FETCH_ASSOC);

                if (!$promo || empty($promo['status'])) {
                    $conn->rollBack();
                    respondPromotions(false, 'Mã khuyến mãi này hiện không còn hoạt động.', [], 422);
                }

                $today = date('Y-m-d');
                if ($today < (string)$promo['start_date'] || $today > (string)$promo['end_date']) {
                    $conn->rollBack();
                    respondPromotions(false, 'Mã khuyến mãi này hiện không nằm trong thời hạn áp dụng.', [], 422);
                }

                $usageLimit = ($promo['usage_limit'] !== null && $promo['usage_limit'] !== '') ? (int)$promo['usage_limit'] : null;
                if ($usageLimit !== null && (int)$promo['used_count'] >= $usageLimit) {
                    $conn->rollBack();
                    respondPromotions(false, 'Mã khuyến mãi này đã hết lượt sử dụng.', [], 422);
                }

                $pointsCost = getPromotionPointsCost($promo);
                if ($currentPoints < $pointsCost) {
                    $conn->rollBack();
                    respondPromotions(
                        false,
                        "Bạn chưa đủ điểm để đổi mã {$promo['promotion_code']} (cần {$pointsCost} pts, hiện có {$currentPoints} pts).",
                        ['loyalty_points' => $currentPoints],
                        422
                    );
                }

                $newBalance = $currentPoints - $pointsCost;

                $updPts = $conn->prepare("UPDATE customer SET loyalty_points = :bal WHERE customer_id = :cid");
                $updPts->execute([
                    ':bal' => $newBalance,
                    ':cid' => $customerId
                ]);

                $insOwned = $conn->prepare("
                    INSERT INTO customer_promotion (customer_id, promotion_id, points_spent, is_used)
                    VALUES (:cid, :pid, :cost, 0)
                ");
                $insOwned->execute([
                    ':cid' => $customerId,
                    ':pid' => $promotionId,
                    ':cost' => $pointsCost
                ]);

                $insTx = $conn->prepare("
                    INSERT INTO point_transaction (customer_id, order_id, points, balance_after, description)
                    VALUES (:cid, NULL, :pts, :bal, :desc)
                ");
                $insTx->execute([
                    ':cid' => $customerId,
                    ':pts' => -$pointsCost,
                    ':bal' => $newBalance,
                    ':desc' => 'Đổi mã khuyến mãi ' . $promo['promotion_code']
                ]);

                $conn->commit();

                respondPromotions(true, "Đổi thành công mã {$promo['promotion_code']} (-{$pointsCost} pts)!", [
                    'loyalty_points' => $newBalance,
                    'promotions' => getActiveRedeemablePromotions($conn, $sessionUserId),
                    'owned_promotions' => getCustomerOwnedPromotions($conn, $sessionUserId)
                ]);
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                throw $e;
            }
        }

        // GET ?action=validate: Khách hàng kiểm tra mã khuyến mãi tại trang Checkout
        if ($method === 'GET' && ($_GET['action'] ?? '') === 'validate') {
            $result = validatePromotionForOrder(
                $conn,
                (string)($_GET['code'] ?? ''),
                max(0, (float)($_GET['subtotal'] ?? 0))
            );
            respondPromotions($result['valid'], $result['message'], [
                'promotion' => $result['promotion'],
                'discount' => $result['discount']
            ], $result['valid'] ? 200 : 422);
        }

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
