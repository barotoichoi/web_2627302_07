<?php
require_once __DIR__ . '/../api/orders.php';
$currentPage = $_GET['page'] ?? 'home';
?>
<nav class="navbar navbar-expand-lg sticky-top">
      <div class="container-fluid">
        <!-- Logo -->
        <a class="navbar-brand" href="index.php?page=home">
          <div class="logo-icon">
            <i class="bi bi-journal-text"></i>
          </div>

          <div>
            UniStationery
            <span class="brand-subtitle">CURATION & PAPER</span>
          </div>
        </a>

        <!-- Mobile Toggle -->
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#mainNavbar"
        >
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
          <!-- Menu -->
          <ul class="navbar-nav mx-lg-3 me-auto">
            <li class="nav-item">
              <a class="nav-link <?= $currentPage === 'home' ? 'active' : ''?> " href="index.php?page=home">Home</a>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $currentPage === 'products' ? 'active' : ''?>" href="index.php?page=products">Products</a>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $currentPage === 'cart' ? 'active' : ''?>" href="index.php?page=cart">Cart</a>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $currentPage === 'checkout' ? 'active' : ''?>" href="index.php?page=checkout">Checkout</a>
            </li>

<?php if (is_admin()): ?>
            <li class="nav-item">
              <a class="nav-link <?= $currentPage === 'admin' ? 'active' : ''?>" href="index.php?page=admin">Admin Portal</a>
            </li>
<?php endif; ?>
          </ul>

          <!-- Right Header -->
          <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="search-box">
              <i class="bi bi-search"></i>
              <input
                type="text"
                placeholder="Search fountain pens, journals..."
              />
            </div>

            <?php if (current_user()): ?>
              <?php if (!is_admin()): ?>
              <a href="#" class="account-link account-profile-trigger js-open-profile-modal" title="Chỉnh sửa thông tin cá nhân">
                <i class="bi bi-person-circle"></i>
                <span id="headerUserDisplayName"><?= htmlspecialchars(current_user()['name'] ?? current_user()['account']) ?></span>
                <i class="bi bi-pencil-square" style="font-size: 11px;"></i>
              </a>
              <?php else: ?>
              <span class="account-link"><i class="bi bi-person-circle"></i> <?= htmlspecialchars(current_user()['name'] ?? current_user()['account']) ?></span>
              <?php endif; ?>
            <form method="POST" action="index.php" class="m-0">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-sm btn-outline-secondary">Log out</button>
            </form>
            <?php else: ?>
            <a href="#" class="account-link js-open-login-modal">
              <i class="bi bi-person-circle"></i> Account
            </a>
            <?php endif; ?>

            <?php if (current_user() && !is_admin()):
              $headerActiveOrders = getActiveOrderCount(
                  $conn,
                  (int)(current_user()['user_id'] ?? current_user()['id'] ?? 0)
              );
            ?>
            <button type="button" class="cart-button orders-header-btn js-open-orders-modal" title="Xem đơn hàng đang vận chuyển & lịch sử đơn hàng">
              <i class="bi bi-truck"></i>
              <span class="orders-header-btn-text">
                <span>Đơn hàng</span>
                <small><span id="headerActiveOrderCount"><?= (int)$headerActiveOrders ?></span> đang giao &middot; Lịch sử</small>
              </span>
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </nav>

<?php include __DIR__ . '/login_register.php'; ?>
<?php include __DIR__ . '/profile_modal.php'; ?>
<?php include __DIR__ . '/orders_modal.php'; ?>