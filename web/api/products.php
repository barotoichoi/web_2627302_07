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

require_once __DIR__ . '/../database/product_data_sync.php';

header('Content-Type: application/json; charset=utf-8');

function respond(bool $success, string $message = '', array $data = [], int $status = 200): void {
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

$currentRole = $_SESSION['user']['account_type'] ?? $_SESSION['user']['role'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' && $currentRole !== 'admin') {
    respond(false, 'Admin only.', [], 403);
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // GET: Lấy toàn bộ sản phẩm từ bảng product
    if ($method === 'GET') {
        $sql = "
            SELECT
                product_id AS id,
                product_id,
                name,
                category,
                category AS category_id,
                price,
                stock,
                image_url AS image,
                image_url
            FROM product
            ORDER BY product_id DESC
        ";

        $stmt = $conn->query($sql);

        respond(true, 'Products loaded.', [
            'products' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // Đọc dữ liệu JSON cho POST, PUT, DELETE
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        respond(false, 'Invalid request data.', [], 400);
    }

    // POST: Thêm sản phẩm
    if ($method === 'POST') {
        $name = trim($data['name'] ?? '');
        $category = trim((string)($data['category'] ?? $data['category_id'] ?? ''));
        $price = (float)($data['price'] ?? -1);
        $stock = (int)($data['stock'] ?? -1);
        $image = trim((string)($data['image'] ?? $data['image_url'] ?? ''));

        if ($name === '' || $category === '' || $price < 0 || $stock < 0) {
            respond(false, 'Please enter valid product information.', [], 400);
        }

        $stmt = $conn->prepare("
            INSERT INTO product
                (name, category, price, stock, image_url)
            VALUES
                (:name, :category, :price, :stock, :image_url)
        ");

        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
            ':stock' => $stock,
            ':image_url' => $image !== '' ? $image : null
        ]);

        $newProductId = (int)$conn->lastInsertId();

        // Tự động đồng bộ dữ liệu mới từ Database ra file data_products.txt
        exportProductsFromDatabaseToTxt($conn);

        respond(true, 'Product added successfully.', [
            'product_id' => $newProductId
        ], 201);
    }

    // PUT: Cập nhật sản phẩm
    if ($method === 'PUT') {
        $id = (int)($data['product_id'] ?? $data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $category = trim((string)($data['category'] ?? $data['category_id'] ?? ''));
        $price = (float)($data['price'] ?? -1);
        $stock = (int)($data['stock'] ?? -1);
        $image = trim((string)($data['image'] ?? $data['image_url'] ?? ''));

        if ($id <= 0 || $name === '' || $category === '' || $price < 0 || $stock < 0) {
            respond(false, 'Please enter valid product information.', [], 400);
        }

        $stmt = $conn->prepare("
            UPDATE product
            SET
                name = :name,
                category = :category,
                price = :price,
                stock = :stock,
                image_url = :image_url
            WHERE product_id = :id
        ");

        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
            ':stock' => $stock,
            ':image_url' => $image !== '' ? $image : null,
            ':id' => $id
        ]);

        // Tự động đồng bộ dữ liệu vừa sửa từ Database ra file data_products.txt
        exportProductsFromDatabaseToTxt($conn);

        respond(true, 'Product updated successfully.');
    }

    // DELETE: Xóa sản phẩm
    if ($method === 'DELETE') {
        $id = (int)($data['product_id'] ?? $data['id'] ?? 0);

        if ($id <= 0) {
            respond(false, 'Invalid product ID.', [], 400);
        }

        $stmt = $conn->prepare("
            DELETE FROM product WHERE product_id = :id
        ");

        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            respond(false, 'Product not found.', [], 404);
        }

        // Tự động đồng bộ danh sách sản phẩm sau khi xóa ra file data_products.txt
        exportProductsFromDatabaseToTxt($conn);

        respond(true, 'Product deleted successfully.');
    }

    respond(false, 'Method not allowed.', [], 405);

} catch (PDOException $e) {
    respond(false, 'Database error: ' . $e->getMessage(), [], 500);
}
