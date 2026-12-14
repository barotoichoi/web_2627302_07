<?php
$currentPage = 'admin';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$users = getAllUsers($conn);

$stmt = $conn->query("
    SELECT DISTINCT category AS id, category AS name
    FROM product
    ORDER BY category ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<div class="admin-page"
     id="adminPage"
     data-current-user-id="<?= (int)(current_user()['user_id'] ?? current_user()['id'] ?? 0) ?>"
     data-users="<?= htmlspecialchars(json_encode($users, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>">
    <div class="admin-container">
    <aside class="admin-sidebar">
        <div class="admin-menu">
            <p class="admin-menu-title">ADMIN PORTAL</p>

            <a href="#" class="admin-nav-link active" data-section="dashboard">
                <i class="bi bi-grid"></i>
                Dashboard
            </a>

            <a href="#" class="admin-nav-link" data-section="products">
                <i class="bi bi-box-seam"></i>
                Products
            </a>

            <a href="#" class="admin-nav-link" data-section="users">
                <i class="bi bi-people"></i>
                Users
            </a>
        </div>

        <div class="admin-sidebar-bottom">
            <div class="admin-sidebar-avatar">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <strong><?= htmlspecialchars(current_user()['name'] ?? current_user()['account'] ?? 'Administrator') ?></strong>
                <small>Admin Account</small>
            </div>
        </div>
    </aside>

    <main class="admin-main">
        <!-- DASHBOARD -->
        <section id="adminDashboard" class="admin-section active">
            <header class="admin-header">
                <div>
                    <h1>Dashboard</h1>
                    <p>Welcome back! Here's your store overview.</p>
                </div>
                <span class="admin-date" id="adminDate"></span>
            </header>

            <div class="admin-stats">
                <div class="admin-stat-card">
                    <div class="admin-stat-icon blue">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <p>Total Products</p>
                    <h2 id="statProducts">0</h2>
                    <small>Products in your store</small>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-icon green">
                        <i class="bi bi-cart-check"></i>
                    </div>
                    <p>Total Orders</p>
                    <h2 id="statOrders">0</h2>
                    <small>Orders received</small>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-icon purple">
                        <i class="bi bi-people"></i>
                    </div>
                    <p>Customers</p>
                    <h2 id="statCustomers">0</h2>
                    <small>Registered customers</small>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-icon orange">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <p>Total Revenue</p>
                    <h2 id="statRevenue">0.00</h2>
                    <small>Completed orders</small>
                </div>
            </div>

            <div class="admin-content-card">
                <div class="admin-card-heading">
                    <div>
                        <h3>Recent Orders</h3>
                        <p>Latest orders from your customers</p>
                    </div>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="recentOrders">
                            <tr>
                                <td colspan="5" class="admin-empty">
                                    No orders yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- PRODUCT MANAGEMENT -->
        <section id="adminProducts" class="admin-section">
            <header class="admin-header">
                <div>
                    <div class="admin-title-row">
                        <h1>Product Management</h1>
                        <span class="admin-count-pill" id="adminProductCountPill">0 Products</span>
                    </div>
                    <p>Curate and manage your stationery catalog.</p>
                </div>

                <button class="admin-primary-btn" id="addProductBtn">
                    <i class="bi bi-plus-lg"></i>
                    Add Product
                </button>
            </header>

            <div class="admin-content-card">
                <div class="admin-product-toolbar">
                    <div class="admin-search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            id="productSearch"
                            placeholder="Search products by name..."
                        >
                    </div>

                    <select id="productCategoryFilter" class="form-select admin-filter-select">
                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['name']) ?>">
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminProductList"></tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminProductPaginationBar">
                    <span class="admin-page-info" id="adminProductPageInfo"></span>
                    <div class="admin-pagination" id="adminProductPagination"></div>
                </div>
            </div>
        </section>

        <section id="adminUsers" class="admin-section">
            <header class="admin-header">
                <div>
                    <div class="admin-title-row">
                        <h1>User Management</h1>
                        <span class="admin-count-pill" id="adminUserCountPill"><?= count($users) ?> Users</span>
                    </div>
                    <p>Manage administrator and customer accounts.</p>
                </div>

                <button class="admin-primary-btn" id="addUserBtn">
                    <i class="bi bi-plus-lg"></i>
                    Add User
                </button>
            </header>

            <div class="admin-content-card">
                <div class="admin-product-toolbar">
                    <div class="admin-search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            id="userSearch"
                            placeholder="Search users by account, name, email or phone..."
                        >
                    </div>

                    <select id="userRoleFilter" class="form-select admin-filter-select">
                        <option value="">All Roles</option>
                        <option value="customer">Customer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Account</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminUserList"></tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminUserPaginationBar">
                    <span class="admin-page-info" id="adminUserPageInfo"></span>
                    <div class="admin-pagination" id="adminUserPagination"></div>
                </div>
            </div>
        </section>
    </main>
    </div>
</div>

<!-- ADD / EDIT USER MODAL -->
<div class="admin-modal" id="userModal">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 id="userModalTitle">Add User</h3>
            <button type="button" id="closeUserModal">&times;</button>
        </div>

        <form id="userForm">
            <input type="hidden" id="editUserId">

            <label>Account *</label>
            <input type="text" id="userAccount" placeholder="e.g. nguyenvana" required>

            <label>Full Name *</label>
            <input type="text" id="userName" placeholder="e.g. Nguyễn Văn A" required>

            <label>Email</label>
            <input type="email" id="userEmail" placeholder="e.g. user@example.com">

            <label>Phone</label>
            <input type="tel" id="userPhone" placeholder="e.g. 0912345678">

            <label>Role *</label>
            <select id="userRole" required>
                <option value="customer">Customer</option>
                <option value="admin">Admin</option>
            </select>

            <label id="userPasswordLabel">Password *</label>
            <input type="password" id="userPassword" minlength="6" placeholder="At least 6 characters" required>

            <div class="admin-modal-actions">
                <button type="button" class="admin-cancel-btn" id="cancelUser">
                    Cancel
                </button>
                <button type="submit" class="admin-primary-btn">
                    Save User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ADD / EDIT PRODUCT MODAL -->
<div class="admin-modal" id="productModal">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 id="modalTitle">Add Product</h3>
            <button type="button" id="closeProductModal">&times;</button>
        </div>

        <form id="productForm">
            <input type="hidden" id="editProductId">

            <label>Product Name</label>
            <input type="text" id="productName" required>

            <label>Category</label>
            <select id="productCategory" required>
                <option value="">Select category</option>

                <?php foreach ($categories as $category): ?>
                    <option value="<?= htmlspecialchars($category['name']) ?>">
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Price (VNĐ)</label>
            <input type="number" id="productPrice" min="0" step="0.01" required>

            <label>Stock</label>
            <input type="number" id="productStock" min="0" step="1" required>

            <label>Image Path / URL</label>
            <input type="text" id="productImage" placeholder="img/product-01.jpg or https://example.com/image.jpg">

            <div class="admin-modal-actions">
                <button type="button" class="admin-cancel-btn" id="cancelProduct">
                    Cancel
                </button>
                <button type="submit" class="admin-primary-btn">
                    Save Product
                </button>
            </div>
        </form>
    </div>
</div>
