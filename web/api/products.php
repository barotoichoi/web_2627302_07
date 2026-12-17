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

/**
 * Chuẩn hóa tên file ảnh sản phẩm thành đường dẫn img/<Category>/<Tên file>
 * - Hỗ trợ nhập ngắn gọn: "Tên sản phẩm.jpg", "Tên sản phẩm.png" hoặc chỉ "Tên sản phẩm"
 * - Nếu bỏ trống ô ảnh: tự động lấy "<Tên sản phẩm>.jpg" (hoặc đuôi file thực tế có sẵn trong thư mục)
 * - Giữ nguyên nếu là URL ngoài (http://, https://, data:)
 */
function resolveProductImagePath(string $rawImage, string $category, string $productName): ?string
{
    $clean = trim($rawImage);
    $clean = trim($clean, "\"'");
    $clean = str_replace('\\', '/', $clean);
    $clean = trim($clean);

    $catClean = trim(str_replace(['\\', '/'], '', $category));
    $nameClean = trim($productName);

    if ($clean !== '' && preg_match('/^(https?:\/\/|data:)/i', $clean)) {
        return $clean;
    }

    // Nếu người dùng nhập kèm đường dẫn cũ (ví dụ img/Pens/abc.jpg) thì chỉ lấy phần tên file cuối
    if ($clean !== '') {
        $fileName = basename($clean);
    } else {
        $fileName = $nameClean;
    }

    $fileName = trim($fileName, " \t\n\r\0\x0B\"'/");
    if ($fileName === '') {
        return null;
    }

    // Nếu chưa gõ đuôi ảnh (.jpg, .png, ...), tự dò file thực tế trong thư mục img/<Category>/ hoặc mặc định .jpg
    if (!preg_match('/\.(jpe?g|png|webp|gif|svg|avif)$/i', $fileName)) {
        $matchedExt = 'jpg';
        if ($catClean !== '') {
            $imgDir = __DIR__ . '/../img/' . $catClean;
            foreach (['jpg', 'png', 'jpeg', 'webp', 'gif'] as $ext) {
                if (is_file($imgDir . '/' . $fileName . '.' . $ext)) {
                    $matchedExt = $ext;
                    break;
                }
            }
        }
        $fileName .= '.' . $matchedExt;
    }

    if ($catClean === '') {
        return 'img/' . $fileName;
    }

    return 'img/' . $catClean . '/' . $fileName;
}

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

        $resolvedImage = resolveProductImagePath($image, $category, $name);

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
            ':image_url' => $resolvedImage
        ]);

        $newProductId = (int)$conn->lastInsertId();

        // Tự động đồng bộ dữ liệu mới từ Database ra file data_products.txt
        exportProductsFromDatabaseToTxt($conn);

        respond(true, 'Product added successfully.', [
            'product_id' => $newProductId,
            'image_url' => $resolvedImage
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

        $resolvedImage = resolveProductImagePath($image, $category, $name);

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
            ':image_url' => $resolvedImage,
            ':id' => $id
        ]);

        // Tự động đồng bộ dữ liệu vừa sửa từ Database ra file data_products.txt
        exportProductsFromDatabaseToTxt($conn);

        respond(true, 'Product updated successfully.', [
            'image_url' => $resolvedImage
        ]);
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
