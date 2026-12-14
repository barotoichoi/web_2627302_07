<?php
require_once __DIR__ . '/../api/users.php';
require_once __DIR__ . '/../database/user_data_sync.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$authError = '';
$authSuccess = '';
$activeTab = 'login';

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    $user = current_user();
    if (!$user) {
        return false;
    }
    return (($user['account_type'] ?? $user['role'] ?? '') === 'admin');
}

function require_admin(): void {
    if (!is_admin()) {
        $prefix = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/pages/') ? '../' : '';
        header('Location: ' . $prefix . 'index.php?login=1');
        exit;
    }
}

/**
 * Kiểm tra mật khẩu: hỗ trợ cả mật khẩu đã mã hóa password_hash()
 * và mật khẩu mẫu dạng chuỗi thuần trong data_users.txt (ví dụ: 123456)
 */
function verify_user_password(string $inputPassword, string $storedHash): bool {
    if ($storedHash === '') {
        return false;
    }

    $info = password_get_info($storedHash);
    if (!empty($info['algo'])) {
        return password_verify($inputPassword, $storedHash);
    }

    return hash_equals($storedHash, $inputPassword);
}

function login_user(array $user, bool $remember = false): void {
    session_regenerate_id(true);

    if ($remember && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            session_id(),
            time() + 7 * 24 * 3600,
            $params['path'] ?: '/',
            $params['domain'] ?: '',
            (bool)$params['secure'],
            true
        );
    }

    $accountType = $user['account_type'] ?? 'customer';

    $_SESSION['user'] = [
        'id' => (int)$user['user_id'],
        'user_id' => (int)$user['user_id'],
        'customer_id' => isset($user['customer_id']) ? (int)$user['customer_id'] : null,
        'account' => $user['account'],
        'name' => $user['name'] ?? $user['account'],
        'email' => $user['email'] ?? null,
        'phone' => $user['phone'] ?? null,
        'account_type' => $accountType,
        'role' => $accountType
    ];

    if ($accountType === 'admin') {
        header('Location: index.php?page=admin');
        exit;
    }

    $allowedRedirectPages = [
        'home',
        'products',
        'cart',
        'checkout',
        'payment_qr',
        'order_confirmed_cash',
        'order_confirmed_bank',
        'payment_failed'
    ];
    $currentPage = $_GET['page'] ?? 'home';
    $targetPage = in_array($currentPage, $allowedRedirectPages, true) ? $currentPage : 'home';

    header('Location: index.php?page=' . $targetPage);
    exit;
}

$action = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? ($_POST['action'] ?? '') : '';

// Đăng xuất
if ($action === 'logout') {
    $_SESSION = [];

    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?: '/',
            $params['domain'] ?: '',
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();
    header('Location: index.php?page=home');
    exit;
}

// Đăng nhập (cho phép đăng nhập bằng account, email hoặc số điện thoại)
if ($action === 'login') {
    $activeTab = 'login';
    $identifier = trim($_POST['account'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if ($identifier === '' || $password === '') {
        $authError = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.';
    } else {
        $stmt = $conn->prepare("
            SELECT
                u.user_id,
                u.account,
                u.password_hash,
                u.name,
                u.email,
                u.phone,
                u.account_type,
                c.customer_id
            FROM `user` u
            LEFT JOIN customer c ON c.user_id = u.user_id
            WHERE u.account = :id_account
               OR u.email = :id_email
               OR u.phone = :id_phone
            LIMIT 1
        ");
        $stmt->execute([
            ':id_account' => $identifier,
            ':id_email' => $identifier,
            ':id_phone' => $identifier
        ]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && verify_user_password($password, (string)$user['password_hash'])) {
            login_user($user, $remember);
        } else {
            $authError = 'Tài khoản, email/số điện thoại hoặc mật khẩu không đúng.';
        }
    }
}

// Đăng ký tài khoản customer mới
if ($action === 'register') {
    $activeTab = 'register';
    $name = trim($_POST['reg_name'] ?? '');
    $account = trim($_POST['reg_account'] ?? '');
    $pass = (string)($_POST['reg_password'] ?? '');
    $confirmPass = (string)($_POST['reg_confirm_password'] ?? '');

    if ($account === '' || strlen($pass) < 6) {
        $authError = 'Vui lòng nhập tài khoản/email và mật khẩu tối thiểu 6 ký tự.';
    } elseif ($pass !== $confirmPass) {
        $authError = 'Mật khẩu xác nhận không khớp.';
    } else {
        $displayName = $name !== '' ? $name : $account;
        $emailVal = filter_var($account, FILTER_VALIDATE_EMAIL) ? $account : null;
        $phoneVal = ($emailVal === null && preg_match('/^[0-9+\-\s]{8,20}$/', $account))
            ? preg_replace('/\s+/', '', $account)
            : null;

        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare("
                INSERT INTO `user`
                    (account, password_hash, name, email, phone, account_type)
                VALUES
                    (:account, :password_hash, :name, :email, :phone, 'customer')
            ");
            $stmt->execute([
                ':account' => $account,
                ':password_hash' => password_hash($pass, PASSWORD_DEFAULT),
                ':name' => $displayName,
                ':email' => $emailVal,
                ':phone' => $phoneVal
            ]);

            $newUserId = (int)$conn->lastInsertId();

            $custStmt = $conn->prepare("
                INSERT INTO customer (user_id, loyalty_points)
                VALUES (:user_id, 0)
            ");
            $custStmt->execute([':user_id' => $newUserId]);
            $newCustomerId = (int)$conn->lastInsertId();

            $conn->commit();

            // Tự động đồng bộ tài khoản mới đăng ký ra file data_users.txt
            exportUsersFromDatabaseToTxt($conn);

            login_user([
                'user_id' => $newUserId,
                'customer_id' => $newCustomerId,
                'account' => $account,
                'name' => $displayName,
                'email' => $emailVal,
                'phone' => $phoneVal,
                'account_type' => 'customer'
            ]);
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $authError = $e->getCode() === '23000'
                ? 'Tài khoản hoặc email này đã tồn tại.'
                : 'Không thể đăng ký tài khoản. Vui lòng thử lại.';
        }
    }
}
