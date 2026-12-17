<?php
// Loại bỏ khoảng trắng thừa (nếu có) trước thẻ <?php từ file cấu hình để không lỗi header/JSON
ob_start();
require_once __DIR__ . '/../../config/database.php';
if (trim((string)ob_get_contents()) === '') {
    ob_end_clean();
} else {
    ob_end_flush();
}

// Chọn database unistationary từ cấu hình
$conn->exec("USE `$dbname`");

require_once __DIR__ . '/../database/user_data_sync.php';
require_once __DIR__ . '/../database/cart_data_sync.php';

/**
 * Truy vấn toàn bộ danh sách user từ database
 */
function getAllUsers(PDO $conn): array {
    $sql = "
        SELECT
            u.user_id,
            u.account,
            u.name,
            u.email,
            u.phone,
            u.account_type,
            u.created_at,
            c.customer_id,
            COALESCE(c.loyalty_points, 0) AS loyalty_points
        FROM `user` u
        LEFT JOIN customer c ON c.user_id = u.user_id
        ORDER BY u.user_id ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Truy vấn chi tiết 1 user theo user_id
 */
function getUserById(PDO $conn, int $userId): ?array {
    $sql = "
        SELECT
            u.user_id,
            u.account,
            u.name,
            u.email,
            u.phone,
            u.account_type,
            u.created_at,
            c.customer_id,
            COALESCE(c.loyalty_points, 0) AS loyalty_points
        FROM `user` u
        LEFT JOIN customer c ON c.user_id = u.user_id
        WHERE u.user_id = :user_id
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

/**
 * Đảm bảo user đã có bản ghi trong bảng customer và trả về customer_id
 */
function ensureCustomerRecord(PDO $conn, int $userId): int {
    $stmt = $conn->prepare("SELECT customer_id FROM customer WHERE user_id = :user_id LIMIT 1");
    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        return (int)$row['customer_id'];
    }

    $ins = $conn->prepare("INSERT INTO customer (user_id, loyalty_points) VALUES (:user_id, 0)");
    $ins->execute([':user_id' => $userId]);

    return (int)$conn->lastInsertId();
}

/**
 * Lấy toàn bộ danh sách địa chỉ của user (địa chỉ mặc định đứng đầu)
 */
function getCustomerAddresses(PDO $conn, int $userId): array {
    $stmt = $conn->prepare("
        SELECT
            a.address_id,
            a.customer_id,
            a.recipient_name,
            a.recipient_phone,
            a.street_address,
            a.ward,
            a.district,
            a.city,
            COALESCE(a.is_default, 0) AS is_default
        FROM address a
        INNER JOIN customer c ON c.customer_id = a.customer_id
        WHERE c.user_id = :user_id
        ORDER BY COALESCE(a.is_default, 0) DESC, a.address_id DESC
    ");
    $stmt->execute([':user_id' => $userId]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($addresses)) {
        $hasDefault = false;
        foreach ($addresses as &$addr) {
            $addr['address_id'] = (int)$addr['address_id'];
            $addr['customer_id'] = (int)$addr['customer_id'];
            $addr['is_default'] = (int)$addr['is_default'] === 1 ? 1 : 0;
            if ($addr['is_default'] === 1) {
                if ($hasDefault) {
                    $addr['is_default'] = 0;
                } else {
                    $hasDefault = true;
                }
            }
        }
        unset($addr);

        if (!$hasDefault) {
            $addresses[0]['is_default'] = 1;
            $fix = $conn->prepare("UPDATE address SET is_default = CASE WHEN address_id = :id THEN 1 ELSE 0 END WHERE customer_id = :cid");
            $fix->execute([
                ':id' => $addresses[0]['address_id'],
                ':cid' => $addresses[0]['customer_id']
            ]);
        }
    }

    return $addresses;
}

/**
 * Lấy địa chỉ mặc định duy nhất của user (nếu có)
 */
function getCustomerDefaultAddress(PDO $conn, int $userId): ?array {
    $addresses = getCustomerAddresses($conn, $userId);
    foreach ($addresses as $addr) {
        if ((int)$addr['is_default'] === 1) {
            return $addr;
        }
    }
    return $addresses[0] ?? null;
}

// Chỉ xử lý trả về JSON API khi file users.php được gọi trực tiếp qua HTTP
$scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$currentFile = realpath(__FILE__);

if ($scriptFile !== false && $currentFile !== false && strcasecmp($scriptFile, $currentFile) === 0) {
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

    $actionParam = $_GET['action'] ?? '';

    // Hồ sơ cá nhân của người dùng đang đăng nhập (không cho phép sửa username account)
    if ($actionParam === 'profile') {
        $sessionUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        if ($sessionUserId <= 0) {
            respond(false, 'Vui lòng đăng nhập để thực hiện thao tác này.', [], 401);
        }

        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

            if ($method === 'GET') {
                $profile = getUserById($conn, $sessionUserId);
                if (!$profile) {
                    respond(false, 'Không tìm thấy tài khoản.', [], 404);
                }

                $addresses = getCustomerAddresses($conn, $sessionUserId);
                $defaultAddr = null;
                foreach ($addresses as $addr) {
                    if ((int)$addr['is_default'] === 1) {
                        $defaultAddr = $addr;
                        break;
                    }
                }

                $profile['street_address'] = $defaultAddr['street_address'] ?? '';
                $profile['ward'] = $defaultAddr['ward'] ?? '';
                $profile['district'] = $defaultAddr['district'] ?? '';
                $profile['city'] = $defaultAddr['city'] ?? '';

                respond(true, 'Profile loaded.', [
                    'profile' => $profile,
                    'addresses' => $addresses,
                    'default_address' => $defaultAddr
                ]);
            }

            if ($method === 'PUT' || $method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                if (!is_array($data)) {
                    respond(false, 'Dữ liệu gửi lên không hợp lệ.', [], 400);
                }

                $name = trim($data['name'] ?? '');
                $email = trim($data['email'] ?? '');
                $phone = trim($data['phone'] ?? '');
                $newPassword = (string)($data['password'] ?? '');
                $confirmPassword = (string)($data['confirm_password'] ?? '');

                if ($name === '') {
                    respond(false, 'Họ và tên không được để trống.', [], 400);
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    respond(false, 'Địa chỉ email không đúng định dạng.', [], 400);
                }

                if ($newPassword !== '') {
                    if (strlen($newPassword) < 6) {
                        respond(false, 'Mật khẩu mới phải có tối thiểu 6 ký tự.', [], 400);
                    }
                    if ($newPassword !== $confirmPassword) {
                        respond(false, 'Mật khẩu xác nhận không khớp.', [], 400);
                    }
                }

                $emailVal = $email !== '' ? $email : null;
                $phoneVal = $phone !== '' ? $phone : null;

                try {
                    // Cập nhật bảng user (TUYỆT ĐỐI KHÔNG sửa cột account và account_type)
                    if ($newPassword !== '') {
                        $stmt = $conn->prepare("
                            UPDATE `user`
                            SET
                                name = :name,
                                email = :email,
                                phone = :phone,
                                password_hash = :password_hash
                            WHERE user_id = :user_id
                        ");
                        $stmt->execute([
                            ':name' => $name,
                            ':email' => $emailVal,
                            ':phone' => $phoneVal,
                            ':password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                            ':user_id' => $sessionUserId
                        ]);
                    } else {
                        $stmt = $conn->prepare("
                            UPDATE `user`
                            SET
                                name = :name,
                                email = :email,
                                phone = :phone
                            WHERE user_id = :user_id
                        ");
                        $stmt->execute([
                            ':name' => $name,
                            ':email' => $emailVal,
                            ':phone' => $phoneVal,
                            ':user_id' => $sessionUserId
                        ]);
                    }

                    // Tự động đồng bộ thông tin user vừa cập nhật ra file data_users.txt
                    exportUsersFromDatabaseToTxt($conn);

                    // Đồng bộ lại thông tin mới vào Session
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $emailVal;
                    $_SESSION['user']['phone'] = $phoneVal;

                    respond(true, 'Cập nhật thông tin cá nhân thành công!', [
                        'profile' => getUserById($conn, $sessionUserId),
                        'addresses' => getCustomerAddresses($conn, $sessionUserId),
                        'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                    ]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        respond(false, 'Email này đã được sử dụng bởi tài khoản khác.', [], 409);
                    }
                    throw $e;
                }
            }

            respond(false, 'Method not allowed.', [], 405);
        } catch (PDOException $e) {
            respond(false, 'Database error: ' . $e->getMessage(), [], 500);
        }
    }

    // Quản lý sổ địa chỉ của người dùng (lưu nhiều địa chỉ, chỉ duy nhất 1 địa chỉ mặc định)
    if ($actionParam === 'addresses') {
        $sessionUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        if ($sessionUserId <= 0) {
            respond(false, 'Vui lòng đăng nhập để quản lý địa chỉ.', [], 401);
        }

        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

            if ($method === 'GET') {
                respond(true, 'Addresses loaded.', [
                    'addresses' => getCustomerAddresses($conn, $sessionUserId),
                    'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                ]);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            if (!is_array($data)) {
                respond(false, 'Dữ liệu gửi lên không hợp lệ.', [], 400);
            }

            // POST: Thêm địa chỉ mới (hoặc lưu & đặt mặc định từ trang Checkout)
            if ($method === 'POST') {
                $userRow = getUserById($conn, $sessionUserId);
                if (!$userRow) {
                    respond(false, 'Không tìm thấy tài khoản.', [], 404);
                }

                $recipientName = trim($data['recipient_name'] ?? '');
                $recipientPhone = trim($data['recipient_phone'] ?? '');
                $street = trim($data['street_address'] ?? '');
                $ward = trim($data['ward'] ?? '');
                $district = trim($data['district'] ?? '');
                $city = trim($data['city'] ?? '');
                $wantDefault = !empty($data['is_default']) ? 1 : 0;
                $upsertByLocation = !empty($data['upsert_by_location']);

                if ($street === '' || $district === '' || $city === '') {
                    respond(false, 'Vui lòng nhập đầy đủ Số nhà/Tên đường, Quận/Huyện và Tỉnh/Thành phố.', [], 400);
                }

                if ($recipientName === '') {
                    $recipientName = $userRow['name'] ?? $userRow['account'];
                }
                if ($recipientPhone === '') {
                    $recipientPhone = $userRow['phone'] ?? '';
                }

                $conn->beginTransaction();

                try {
                    $customerId = ensureCustomerRecord($conn, $sessionUserId);
                    $_SESSION['user']['customer_id'] = $customerId;

                    $countStmt = $conn->prepare("SELECT COUNT(*) FROM address WHERE customer_id = :cid");
                    $countStmt->execute([':cid' => $customerId]);
                    $existingCount = (int)$countStmt->fetchColumn();

                    // Nếu là địa chỉ đầu tiên thì bắt buộc là mặc định
                    if ($existingCount === 0) {
                        $wantDefault = 1;
                    }

                    $savedAddressId = 0;

                    if ($upsertByLocation) {
                        $matchStmt = $conn->prepare("
                            SELECT address_id
                            FROM address
                            WHERE customer_id = :cid
                              AND LOWER(TRIM(COALESCE(street_address, ''))) = LOWER(:street)
                              AND LOWER(TRIM(COALESCE(ward, ''))) = LOWER(:ward)
                              AND LOWER(TRIM(COALESCE(district, ''))) = LOWER(:district)
                              AND LOWER(TRIM(COALESCE(city, ''))) = LOWER(:city)
                            LIMIT 1
                        ");
                        $matchStmt->execute([
                            ':cid' => $customerId,
                            ':street' => $street,
                            ':ward' => $ward,
                            ':district' => $district,
                            ':city' => $city
                        ]);
                        $matched = $matchStmt->fetch(PDO::FETCH_ASSOC);

                        if ($matched) {
                            $savedAddressId = (int)$matched['address_id'];
                            if ($wantDefault === 1) {
                                $clearStmt = $conn->prepare("UPDATE address SET is_default = 0 WHERE customer_id = :cid");
                                $clearStmt->execute([':cid' => $customerId]);
                            }
                            $updMatch = $conn->prepare("
                                UPDATE address
                                SET
                                    recipient_name = :recipient_name,
                                    recipient_phone = :recipient_phone,
                                    is_default = CASE WHEN :want_default = 1 THEN 1 ELSE is_default END
                                WHERE address_id = :id AND customer_id = :cid
                            ");
                            $updMatch->execute([
                                ':recipient_name' => $recipientName,
                                ':recipient_phone' => $recipientPhone !== '' ? $recipientPhone : null,
                                ':want_default' => $wantDefault,
                                ':id' => $savedAddressId,
                                ':cid' => $customerId
                            ]);
                        }
                    }

                    if ($savedAddressId === 0) {
                        if ($wantDefault === 1) {
                            $clearStmt = $conn->prepare("UPDATE address SET is_default = 0 WHERE customer_id = :cid");
                            $clearStmt->execute([':cid' => $customerId]);
                        }

                        $insStmt = $conn->prepare("
                            INSERT INTO address
                                (customer_id, recipient_name, recipient_phone, street_address, ward, district, city, is_default)
                            VALUES
                                (:cid, :recipient_name, :recipient_phone, :street, :ward, :district, :city, :is_default)
                        ");
                        $insStmt->execute([
                            ':cid' => $customerId,
                            ':recipient_name' => $recipientName,
                            ':recipient_phone' => $recipientPhone !== '' ? $recipientPhone : null,
                            ':street' => $street,
                            ':ward' => $ward !== '' ? $ward : null,
                            ':district' => $district,
                            ':city' => $city,
                            ':is_default' => $wantDefault
                        ]);
                        $savedAddressId = (int)$conn->lastInsertId();
                    }

                    $conn->commit();

                    respond(true, 'Đã lưu địa chỉ thành công!', [
                        'address_id' => $savedAddressId,
                        'addresses' => getCustomerAddresses($conn, $sessionUserId),
                        'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                    ], 201);
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    throw $e;
                }
            }

            // PUT: Đặt 1 địa chỉ làm mặc định hoặc cập nhật nội dung địa chỉ
            if ($method === 'PUT') {
                $addressId = (int)($data['address_id'] ?? 0);
                if ($addressId <= 0) {
                    respond(false, 'ID địa chỉ không hợp lệ.', [], 400);
                }

                $customerId = ensureCustomerRecord($conn, $sessionUserId);

                $checkStmt = $conn->prepare("
                    SELECT address_id, COALESCE(is_default, 0) AS is_default
                    FROM address
                    WHERE address_id = :id AND customer_id = :cid
                    LIMIT 1
                ");
                $checkStmt->execute([':id' => $addressId, ':cid' => $customerId]);
                $existingAddr = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if (!$existingAddr) {
                    respond(false, 'Không tìm thấy địa chỉ này.', [], 404);
                }

                // Chỉ đổi địa chỉ mặc định (đảm bảo chỉ duy nhất 1 địa chỉ có is_default = 1)
                if (!empty($data['set_default_only'])) {
                    $stmt = $conn->prepare("
                        UPDATE address
                        SET is_default = CASE WHEN address_id = :id THEN 1 ELSE 0 END
                        WHERE customer_id = :cid
                    ");
                    $stmt->execute([':id' => $addressId, ':cid' => $customerId]);

                    respond(true, 'Đã đặt làm địa chỉ mặc định!', [
                        'addresses' => getCustomerAddresses($conn, $sessionUserId),
                        'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                    ]);
                }

                $userRow = getUserById($conn, $sessionUserId);
                $recipientName = trim($data['recipient_name'] ?? '');
                $recipientPhone = trim($data['recipient_phone'] ?? '');
                $street = trim($data['street_address'] ?? '');
                $ward = trim($data['ward'] ?? '');
                $district = trim($data['district'] ?? '');
                $city = trim($data['city'] ?? '');
                $wantDefault = !empty($data['is_default']) ? 1 : (int)$existingAddr['is_default'];

                if ($street === '' || $district === '' || $city === '') {
                    respond(false, 'Vui lòng nhập đầy đủ Số nhà/Tên đường, Quận/Huyện và Tỉnh/Thành phố.', [], 400);
                }

                if ($recipientName === '') {
                    $recipientName = $userRow['name'] ?? $userRow['account'];
                }
                if ($recipientPhone === '') {
                    $recipientPhone = $userRow['phone'] ?? '';
                }

                $conn->beginTransaction();

                try {
                    if ($wantDefault === 1) {
                        $clearStmt = $conn->prepare("UPDATE address SET is_default = 0 WHERE customer_id = :cid");
                        $clearStmt->execute([':cid' => $customerId]);
                    }

                    $updStmt = $conn->prepare("
                        UPDATE address
                        SET
                            recipient_name = :recipient_name,
                            recipient_phone = :recipient_phone,
                            street_address = :street,
                            ward = :ward,
                            district = :district,
                            city = :city,
                            is_default = :is_default
                        WHERE address_id = :id AND customer_id = :cid
                    ");
                    $updStmt->execute([
                        ':recipient_name' => $recipientName,
                        ':recipient_phone' => $recipientPhone !== '' ? $recipientPhone : null,
                        ':street' => $street,
                        ':ward' => $ward !== '' ? $ward : null,
                        ':district' => $district,
                        ':city' => $city,
                        ':is_default' => $wantDefault,
                        ':id' => $addressId,
                        ':cid' => $customerId
                    ]);

                    $conn->commit();

                    respond(true, 'Đã cập nhật địa chỉ!', [
                        'addresses' => getCustomerAddresses($conn, $sessionUserId),
                        'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                    ]);
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    throw $e;
                }
            }

            // DELETE: Xóa 1 địa chỉ (nếu xóa địa chỉ mặc định thì tự chuyển mặc định sang địa chỉ còn lại)
            if ($method === 'DELETE') {
                $addressId = (int)($data['address_id'] ?? 0);
                if ($addressId <= 0) {
                    respond(false, 'ID địa chỉ không hợp lệ.', [], 400);
                }

                $customerId = ensureCustomerRecord($conn, $sessionUserId);

                $checkStmt = $conn->prepare("
                    SELECT address_id, COALESCE(is_default, 0) AS is_default
                    FROM address
                    WHERE address_id = :id AND customer_id = :cid
                    LIMIT 1
                ");
                $checkStmt->execute([':id' => $addressId, ':cid' => $customerId]);
                $existingAddr = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if (!$existingAddr) {
                    respond(false, 'Không tìm thấy địa chỉ này.', [], 404);
                }

                $delStmt = $conn->prepare("DELETE FROM address WHERE address_id = :id AND customer_id = :cid");
                $delStmt->execute([':id' => $addressId, ':cid' => $customerId]);

                // Nếu vừa xóa địa chỉ mặc định, tự động chọn 1 địa chỉ còn lại làm mặc định
                if ((int)$existingAddr['is_default'] === 1) {
                    $nextStmt = $conn->prepare("
                        SELECT address_id
                        FROM address
                        WHERE customer_id = :cid
                        ORDER BY address_id DESC
                        LIMIT 1
                    ");
                    $nextStmt->execute([':cid' => $customerId]);
                    $nextRow = $nextStmt->fetch(PDO::FETCH_ASSOC);

                    if ($nextRow) {
                        $promote = $conn->prepare("UPDATE address SET is_default = 1 WHERE address_id = :id");
                        $promote->execute([':id' => (int)$nextRow['address_id']]);
                    }
                }

                respond(true, 'Đã xóa địa chỉ!', [
                    'addresses' => getCustomerAddresses($conn, $sessionUserId),
                    'default_address' => getCustomerDefaultAddress($conn, $sessionUserId)
                ]);
            }

            respond(false, 'Method not allowed.', [], 405);
        } catch (PDOException $e) {
            respond(false, 'Database error: ' . $e->getMessage(), [], 500);
        }
    }

    $currentRole = $_SESSION['user']['role'] ?? $_SESSION['user']['account_type'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' && $currentRole !== 'admin') {
        respond(false, 'Admin only.', [], 403);
    }

    try {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // GET: Lấy toàn bộ users hoặc lấy 1 user theo ?id=
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $userId = (int)$_GET['id'];
                if ($userId <= 0) {
                    respond(false, 'Invalid user ID.', [], 400);
                }

                $user = getUserById($conn, $userId);
                if (!$user) {
                    respond(false, 'User not found.', [], 404);
                }

                respond(true, 'User loaded.', ['user' => $user]);
            }

            respond(true, 'Users loaded.', [
                'users' => getAllUsers($conn)
            ]);
        }

        // Đọc dữ liệu JSON cho POST, PUT, DELETE
        $data = json_decode(file_get_contents('php://input'), true);

        if (!is_array($data)) {
            respond(false, 'Invalid request data.', [], 400);
        }

        // POST: Thêm user mới
        if ($method === 'POST') {
            $account = trim($data['account'] ?? '');
            $password = (string)($data['password'] ?? '');
            $name = trim($data['name'] ?? '');
            $email = trim($data['email'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $accountType = trim($data['account_type'] ?? 'customer');

            if ($account === '' || $name === '' || strlen($password) < 6) {
                respond(false, 'Please enter valid account, name, and password (at least 6 characters).', [], 400);
            }

            if (!in_array($accountType, ['admin', 'customer'], true)) {
                respond(false, 'Invalid account type.', [], 400);
            }

            $emailVal = $email !== '' ? $email : null;
            $phoneVal = $phone !== '' ? $phone : null;
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $conn->beginTransaction();

            try {
                $stmt = $conn->prepare("
                    INSERT INTO `user`
                        (account, password_hash, name, email, phone, account_type)
                    VALUES
                        (:account, :password_hash, :name, :email, :phone, :account_type)
                ");

                $stmt->execute([
                    ':account' => $account,
                    ':password_hash' => $passwordHash,
                    ':name' => $name,
                    ':email' => $emailVal,
                    ':phone' => $phoneVal,
                    ':account_type' => $accountType
                ]);

                $newUserId = (int)$conn->lastInsertId();

                if ($accountType === 'customer') {
                    $custStmt = $conn->prepare("
                        INSERT INTO customer (user_id, loyalty_points)
                        VALUES (:user_id, 0)
                    ");
                    $custStmt->execute([':user_id' => $newUserId]);
                }

                $conn->commit();

                // Tự động đồng bộ user mới thêm từ Database ra file data_users.txt
                exportUsersFromDatabaseToTxt($conn);

                respond(true, 'User added successfully.', [
                    'user_id' => $newUserId
                ], 201);
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                if ($e->getCode() === '23000') {
                    respond(false, 'Account or email already exists.', [], 409);
                }
                throw $e;
            }
        }

        // PUT: Cập nhật user
        if ($method === 'PUT') {
            $userId = (int)($data['user_id'] ?? $data['id'] ?? 0);
            $account = trim($data['account'] ?? '');
            $name = trim($data['name'] ?? '');
            $email = trim($data['email'] ?? '');
            $phone = trim($data['phone'] ?? '');
            $accountType = trim($data['account_type'] ?? 'customer');
            $password = (string)($data['password'] ?? '');

            if ($userId <= 0 || $account === '' || $name === '') {
                respond(false, 'Please enter valid user information.', [], 400);
            }

            if (!in_array($accountType, ['admin', 'customer'], true)) {
                respond(false, 'Invalid account type.', [], 400);
            }

            $emailVal = $email !== '' ? $email : null;
            $phoneVal = $phone !== '' ? $phone : null;

            $conn->beginTransaction();

            try {
                if ($password !== '') {
                    if (strlen($password) < 6) {
                        $conn->rollBack();
                        respond(false, 'Password must be at least 6 characters.', [], 400);
                    }

                    $stmt = $conn->prepare("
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

                    $stmt->execute([
                        ':account' => $account,
                        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        ':name' => $name,
                        ':email' => $emailVal,
                        ':phone' => $phoneVal,
                        ':account_type' => $accountType,
                        ':user_id' => $userId
                    ]);
                } else {
                    $stmt = $conn->prepare("
                        UPDATE `user`
                        SET
                            account = :account,
                            name = :name,
                            email = :email,
                            phone = :phone,
                            account_type = :account_type
                        WHERE user_id = :user_id
                    ");

                    $stmt->execute([
                        ':account' => $account,
                        ':name' => $name,
                        ':email' => $emailVal,
                        ':phone' => $phoneVal,
                        ':account_type' => $accountType,
                        ':user_id' => $userId
                    ]);
                }

                if ($accountType === 'customer') {
                    $checkCust = $conn->prepare("SELECT customer_id FROM customer WHERE user_id = :user_id");
                    $checkCust->execute([':user_id' => $userId]);
                    if (!$checkCust->fetch()) {
                        $insCust = $conn->prepare("INSERT INTO customer (user_id, loyalty_points) VALUES (:user_id, 0)");
                        $insCust->execute([':user_id' => $userId]);
                    }
                }

                $conn->commit();

                // Tự động đồng bộ user vừa chỉnh sửa từ Database ra file data_users.txt
                exportUsersFromDatabaseToTxt($conn);

                respond(true, 'User updated successfully.');
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                if ($e->getCode() === '23000') {
                    respond(false, 'Account or email already exists.', [], 409);
                }
                throw $e;
            }
        }

        // DELETE: Xóa user
        if ($method === 'DELETE') {
            $userId = (int)($data['user_id'] ?? $data['id'] ?? 0);
            $currentUserId = (int)($_SESSION['user']['user_id'] ?? $_SESSION['user']['id'] ?? 0);

            if ($userId <= 0) {
                respond(false, 'Invalid user ID.', [], 400);
            }

            if ($currentUserId > 0 && $userId === $currentUserId) {
                respond(false, 'You cannot delete your currently logged-in account.', [], 400);
            }

            $stmt = $conn->prepare("DELETE FROM `user` WHERE user_id = :user_id");
            $stmt->execute([':user_id' => $userId]);

            if ($stmt->rowCount() === 0) {
                respond(false, 'User not found.', [], 404);
            }

            // Tự động đồng bộ danh sách user (và giỏ hàng bị xóa theo CASCADE nếu có) ra file .txt
            exportUsersFromDatabaseToTxt($conn);
            exportAllCartsDataToTxt($conn);

            respond(true, 'User deleted successfully.');
        }

        respond(false, 'Method not allowed.', [], 405);
    } catch (PDOException $e) {
        respond(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}
