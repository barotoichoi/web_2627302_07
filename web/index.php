<?php
ob_start();
require_once __DIR__ . '/database/sync.php';
if (trim((string)ob_get_contents()) === '') {
    ob_end_clean();
} else {
    ob_end_flush();
}
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/api/cart.php';

$cartSyncUser = current_user();
$cartSyncUserId = ($cartSyncUser && !is_admin())
    ? (int)($cartSyncUser['user_id'] ?? $cartSyncUser['id'] ?? 0)
    : 0;
$serverCartItems = $cartSyncUserId > 0
    ? getCustomerCartItems($conn, $cartSyncUserId)
    : [];

$page = $_GET['page'] ?? 'home';

$allowedPages = [
    'home',
    'products',
    'cart',
    'checkout',
    'payment_qr',
    'order_confirmed_cash',
    'order_confirmed_bank',
    'payment_failed',
    'admin'
];

$paymentPages = [
    'payment_qr',
    'order_confirmed_cash',
    'order_confirmed_bank',
    'payment_failed'
];

if (!in_array($page, $allowedPages)) {
    $page = 'home';
}

$pageCss = in_array($page, $paymentPages, true) ? 'payment' : $page;

if ($page === 'admin') require_admin();
if (isset($_GET['login']) && !is_admin()) $authError = 'Please sign in with an Admin account.';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>UniStationery</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <?php
    $styleVer = @filemtime(__DIR__ . '/css/style.css') ?: 1;
    $pageCssVer = @filemtime(__DIR__ . "/css/$pageCss.css") ?: 1;
    $flowJsVer = @filemtime(__DIR__ . '/js/payment-flow.js') ?: 1;
    $scriptJsVer = @filemtime(__DIR__ . '/js/script.js') ?: 1;
    $pageJsVer = file_exists(__DIR__ . "/js/$page.js") ? (@filemtime(__DIR__ . "/js/$page.js") ?: 1) : 1;
    ?>

    <!-- Shared stylesheet -->
    <link rel="stylesheet" href="css/style.css?v=<?= $styleVer ?>">

    <!-- Page-specific stylesheet -->
    <link rel="stylesheet" href="css/<?php echo htmlspecialchars($pageCss); ?>.css?v=<?= $pageCssVer ?>">

    <!-- Payment flow state helpers -->
    <script src="js/payment-flow.js?v=<?= $flowJsVer ?>"></script>
</head>

<body data-cart-user-id="<?= $cartSyncUserId ?>"
      data-server-cart="<?= htmlspecialchars(json_encode($serverCartItems, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>">

    <!-- SHARED HEADER -->
    <?php include 'includes/header.php'; ?>

    <!-- PAGE CONTENT -->
    <main>
        <?php include "pages/$page.php"; ?>
    </main>
    
    <!-- Shared scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js?v=<?= $scriptJsVer ?>"></script>

    <!-- Page-specific script -->
    <?php if (file_exists(__DIR__ . "/js/$page.js")): ?>
        <script src="js/<?php echo htmlspecialchars($page); ?>.js?v=<?= $pageJsVer ?>"></script>
    <?php endif; ?>

</body>
</html>
