
<?php
require_once __DIR__ . '/database/sync.php';
require_once __DIR__ . '/includes/auth.php';
$page = $_GET['page'] ?? 'home';

$allowedPages = [
    'home',
    'products',
    'cart',
    'checkout',
    'admin'
];

if (!in_array($page, $allowedPages)) {
    $page = 'home';
}

if ($page === 'admin') require_admin();
if (isset($_GET['login']) && !current_user()) $authError = 'Please log in with an admin account.';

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

    <!-- CSS chung -->
    <link rel="stylesheet" href="css/style.css">

    <!-- CSS riêng từng page -->
    <link rel="stylesheet" href="css/<?php echo htmlspecialchars($page); ?>.css">
</head>

<body>

    <!-- HEADER CHUNG -->
    <?php include 'includes/header.php'; ?>

    <!-- NỘI DUNG TỪNG PAGE -->
    <main>
        <?php include "pages/$page.php"; ?>
    </main>
    
    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>

</body>
</html>
