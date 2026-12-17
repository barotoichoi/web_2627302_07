<?php
require_once __DIR__ . '/users.php';
require_once __DIR__ . '/../database/cart_data_sync.php';

/**
 * Đảm bảo khách hàng (theo user_id) đã có giỏ hàng trong bảng cart và trả về cart_id
 */
function ensureCustomerCartId(PDO $conn, int $userId): int
{
    $customerId = ensureCustomerRecord($conn, $userId);

    $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE customer_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $customerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        return (int)$row['cart_id'];
    }

    $ins = $conn->prepare("INSERT INTO cart (customer_id) VALUES (:cid)");
    $ins->execute([':cid' => $customerId]);

    return (int)$conn->lastInsertId();
}

/**
 * Lấy danh sách sản phẩm trong giỏ hàng SQL của user đang đăng nhập
 */
function getCustomerCartItems(PDO $conn, int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    $stmt = $conn->prepare("
        SELECT
            ci.cart_item_id,
            ci.cart_id,
            ci.product_id,
            ci.quantity,
            p.name,
            p.category,
            p.price,
            p.stock,
            p.image_url
        FROM cart c
        INNER JOIN customer cu ON cu.customer_id = c.customer_id
        INNER JOIN cart_item ci ON ci.cart_id = c.cart_id
        INNER JOIN product p ON p.product_id = ci.product_id
        WHERE cu.user_id = :user_id
        ORDER BY ci.cart_item_id ASC
    ");
    $stmt->execute([':user_id' => $userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    foreach ($rows as $row) {
        $items[] = [
            'id' => (int)$row['product_id'],
            'name' => (string)$row['name'],
            'category' => (string)($row['category'] ?? 'Stationery'),
            'price' => (float)$row['price'],
            'stock' => (int)$row['stock'],
            'image' => (string)($row['image_url'] ?? ''),
            'quantity' => max(1, (int)$row['quantity'])
        ];
    }

    return $items;
}

/**
 * Xóa sạch các sản phẩm trong giỏ hàng SQL của customer_id (ví dụ sau khi đặt hàng thành công)
 */
function clearCustomerCartByCustomerId(PDO $conn, ?int $customerId): void
{
    if ($customerId === null || $customerId <= 0) {
        return;
    }

    $stmt = $conn->prepare("
        DELETE ci
        FROM cart_item ci
        INNER JOIN cart c ON c.cart_id = ci.cart_id
        WHERE c.customer_id = :cid
    ");
    $stmt->execute([':cid' => $customerId]);

    $touch = $conn->prepare("
        UPDATE cart
        SET updated_at = CURRENT_TIMESTAMP
        WHERE customer_id = :cid
    ");
    $touch->execute([':cid' => $customerId]);
}

// Chỉ chạy JSON endpoint khi file cart.php được gọi trực tiếp qua HTTP
$cartScriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$cartCurrentFile = realpath(__FILE__);

if ($cartScriptFile !== false && $cartCurrentFile !== false && strcasecmp($cartScriptFile, $cartCurrentFile) === 0) {
    header('Content-Type: application/json; charset=utf-8');

    function respondCart(bool $success, string $message = '', array $data = [], int $status = 200): void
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

    $sessionUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);
    $currentRole = $_SESSION['user']['account_type'] ?? $_SESSION['user']['role'] ?? '';
    $isLoggedCustomer = ($sessionUserId > 0 && $currentRole === 'customer');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!$isLoggedCustomer) {
        if ($method === 'GET') {
            respondCart(true, 'Guest or non-customer session.', [
                'logged_in' => false,
                'items' => []
            ]);
        }
        respondCart(false, 'Not logged in as customer.', [
            'logged_in' => false
        ], 401);
    }

    try {
        // GET: Đồng bộ file .txt -> SQL trước rồi lấy toàn bộ giỏ hàng từ SQL
        if ($method === 'GET') {
            syncCartsFromTxtToDatabase($conn);
            syncCartItemsFromTxtToDatabase($conn);
            respondCart(true, 'Cart loaded.', [
                'logged_in' => true,
                'user_id' => $sessionUserId,
                'items' => getCustomerCartItems($conn, $sessionUserId)
            ]);
        }

        // DELETE: Làm trống giỏ hàng SQL
        if ($method === 'DELETE') {
            $customerId = ensureCustomerRecord($conn, $sessionUserId);
            clearCustomerCartByCustomerId($conn, $customerId);
            exportAllCartsDataToTxt($conn);

            respondCart(true, 'Cart cleared.', [
                'items' => []
            ]);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            respondCart(false, 'Invalid request data.', [], 400);
        }

        // Lấy danh sách product_id hợp lệ đang có trong bảng product
        $validProducts = [];
        foreach ($conn->query("SELECT product_id, stock FROM product")->fetchAll(PDO::FETCH_ASSOC) as $pr) {
            $validProducts[(int)$pr['product_id']] = max(0, (int)$pr['stock']);
        }

        // POST: Thêm 1 sản phẩm (add), gộp giỏ hàng khách vãng lai khi vừa đăng nhập (merge), hoặc đồng bộ toàn bộ (sync)
        if ($method === 'POST' || $method === 'PUT') {
            $action = strtolower(trim((string)($data['action'] ?? ($method === 'PUT' ? 'sync' : 'sync'))));

            // 1. Thêm lẻ 1 sản phẩm vào giỏ
            if ($action === 'add') {
                $productId = (int)($data['product_id'] ?? $data['id'] ?? 0);
                $addQty = max(1, (int)($data['quantity'] ?? 1));

                if ($productId <= 0 || !isset($validProducts[$productId])) {
                    respondCart(false, 'Sản phẩm không tồn tại.', [], 404);
                }

                if ($validProducts[$productId] <= 0) {
                    respondCart(false, 'Sản phẩm đã hết hàng.', [], 400);
                }

                $conn->beginTransaction();
                try {
                    $cartId = ensureCustomerCartId($conn, $sessionUserId);

                    $upsert = $conn->prepare("
                        INSERT INTO cart_item (cart_id, product_id, quantity)
                        VALUES (:cart_id, :product_id, :quantity)
                        ON DUPLICATE KEY UPDATE
                            quantity = quantity + VALUES(quantity)
                    ");
                    $upsert->execute([
                        ':cart_id' => $cartId,
                        ':product_id' => $productId,
                        ':quantity' => $addQty
                    ]);

                    $touch = $conn->prepare("UPDATE cart SET updated_at = CURRENT_TIMESTAMP WHERE cart_id = :cart_id");
                    $touch->execute([':cart_id' => $cartId]);

                    $conn->commit();
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    throw $e;
                }

                exportAllCartsDataToTxt($conn);

                respondCart(true, 'Item added to cart.', [
                    'items' => getCustomerCartItems($conn, $sessionUserId)
                ]);
            }

            // 2. Gộp giỏ hàng tạm từ localStorage vào giỏ SQL ngay khi khách vừa đăng nhập
            if ($action === 'merge') {
                $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];

                $mergedMap = [];
                foreach ($rawItems as $it) {
                    $pid = (int)($it['id'] ?? $it['product_id'] ?? 0);
                    $qty = max(1, (int)($it['quantity'] ?? 1));
                    if ($pid > 0 && isset($validProducts[$pid]) && $validProducts[$pid] > 0) {
                        $mergedMap[$pid] = ($mergedMap[$pid] ?? 0) + $qty;
                    }
                }

                if (!empty($mergedMap)) {
                    $conn->beginTransaction();
                    try {
                        $cartId = ensureCustomerCartId($conn, $sessionUserId);

                        $upsert = $conn->prepare("
                            INSERT INTO cart_item (cart_id, product_id, quantity)
                            VALUES (:cart_id, :product_id, :quantity)
                            ON DUPLICATE KEY UPDATE
                                quantity = quantity + VALUES(quantity)
                        ");

                        foreach ($mergedMap as $pid => $qty) {
                            $upsert->execute([
                                ':cart_id' => $cartId,
                                ':product_id' => $pid,
                                ':quantity' => $qty
                            ]);
                        }

                        $touch = $conn->prepare("UPDATE cart SET updated_at = CURRENT_TIMESTAMP WHERE cart_id = :cart_id");
                        $touch->execute([':cart_id' => $cartId]);

                        $conn->commit();
                    } catch (PDOException $e) {
                        if ($conn->inTransaction()) {
                            $conn->rollBack();
                        }
                        throw $e;
                    }

                    exportAllCartsDataToTxt($conn);
                }

                respondCart(true, 'Cart merged.', [
                    'items' => getCustomerCartItems($conn, $sessionUserId)
                ]);
            }

            // 3. Đồng bộ toàn bộ danh sách sản phẩm trong giỏ hàng lên SQL (sync / PUT)
            $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
            $normalizedMap = [];

            foreach ($rawItems as $it) {
                $pid = (int)($it['id'] ?? $it['product_id'] ?? 0);
                $qty = (int)($it['quantity'] ?? 0);
                if ($pid > 0 && $qty > 0 && isset($validProducts[$pid])) {
                    $normalizedMap[$pid] = ($normalizedMap[$pid] ?? 0) + $qty;
                }
            }

            $conn->beginTransaction();
            try {
                $cartId = ensureCustomerCartId($conn, $sessionUserId);

                if (empty($normalizedMap)) {
                    $delAll = $conn->prepare("DELETE FROM cart_item WHERE cart_id = :cart_id");
                    $delAll->execute([':cart_id' => $cartId]);
                } else {
                    $pids = array_keys($normalizedMap);
                    $placeholders = implode(',', array_fill(0, count($pids), '?'));
                    $delRemoved = $conn->prepare("
                        DELETE FROM cart_item
                        WHERE cart_id = ?
                          AND product_id NOT IN ($placeholders)
                    ");
                    $delRemoved->execute(array_merge([$cartId], $pids));

                    $upsert = $conn->prepare("
                        INSERT INTO cart_item (cart_id, product_id, quantity)
                        VALUES (:cart_id, :product_id, :quantity)
                        ON DUPLICATE KEY UPDATE
                            quantity = VALUES(quantity)
                    ");

                    foreach ($normalizedMap as $pid => $qty) {
                        $upsert->execute([
                            ':cart_id' => $cartId,
                            ':product_id' => $pid,
                            ':quantity' => $qty
                        ]);
                    }
                }

                $touch = $conn->prepare("UPDATE cart SET updated_at = CURRENT_TIMESTAMP WHERE cart_id = :cart_id");
                $touch->execute([':cart_id' => $cartId]);

                $conn->commit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                throw $e;
            }

            exportAllCartsDataToTxt($conn);

            respondCart(true, 'Cart synced.', [
                'items' => getCustomerCartItems($conn, $sessionUserId)
            ]);
        }

        respondCart(false, 'Method not allowed.', [], 405);
    } catch (PDOException $e) {
        respondCart(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}
