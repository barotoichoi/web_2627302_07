
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

function respond($success, $message = '', $data = [], $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        ...$data
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && ($_SESSION['user']['role'] ?? '') !== 'admin') {
    respond(false, 'Admin only', [], 403);
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    // GET: Lấy toàn bộ sản phẩm
    if ($method === 'GET') {
        $sql = "
            SELECT
                p.id,
                p.category_id,
                p.name,
                p.description,
                p.price,
                p.sale_price,
                p.stock,
                p.image,
                p.status,
                c.name AS category
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            ORDER BY p.id DESC
        ";

        $stmt = $conn->query($sql);

        respond(true, 'Products loaded.', [
            'products' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // Đọc dữ liệu JSON cho POST, PUT
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        respond(false, 'Invalid request data.', [], 400);
    }

    // POST: Thêm sản phẩm
    if ($method === 'POST') {
        $name = trim($data['name'] ?? '');
        $categoryId = (int)($data['category_id'] ?? 0);
        $price = (float)($data['price'] ?? -1);
        $stock = (int)($data['stock'] ?? -1);
        $image = trim($data['image'] ?? '');

        if ($name === '' || $categoryId <= 0 || $price < 0 || $stock < 0) {
            respond(false, 'Please enter valid product information.', [], 400);
        }

        $check = $conn->prepare("
            SELECT id FROM categories
            WHERE id = :id AND status = 1
        ");
        $check->execute([':id' => $categoryId]);

        if (!$check->fetch()) {
            respond(false, 'Selected category does not exist.', [], 400);
        }

        $stmt = $conn->prepare("
            INSERT INTO products
                (category_id, name, price, stock, image, status)
            VALUES
                (:category_id, :name, :price, :stock, :image, 1)
        ");

        $stmt->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':price' => $price,
            ':stock' => $stock,
            ':image' => $image
        ]);

        respond(true, 'Product added successfully.');
    }

    // PUT: Cập nhật sản phẩm
    if ($method === 'PUT') {
        $id = (int)($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $categoryId = (int)($data['category_id'] ?? 0);
        $price = (float)($data['price'] ?? -1);
        $stock = (int)($data['stock'] ?? -1);
        $image = trim($data['image'] ?? '');

        if ($id <= 0 || $name === '' || $categoryId <= 0 ||
            $price < 0 || $stock < 0) {
            respond(false, 'Please enter valid product information.', [], 400);
        }

        $check = $conn->prepare("
            SELECT id FROM categories
            WHERE id = :id AND status = 1
        ");
        $check->execute([':id' => $categoryId]);

        if (!$check->fetch()) {
            respond(false, 'Selected category does not exist.', [], 400);
        }

        $stmt = $conn->prepare("
            UPDATE products
            SET
                category_id = :category_id,
                name = :name,
                price = :price,
                stock = :stock,
                image = :image
            WHERE id = :id
        ");

        $stmt->execute([
            ':category_id' => $categoryId,
            ':name' => $name,
            ':price' => $price,
            ':stock' => $stock,
            ':image' => $image,
            ':id' => $id
        ]);

        respond(true, 'Product updated successfully.');
    }

    // DELETE: Xóa sản phẩm
    if ($method === 'DELETE') {
        $id = (int)($data['id'] ?? 0);

        if ($id <= 0) {
            respond(false, 'Invalid product ID.', [], 400);
        }

        $stmt = $conn->prepare("
            DELETE FROM products WHERE id = :id
        ");

        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            respond(false, 'Product not found.', [], 404);
        }

        respond(true, 'Product deleted successfully.');
    }

    respond(false, 'Method not allowed.', [], 405);

} catch (PDOException $e) {
    respond(false, 'Database error: ' . $e->getMessage(), [], 500);
}
