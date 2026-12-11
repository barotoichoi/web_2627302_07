<?php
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
            <span class="account-link"><i class="bi bi-person-circle"></i> <?= htmlspecialchars(current_user()['account']) ?></span>
            <form method="POST" action="index.php" class="m-0">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-sm btn-outline-secondary">Log out</button>
            </form>
            <?php else: ?>
            <a href="#" class="account-link js-open-login-modal">
              <i class="bi bi-person-circle"></i> Account
            </a>
            <?php endif; ?>

            <button class="cart-button">
              <i class="bi bi-bag"></i>
              $<span id="cartTotal">56.50</span>
              <small><span id="cartCount">3</span> items</small>
            </button>

            <?php if (!current_user()): ?>
            <button type="button" class="user-button js-open-login-modal" title="Account">
              <i class="bi bi-person"></i>
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </nav>

<?php include __DIR__ . '/login_register.php'; ?>