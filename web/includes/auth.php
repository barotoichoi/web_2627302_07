<?php
require_once __DIR__ . '/../../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$authError = '';
$authSuccess = '';
$activeTab = 'login';

function current_user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (current_user()['role'] ?? '') === 'admin'; }
function require_admin() {
    if (!is_admin()) { header('Location: ' . (str_contains($_SERVER['SCRIPT_NAME'], '/pages/') ? '../' : '') . 'index.php?login=1'); exit; }
}
function login_user($id, $account, $role) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$id, 'account' => $account, 'role' => $role];
    header('Location: index.php?page=' . ($role === 'admin' ? 'admin' : 'home'));
    exit;
}

$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($action === 'login') {
    $stmt = $conn->prepare('SELECT * FROM users WHERE account = ?');
    $stmt->execute([trim($_POST['account'] ?? '')]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        login_user($u['user_id'], $u['account'], $u['role']);
    }
    $authError = 'Wrong email/phone or password.';
}

if ($action === 'register') {
    $activeTab = 'register';
    $account = trim($_POST['reg_account'] ?? '');
    $pass = $_POST['reg_password'] ?? '';
    if ($account === '' || strlen($pass) < 6) {
        $authError = 'Enter an email/phone and a password of at least 6 characters.';
    } elseif ($pass !== ($_POST['reg_confirm_password'] ?? '')) {
        $authError = 'Passwords do not match.';
    } else {
        try {
            $conn->beginTransaction();
            $conn->prepare("INSERT INTO users (account, password_hash, role) VALUES (?, ?, 'customer')")
                 ->execute([$account, password_hash($pass, PASSWORD_DEFAULT)]);
            $id = $conn->lastInsertId();
            $conn->prepare('INSERT INTO customer (user_id) VALUES (?)')->execute([$id]);
            $conn->commit();
            login_user($id, $account, 'customer');
        } catch (PDOException $e) {
            $conn->rollBack();
            $authError = $e->getCode() === '23000' ? 'This account already exists.' : 'Could not register.';
        }
    }
}
