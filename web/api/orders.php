<?php
require_once __DIR__ . '/users.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/promotions.php';
require_once __DIR__ . '/../database/product_data_sync.php';
require_once __DIR__ . '/../database/order_data_sync.php';

/**
 * Quy đổi tiền đơn hàng thành điểm tích lũy theo tỷ lệ: cứ 1,000 VNĐ = 1 point
 */
function calculateOrderLoyaltyPoints(float $amount): int {
    return max(0, (int)floor($amount / 1000));
}

/**
 * Cộng điểm tích lũy cho khách hàng khi đặt đơn (chống cộng trùng bằng bảng point_transaction)
 */
function awardOrderLoyaltyPoints(
    PDO $conn,
    ?int $customerId,
    int $orderId,
    string $orderNumber,
    float $totalAmount
): int {
    if ($customerId === null || $customerId <= 0 || $orderId <= 0) {
        return 0;
    }

    $points = calculateOrderLoyaltyPoints($totalAmount);
    if ($points <= 0) {
        return 0;
    }

    // Đơn hàng đã áp dụng mã khuyến mãi thì không được tích điểm
    $promoChk = $conn->prepare("
        SELECT promotion_id, COALESCE(discount_amount, 0) AS discount_amount
        FROM `orders`
        WHERE order_id = :oid
        LIMIT 1
    ");
    $promoChk->execute([':oid' => $orderId]);
    $promoMeta = $promoChk->fetch(PDO::FETCH_ASSOC);
    if ($promoMeta && ($promoMeta['promotion_id'] !== null || (float)$promoMeta['discount_amount'] > 0)) {
        return 0;
    }

    $chk = $conn->prepare("
        SELECT COALESCE(SUM(points), 0)
        FROM point_transaction
        WHERE customer_id = :cid AND order_id = :oid
    ");
    $chk->execute([':cid' => $customerId, ':oid' => $orderId]);
    if ((int)$chk->fetchColumn() > 0) {
        return 0;
    }

    $upd = $conn->prepare("
        UPDATE customer
        SET loyalty_points = loyalty_points + :pts
        WHERE customer_id = :cid
    ");
    $upd->execute([':pts' => $points, ':cid' => $customerId]);

    $balStmt = $conn->prepare("SELECT COALESCE(loyalty_points, 0) FROM customer WHERE customer_id = :cid LIMIT 1");
    $balStmt->execute([':cid' => $customerId]);
    $balanceAfter = max(0, (int)$balStmt->fetchColumn());

    $insTx = $conn->prepare("
        INSERT INTO point_transaction (customer_id, order_id, points, balance_after, description)
        VALUES (:cid, :oid, :pts, :bal, :desc)
    ");
    $insTx->execute([
        ':cid' => $customerId,
        ':oid' => $orderId,
        ':pts' => $points,
        ':bal' => $balanceAfter,
        ':desc' => "Tích điểm đơn hàng #{$orderNumber} (1,000đ = 1 pt)"
    ]);

    return $points;
}

/**
 * Hoàn/trừ lại điểm tích lũy đã cộng nếu đơn hàng bị hủy
 */
function reverseOrderLoyaltyPointsIfCancelled(
    PDO $conn,
    ?int $customerId,
    int $orderId,
    string $orderNumber
): void {
    if ($customerId === null || $customerId <= 0 || $orderId <= 0) {
        return;
    }

    $chk = $conn->prepare("
        SELECT COALESCE(SUM(points), 0)
        FROM point_transaction
        WHERE customer_id = :cid AND order_id = :oid
    ");
    $chk->execute([':cid' => $customerId, ':oid' => $orderId]);
    $netAwarded = (int)$chk->fetchColumn();

    if ($netAwarded <= 0) {
        return;
    }

    $upd = $conn->prepare("
        UPDATE customer
        SET loyalty_points = GREATEST(0, loyalty_points - :pts)
        WHERE customer_id = :cid
    ");
    $upd->execute([':pts' => $netAwarded, ':cid' => $customerId]);

    $balStmt = $conn->prepare("SELECT COALESCE(loyalty_points, 0) FROM customer WHERE customer_id = :cid LIMIT 1");
    $balStmt->execute([':cid' => $customerId]);
    $balanceAfter = max(0, (int)$balStmt->fetchColumn());

    $insTx = $conn->prepare("
        INSERT INTO point_transaction (customer_id, order_id, points, balance_after, description)
        VALUES (:cid, :oid, :pts, :bal, :desc)
    ");
    $insTx->execute([
        ':cid' => $customerId,
        ':oid' => $orderId,
        ':pts' => -$netAwarded,
        ':bal' => $balanceAfter,
        ':desc' => "Trừ điểm do hủy đơn hàng #{$orderNumber}"
    ]);
}

/**
 * Đếm số đơn hàng đang xử lý / đang vận chuyển của user
 */
function getActiveOrderCount(PDO $conn, int $userId): int {
    if ($userId <= 0) {
        return 0;
    }

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM `orders` o
        INNER JOIN customer c ON c.customer_id = o.customer_id
        WHERE c.user_id = :user_id
          AND o.order_status IN ('pending', 'confirmed', 'processing', 'shipped')
    ");
    $stmt->execute([':user_id' => $userId]);

    return (int)$stmt->fetchColumn();
}

/**
 * Lấy toàn bộ danh sách đơn hàng (kèm sản phẩm trong từng đơn) của user
 */
function getCustomerOrders(PDO $conn, int $userId): array {
    $stmt = $conn->prepare("
        SELECT
            o.order_id,
            o.order_number,
            o.customer_id,
            o.discount_amount,
            o.order_note,
            o.delivery_method,
            o.payment_method,
            o.shipping_phone,
            o.shipping_address,
            o.shipping_ward,
            o.shipping_district,
            o.shipping_city,
            o.subtotal,
            o.shipping_fee,
            o.total_amount,
            o.order_status,
            o.payment_status,
            o.created_at
        FROM `orders` o
        INNER JOIN customer c ON c.customer_id = o.customer_id
        WHERE c.user_id = :user_id
        ORDER BY o.created_at DESC, o.order_id DESC
    ");
    $stmt->execute([':user_id' => $userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($orders)) {
        return [];
    }

    $orderIds = array_map(fn($o) => (int)$o['order_id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemStmt = $conn->prepare("
        SELECT
            oi.order_item_id,
            oi.order_id,
            oi.product_id,
            oi.product_name,
            oi.unit_price,
            oi.quantity,
            p.image_url
        FROM order_item oi
        LEFT JOIN product p ON p.product_id = oi.product_id
        WHERE oi.order_id IN ($placeholders)
        ORDER BY oi.order_item_id ASC
    ");
    $itemStmt->execute($orderIds);
    $allItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    $itemsByOrder = [];
    foreach ($allItems as $item) {
        $oid = (int)$item['order_id'];
        $itemsByOrder[$oid][] = [
            'order_item_id' => (int)$item['order_item_id'],
            'product_id' => $item['product_id'] !== null ? (int)$item['product_id'] : null,
            'product_name' => $item['product_name'],
            'unit_price' => (float)$item['unit_price'],
            'quantity' => (int)$item['quantity'],
            'image_url' => $item['image_url'] ?? ''
        ];
    }

    foreach ($orders as &$order) {
        $oid = (int)$order['order_id'];
        $order['order_id'] = $oid;
        $order['subtotal'] = (float)$order['subtotal'];
        $order['shipping_fee'] = (float)$order['shipping_fee'];
        $order['discount_amount'] = (float)$order['discount_amount'];
        $order['total_amount'] = (float)$order['total_amount'];
        $order['items'] = $itemsByOrder[$oid] ?? [];
    }
    unset($order);

    return $orders;
}

/**
 * Lấy toàn bộ danh sách đơn hàng của hệ thống cho trang quản trị Admin
 */
function getAllOrdersForAdmin(PDO $conn): array {
    $stmt = $conn->query("
        SELECT
            o.order_id,
            o.order_number,
            o.customer_id,
            o.promotion_id,
            pr.promotion_code,
            u.user_id,
            u.account AS customer_account,
            u.name AS customer_name,
            u.email AS customer_email,
            u.phone AS customer_phone,
            o.discount_amount,
            o.order_note,
            o.delivery_method,
            o.payment_method,
            o.shipping_phone,
            o.shipping_address,
            o.shipping_ward,
            o.shipping_district,
            o.shipping_city,
            o.subtotal,
            o.shipping_fee,
            o.total_amount,
            o.order_status,
            o.payment_status,
            o.created_at
        FROM `orders` o
        LEFT JOIN customer c ON c.customer_id = o.customer_id
        LEFT JOIN `user` u ON u.user_id = c.user_id
        LEFT JOIN promotion pr ON pr.promotion_id = o.promotion_id
        ORDER BY o.created_at DESC, o.order_id DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($orders)) {
        return [];
    }

    $orderIds = array_map(fn($o) => (int)$o['order_id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemStmt = $conn->prepare("
        SELECT
            oi.order_item_id,
            oi.order_id,
            oi.product_id,
            oi.product_name,
            oi.unit_price,
            oi.quantity,
            p.image_url
        FROM order_item oi
        LEFT JOIN product p ON p.product_id = oi.product_id
        WHERE oi.order_id IN ($placeholders)
        ORDER BY oi.order_item_id ASC
    ");
    $itemStmt->execute($orderIds);
    $allItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    $itemsByOrder = [];
    foreach ($allItems as $item) {
        $oid = (int)$item['order_id'];
        $itemsByOrder[$oid][] = [
            'order_item_id' => (int)$item['order_item_id'],
            'product_id' => $item['product_id'] !== null ? (int)$item['product_id'] : null,
            'product_name' => $item['product_name'],
            'unit_price' => (float)$item['unit_price'],
            'quantity' => (int)$item['quantity'],
            'image_url' => $item['image_url'] ?? ''
        ];
    }

    foreach ($orders as &$order) {
        $oid = (int)$order['order_id'];
        $items = $itemsByOrder[$oid] ?? [];
        $itemCount = 0;
        foreach ($items as $it) {
            $itemCount += (int)$it['quantity'];
        }

        $order['order_id'] = $oid;
        $order['customer_id'] = $order['customer_id'] !== null ? (int)$order['customer_id'] : null;
        $order['user_id'] = $order['user_id'] !== null ? (int)$order['user_id'] : null;
        $order['subtotal'] = (float)$order['subtotal'];
        $order['shipping_fee'] = (float)$order['shipping_fee'];
        $order['discount_amount'] = (float)$order['discount_amount'];
        $order['total_amount'] = (float)$order['total_amount'];
        $order['item_count'] = $itemCount;
        $order['items'] = $items;
    }
    unset($order);

    return $orders;
}

/**
 * Đảm bảo cột orders.customer_id cho phép NULL để hỗ trợ đơn hàng không đăng nhập (khách vãng lai)
 */
function ensureOrdersCustomerIdNullable(PDO $conn): void {
    $colStmt = $conn->query("
        SELECT IS_NULLABLE
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'orders'
          AND COLUMN_NAME = 'customer_id'
        LIMIT 1
    ");
    $isNullable = $colStmt->fetchColumn();
    if ($isNullable === 'NO') {
        $conn->exec("ALTER TABLE `orders` MODIFY COLUMN `customer_id` INT DEFAULT NULL");
    }
}

// Chỉ chạy JSON endpoint khi file orders.php được gọi trực tiếp qua HTTP
$ordersScriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$ordersCurrentFile = realpath(__FILE__);

if ($ordersScriptFile !== false && $ordersCurrentFile !== false && strcasecmp($ordersScriptFile, $ordersCurrentFile) === 0) {
    header('Content-Type: application/json; charset=utf-8');

    function respondOrders(bool $success, string $message = '', array $data = [], int $status = 200): void {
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

    $sessionUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);

    try {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $scope = trim($_GET['scope'] ?? '');
        $currentRole = $_SESSION['user']['account_type'] ?? $_SESSION['user']['role'] ?? '';

        // ================= ADMIN ORDER MANAGEMENT =================
        if ($scope === 'admin') {
            if ($sessionUserId <= 0) {
                respondOrders(false, 'Vui lòng đăng nhập để quản lý đơn hàng.', [], 401);
            }
            if ($currentRole !== 'admin') {
                respondOrders(false, 'Admin only.', [], 403);
            }

            if ($method === 'GET') {
                respondOrders(true, 'Admin orders loaded.', [
                    'orders' => getAllOrdersForAdmin($conn)
                ]);
            }

            $adminData = json_decode(file_get_contents('php://input'), true);
            if (!is_array($adminData)) {
                respondOrders(false, 'Invalid request data.', [], 400);
            }

            if ($method === 'PUT') {
                $orderId = (int)($adminData['order_id'] ?? $adminData['id'] ?? 0);
                $orderStatus = strtolower(trim((string)($adminData['order_status'] ?? '')));
                $paymentStatus = strtolower(trim((string)($adminData['payment_status'] ?? '')));

                $validOrderStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
                $validPaymentStatuses = ['unpaid', 'paid', 'failed', 'refunded'];

                if ($orderId <= 0 || !in_array($orderStatus, $validOrderStatuses, true) || !in_array($paymentStatus, $validPaymentStatuses, true)) {
                    respondOrders(false, 'Invalid order ID or status value.', [], 400);
                }

                $chk = $conn->prepare("SELECT order_id, order_number, customer_id, total_amount FROM `orders` WHERE order_id = :order_id LIMIT 1");
                $chk->execute([':order_id' => $orderId]);
                $existingOrder = $chk->fetch(PDO::FETCH_ASSOC);
                if (!$existingOrder) {
                    respondOrders(false, 'Order not found.', [], 404);
                }

                if (isset($adminData['shipping_phone']) && isset($adminData['shipping_address'])) {
                    $sPhone = trim((string)$adminData['shipping_phone']);
                    $sAddr = trim((string)$adminData['shipping_address']);
                    $sWard = trim((string)($adminData['shipping_ward'] ?? ''));
                    $sDistrict = trim((string)($adminData['shipping_district'] ?? ''));
                    $sCity = trim((string)($adminData['shipping_city'] ?? ''));
                    $oNote = trim((string)($adminData['order_note'] ?? ''));

                    if ($sPhone === '' || $sAddr === '') {
                        respondOrders(false, 'Shipping phone and street address cannot be empty.', [], 400);
                    }

                    $upd = $conn->prepare("
                        UPDATE `orders`
                        SET
                            order_status = :order_status,
                            payment_status = :payment_status,
                            shipping_phone = :shipping_phone,
                            shipping_address = :shipping_address,
                            shipping_ward = :shipping_ward,
                            shipping_district = :shipping_district,
                            shipping_city = :shipping_city,
                            order_note = :order_note
                        WHERE order_id = :order_id
                    ");
                    $upd->execute([
                        ':order_status' => $orderStatus,
                        ':payment_status' => $paymentStatus,
                        ':shipping_phone' => $sPhone,
                        ':shipping_address' => $sAddr,
                        ':shipping_ward' => $sWard !== '' ? $sWard : null,
                        ':shipping_district' => $sDistrict !== '' ? $sDistrict : null,
                        ':shipping_city' => $sCity !== '' ? $sCity : null,
                        ':order_note' => $oNote !== '' ? $oNote : null,
                        ':order_id' => $orderId
                    ]);
                } else {
                    $upd = $conn->prepare("
                        UPDATE `orders`
                        SET
                            order_status = :order_status,
                            payment_status = :payment_status
                        WHERE order_id = :order_id
                    ");
                    $upd->execute([
                        ':order_status' => $orderStatus,
                        ':payment_status' => $paymentStatus,
                        ':order_id' => $orderId
                    ]);
                }

                // Đồng bộ điểm tích lũy nếu Admin hủy đơn hoặc chuyển sang đã giao/đã thanh toán
                $ordCustId = $existingOrder['customer_id'] !== null ? (int)$existingOrder['customer_id'] : null;
                $ordNum = (string)($existingOrder['order_number'] ?? $orderId);
                if ($orderStatus === 'cancelled') {
                    reverseOrderLoyaltyPointsIfCancelled($conn, $ordCustId, $orderId, $ordNum);
                } elseif ($orderStatus === 'delivered' || $paymentStatus === 'paid') {
                    awardOrderLoyaltyPoints($conn, $ordCustId, $orderId, $ordNum, (float)($existingOrder['total_amount'] ?? 0));
                }

                // Tự động đồng bộ đơn hàng vừa cập nhật ra file data_order.txt
                exportOrdersFromDatabaseToTxt($conn);

                respondOrders(true, 'Order updated successfully.');
            }

            if ($method === 'DELETE') {
                $orderId = (int)($adminData['order_id'] ?? $adminData['id'] ?? 0);
                if ($orderId <= 0) {
                    respondOrders(false, 'Invalid order ID.', [], 400);
                }

                $del = $conn->prepare("DELETE FROM `orders` WHERE order_id = :order_id");
                $del->execute([':order_id' => $orderId]);

                if ($del->rowCount() === 0) {
                    respondOrders(false, 'Order not found.', [], 404);
                }

                // Tự động đồng bộ lại cả data_order.txt và data_order_item.txt sau khi xóa đơn
                exportAllOrdersDataToTxt($conn);

                respondOrders(true, 'Order deleted successfully.');
            }

            respondOrders(false, 'Method not allowed.', [], 405);
        }

        // GET: Lấy danh sách đơn hàng đang vận chuyển & lịch sử đơn hàng của customer
        if ($method === 'GET') {
            if ($sessionUserId <= 0) {
                respondOrders(false, 'Vui lòng đăng nhập để xem đơn hàng.', [], 401);
            }

            $allOrders = getCustomerOrders($conn, $sessionUserId);
            $shippingStatuses = ['pending', 'confirmed', 'processing', 'shipped'];

            $shippingOrders = [];
            $historyOrders = [];

            foreach ($allOrders as $ord) {
                if (in_array($ord['order_status'], $shippingStatuses, true)) {
                    $shippingOrders[] = $ord;
                } else {
                    $historyOrders[] = $ord;
                }
            }

            respondOrders(true, 'Orders loaded.', [
                'shipping_orders' => $shippingOrders,
                'history_orders' => $historyOrders,
                'active_count' => count($shippingOrders)
            ]);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            respondOrders(false, 'Dữ liệu gửi lên không hợp lệ.', [], 400);
        }

        // POST: Tạo đơn hàng mới từ trang Checkout
        if ($method === 'POST') {
            $items = $data['items'] ?? [];
            if (!is_array($items) || empty($items)) {
                respondOrders(false, 'Giỏ hàng đang trống.', [], 400);
            }

            $shippingPhone = trim($data['shipping_phone'] ?? '');
            $shippingAddress = trim($data['shipping_address'] ?? '');
            $shippingWard = trim($data['shipping_ward'] ?? '');
            $shippingDistrict = trim($data['shipping_district'] ?? '');
            $shippingCity = trim($data['shipping_city'] ?? '');
            $orderNote = trim($data['order_note'] ?? '');

            if ($shippingPhone === '' || $shippingAddress === '' || $shippingDistrict === '' || $shippingCity === '') {
                respondOrders(false, 'Vui lòng nhập đầy đủ thông tin giao hàng.', [], 400);
            }

            $deliveryRaw = trim($data['delivery_method'] ?? 'standard');
            $deliveryMethod = $deliveryRaw === 'express' ? 'express' : 'standard';

            $paymentRaw = trim($data['payment_method'] ?? 'cod');
            $paymentMap = [
                'cod' => 'cod',
                'bank' => 'bank_transfer',
                'bank_transfer' => 'bank_transfer',
                'e_wallet' => 'e_wallet'
            ];
            $paymentMethod = $paymentMap[$paymentRaw] ?? 'cod';

            $shippingFee = $deliveryMethod === 'express' ? 50000.00 : 0.00;
            $paymentStatus = ($paymentMethod === 'bank_transfer' && trim($data['payment_status'] ?? '') === 'paid')
                ? 'paid'
                : 'unpaid';
            $subtotal = 0.00;
            $normalizedItems = [];

            foreach ($items as $item) {
                $qty = max(1, (int)($item['quantity'] ?? 1));
                $price = max(0, (float)($item['price'] ?? 0));
                $prodId = isset($item['id']) && (int)$item['id'] > 0 ? (int)$item['id'] : null;
                $prodName = trim((string)($item['name'] ?? ''));
                if ($prodName === '') {
                    $prodName = 'Stationery Item';
                }

                $subtotal += $price * $qty;
                $normalizedItems[] = [
                    'product_id' => $prodId,
                    'product_name' => $prodName,
                    'unit_price' => $price,
                    'quantity' => $qty
                ];
            }

            $subtotal = round($subtotal, 2);
            $promotionCode = trim((string)($data['promotion_code'] ?? ''));
            $promotionId = null;
            $discountAmount = 0.00;
            $totalAmount = round($subtotal + $shippingFee, 2);

            $requestedOrderNumber = strtoupper(ltrim(trim((string)($data['order_number'] ?? '')), '#'));
            $orderNumber = '';

            if (preg_match('/^UNI-\d{4}-\d{4,6}$/', $requestedOrderNumber)) {
                $chkNum = $conn->prepare("SELECT COUNT(*) FROM `orders` WHERE order_number = :order_number");
                $chkNum->execute([':order_number' => $requestedOrderNumber]);
                if ((int)$chkNum->fetchColumn() === 0) {
                    $orderNumber = $requestedOrderNumber;
                }
            }

            if ($orderNumber === '') {
                $chkNum = $conn->prepare("SELECT COUNT(*) FROM `orders` WHERE order_number = :order_number");
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    $candidate = 'UNI-' . date('Y') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                    $chkNum->execute([':order_number' => $candidate]);
                    if ((int)$chkNum->fetchColumn() === 0) {
                        $orderNumber = $candidate;
                        break;
                    }
                }
                if ($orderNumber === '') {
                    $orderNumber = 'UNI-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                }
            }

            if ($sessionUserId <= 0) {
                ensureOrdersCustomerIdNullable($conn);
            }
            ensureCustomerPromotionTable($conn);

            $conn->beginTransaction();

            try {
                $customerId = $sessionUserId > 0
                    ? ensureCustomerRecord($conn, $sessionUserId)
                    : null;

                // Kiểm tra lại mã khuyến mãi phía server (khóa dòng để tránh vượt usage_limit)
                if ($promotionCode !== '') {
                    $promoCheck = validatePromotionForOrder($conn, $promotionCode, $subtotal, true);
                    if (!$promoCheck['valid']) {
                        $conn->rollBack();
                        respondOrders(false, $promoCheck['message'], ['promotion_invalid' => true], 422);
                    }
                    $promotionId = (int)$promoCheck['promotion']['promotion_id'];
                    $discountAmount = (float)$promoCheck['discount'];
                    $totalAmount = round(max(0, $subtotal + $shippingFee - $discountAmount), 2);
                }

                $insOrder = $conn->prepare("
                    INSERT INTO `orders` (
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
                        payment_status
                    ) VALUES (
                        :order_number,
                        :customer_id,
                        :promotion_id,
                        :discount_amount,
                        :order_note,
                        :delivery_method,
                        :payment_method,
                        :shipping_phone,
                        :shipping_address,
                        :shipping_ward,
                        :shipping_district,
                        :shipping_city,
                        :subtotal,
                        :shipping_fee,
                        :total_amount,
                        'shipped',
                        :payment_status
                    )
                ");
                $insOrder->execute([
                    ':order_number' => $orderNumber,
                    ':customer_id' => $customerId,
                    ':promotion_id' => $promotionId,
                    ':discount_amount' => $discountAmount,
                    ':order_note' => $orderNote !== '' ? $orderNote : null,
                    ':delivery_method' => $deliveryMethod,
                    ':payment_method' => $paymentMethod,
                    ':shipping_phone' => $shippingPhone,
                    ':shipping_address' => $shippingAddress,
                    ':shipping_ward' => $shippingWard !== '' ? $shippingWard : null,
                    ':shipping_district' => $shippingDistrict,
                    ':shipping_city' => $shippingCity,
                    ':subtotal' => $subtotal,
                    ':shipping_fee' => $shippingFee,
                    ':total_amount' => $totalAmount,
                    ':payment_status' => $paymentStatus
                ]);

                $newOrderId = (int)$conn->lastInsertId();

                $insItem = $conn->prepare("
                    INSERT INTO order_item
                        (order_id, product_id, product_name, unit_price, quantity)
                    VALUES
                        (:order_id, :product_id, :product_name, :unit_price, :quantity)
                ");

                $updStock = $conn->prepare("
                    UPDATE product
                    SET stock = GREATEST(0, stock - :qty)
                    WHERE product_id = :product_id
                ");

                $chkProduct = $conn->prepare("SELECT product_id FROM product WHERE product_id = :product_id LIMIT 1");

                foreach ($normalizedItems as $ni) {
                    $validProductId = null;
                    if ($ni['product_id'] !== null) {
                        $chkProduct->execute([':product_id' => $ni['product_id']]);
                        if ($chkProduct->fetchColumn() !== false) {
                            $validProductId = $ni['product_id'];
                        }
                    }

                    $insItem->execute([
                        ':order_id' => $newOrderId,
                        ':product_id' => $validProductId,
                        ':product_name' => $ni['product_name'],
                        ':unit_price' => $ni['unit_price'],
                        ':quantity' => $ni['quantity']
                    ]);

                    if ($validProductId !== null) {
                        $updStock->execute([
                            ':qty' => $ni['quantity'],
                            ':product_id' => $validProductId
                        ]);
                    }
                }

                // Tăng số lượt đã dùng của mã khuyến mãi & đánh dấu voucher khách đang sở hữu (nếu có)
                if ($promotionId !== null) {
                    $updPromo = $conn->prepare("UPDATE promotion SET used_count = used_count + 1 WHERE promotion_id = :pid");
                    $updPromo->execute([':pid' => $promotionId]);

                    if ($customerId !== null) {
                        markCustomerOwnedPromotionUsed(
                            $conn,
                            $customerId,
                            $promotionId,
                            $newOrderId,
                            (int)($data['customer_promotion_id'] ?? 0)
                        );
                    }
                }

                // Quy đổi tiền đơn hàng thành điểm tích lũy (1,000 VNĐ = 1 point) - KHÔNG tích điểm nếu đơn đã dùng mã khuyến mãi
                $earnedPoints = 0;
                if ($customerId !== null && $promotionId === null && $discountAmount <= 0) {
                    $earnedPoints = awardOrderLoyaltyPoints(
                        $conn,
                        $customerId,
                        $newOrderId,
                        $orderNumber,
                        $totalAmount
                    );
                }

                // Sau khi tạo đơn thành công, làm trống giỏ hàng SQL của khách (nếu đã đăng nhập)
                if ($customerId !== null) {
                    clearCustomerCartByCustomerId($conn, $customerId);
                }

                if ($conn->inTransaction()) {
                    $conn->commit();
                }

                // Đồng bộ số lượng tồn kho, giỏ hàng và đơn hàng mới ra các file .txt
                exportProductsFromDatabaseToTxt($conn);
                exportAllOrdersDataToTxt($conn);
                if ($customerId !== null) {
                    exportAllCartsDataToTxt($conn);
                }
                if ($promotionId !== null) {
                    exportPromotionsFromDatabaseToTxt($conn);
                }

                respondOrders(true, 'Đặt hàng thành công!', [
                    'order_id' => $newOrderId,
                    'order_number' => $orderNumber,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'discount_amount' => $discountAmount,
                    'total_amount' => $totalAmount,
                    'promotion_code' => $promotionId !== null ? normalizePromotionCodeKey($promotionCode) : null,
                    'customer_id' => $customerId,
                    'earned_points' => $earnedPoints,
                    'loyalty_points' => $sessionUserId > 0 ? getCustomerLoyaltyPointsByUserId($conn, $sessionUserId) : 0,
                    'active_count' => $sessionUserId > 0 ? getActiveOrderCount($conn, $sessionUserId) : 0
                ], 201);
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                throw $e;
            }
        }

        // PUT: Khách hàng xác nhận đã nhận hàng hoặc hủy đơn đang chờ
        if ($method === 'PUT') {
            if ($sessionUserId <= 0) {
                respondOrders(false, 'Vui lòng đăng nhập để cập nhật đơn hàng.', [], 401);
            }

            $orderId = (int)($data['order_id'] ?? 0);
            $newAction = trim($data['order_action'] ?? '');

            if ($orderId <= 0 || !in_array($newAction, ['confirm_delivered', 'cancel_order'], true)) {
                respondOrders(false, 'Yêu cầu không hợp lệ.', [], 400);
            }

            $customerId = ensureCustomerRecord($conn, $sessionUserId);

            $chkStmt = $conn->prepare("
                SELECT order_id, order_number, order_status, total_amount
                FROM `orders`
                WHERE order_id = :order_id AND customer_id = :cid
                LIMIT 1
            ");
            $chkStmt->execute([':order_id' => $orderId, ':cid' => $customerId]);
            $orderRow = $chkStmt->fetch(PDO::FETCH_ASSOC);

            if (!$orderRow) {
                respondOrders(false, 'Không tìm thấy đơn hàng.', [], 404);
            }

            if ($newAction === 'confirm_delivered') {
                if (!in_array($orderRow['order_status'], ['processing', 'shipped', 'confirmed'], true)) {
                    respondOrders(false, 'Đơn hàng này chưa ở trạng thái vận chuyển.', [], 400);
                }
                $upd = $conn->prepare("
                    UPDATE `orders`
                    SET order_status = 'delivered', payment_status = 'paid'
                    WHERE order_id = :order_id AND customer_id = :cid
                ");
                $upd->execute([':order_id' => $orderId, ':cid' => $customerId]);
                awardOrderLoyaltyPoints(
                    $conn,
                    $customerId,
                    $orderId,
                    (string)($orderRow['order_number'] ?? $orderId),
                    (float)($orderRow['total_amount'] ?? 0)
                );
                $msg = 'Đã xác nhận nhận hàng thành công! Đơn hàng đã chuyển sang Lịch sử đơn hàng.';
            } else {
                if (!in_array($orderRow['order_status'], ['pending', 'confirmed', 'processing'], true)) {
                    respondOrders(false, 'Chỉ có thể hủy đơn khi chưa giao xong.', [], 400);
                }
                $upd = $conn->prepare("
                    UPDATE `orders`
                    SET order_status = 'cancelled'
                    WHERE order_id = :order_id AND customer_id = :cid
                ");
                $upd->execute([':order_id' => $orderId, ':cid' => $customerId]);
                reverseOrderLoyaltyPointsIfCancelled(
                    $conn,
                    $customerId,
                    $orderId,
                    (string)($orderRow['order_number'] ?? $orderId)
                );
                $msg = 'Đã hủy đơn hàng.';
            }

            // Tự động đồng bộ trạng thái đơn hàng mới ra file data_order.txt
            exportOrdersFromDatabaseToTxt($conn);

            respondOrders(true, $msg, [
                'active_count' => getActiveOrderCount($conn, $sessionUserId)
            ]);
        }

        respondOrders(false, 'Method not allowed.', [], 405);
    } catch (PDOException $e) {
        respondOrders(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}
