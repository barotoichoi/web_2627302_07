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

            <a href="#" class="admin-nav-link" data-section="orders">
                <i class="bi bi-bag-check"></i>
                Orders
            </a>

            <a href="#" class="admin-nav-link" data-section="promotions">
                <i class="bi bi-ticket-perforated"></i>
                Promotions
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
                    <button type="button" class="admin-link-btn" id="viewAllOrdersBtn">
                        View All Orders <i class="bi bi-arrow-right"></i>
                    </button>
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

        <!-- ORDER MANAGEMENT -->
        <section id="adminOrders" class="admin-section">
            <header class="admin-header">
                <div>
                    <div class="admin-title-row">
                        <h1>Order Management</h1>
                        <span class="admin-count-pill" id="adminOrderCountPill">0 Orders</span>
                    </div>
                    <p>Track, update delivery &amp; payment status, and manage customer orders.</p>
                </div>
            </header>

            <div class="admin-content-card">
                <div class="admin-product-toolbar">
                    <div class="admin-search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            id="orderSearch"
                            placeholder="Search by order code, customer, phone or address..."
                        >
                    </div>

                    <div class="admin-toolbar-filters">
                        <select id="orderStatusFilter" class="form-select admin-filter-select">
                            <option value="">All Order Status</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>

                        <select id="orderPaymentFilter" class="form-select admin-filter-select">
                            <option value="">All Payments</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="paid">Paid</option>
                            <option value="failed">Failed</option>
                            <option value="refunded">Refunded</option>
                        </select>
                    </div>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Delivery / Method</th>
                                <th>Total</th>
                                <th>Order Status</th>
                                <th>Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminOrderList"></tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminOrderPaginationBar">
                    <span class="admin-page-info" id="adminOrderPageInfo"></span>
                    <div class="admin-pagination" id="adminOrderPagination"></div>
                </div>
            </div>
        </section>

        <!-- PROMOTION MANAGEMENT -->
        <section id="adminPromotions" class="admin-section">
            <header class="admin-header">
                <div>
                    <div class="admin-title-row">
                        <h1>Promotion Management</h1>
                        <span class="admin-count-pill" id="adminPromotionCountPill">0 Promotions</span>
                    </div>
                    <p>Create and manage discount codes and promotional campaigns.</p>
                </div>

                <button class="admin-primary-btn" id="addPromotionBtn">
                    <i class="bi bi-plus-lg"></i>
                    Add Promotion
                </button>
            </header>

            <div class="admin-content-card">
                <div class="admin-product-toolbar">
                    <div class="admin-search-box">
                        <i class="bi bi-search"></i>
                        <input
                            type="text"
                            id="promotionSearch"
                            placeholder="Search promotions by code, name or description..."
                        >
                    </div>

                    <div class="admin-toolbar-filters">
                        <select id="promotionTypeFilter" class="form-select admin-filter-select">
                            <option value="">All Discount Types</option>
                            <option value="percent">Percent (%)</option>
                            <option value="fixed">Fixed Amount (VNĐ)</option>
                        </select>

                        <select id="promotionStatusFilter" class="form-select admin-filter-select">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="expired">Expired</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Code &amp; Name</th>
                                <th>Discount</th>
                                <th>Min Order</th>
                                <th>Usage</th>
                                <th>Valid Period</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminPromotionList"></tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminPromotionPaginationBar">
                    <span class="admin-page-info" id="adminPromotionPageInfo"></span>
                    <div class="admin-pagination" id="adminPromotionPagination"></div>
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

            <label>Image File Name</label>
            <input type="text" id="productImage" placeholder="e.g. Blue Gel Pen.jpg">
            <small class="admin-input-hint" id="productImageHint">Tên sản phẩm&gt;.jpg</small>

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

<!-- ORDER DETAIL & STATUS UPDATE MODAL -->
<div class="admin-modal" id="orderModal">
    <div class="admin-modal-content admin-modal-wide">
        <div class="admin-modal-header">
            <h3 id="orderModalTitle">Order Details</h3>
            <button type="button" id="closeOrderModal">&times;</button>
        </div>

        <div id="orderModalMeta" class="admin-order-meta-grid"></div>

        <div class="admin-order-items-box">
            <h4>Ordered Items</h4>
            <div id="orderModalItems" class="admin-order-items-list"></div>
            <div id="orderModalTotals" class="admin-order-totals"></div>
        </div>

        <form id="orderForm">
            <input type="hidden" id="editOrderId">

            <div class="admin-form-row">
                <div>
                    <label>Order Status *</label>
                    <select id="editOrderStatus" required>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div>
                    <label>Payment Status *</label>
                    <select id="editPaymentStatus" required>
                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>
            </div>

            <div class="admin-form-row">
                <div>
                    <label>Recipient Phone *</label>
                    <input type="tel" id="editOrderPhone" required>
                </div>

                <div>
                    <label>Street Address *</label>
                    <input type="text" id="editOrderAddress" required>
                </div>
            </div>

            <div class="admin-form-row admin-form-row-3">
                <div>
                    <label>Ward</label>
                    <input type="text" id="editOrderWard">
                </div>

                <div>
                    <label>District</label>
                    <input type="text" id="editOrderDistrict">
                </div>

                <div>
                    <label>City / Province</label>
                    <input type="text" id="editOrderCity">
                </div>
            </div>

            <label>Order Note</label>
            <input type="text" id="editOrderNote" placeholder="Customer or delivery note...">

            <div class="admin-modal-actions">
                <button type="button" class="admin-cancel-btn" id="cancelOrderModal">
                    Close
                </button>
                <button type="submit" class="admin-primary-btn">
                    Update Order
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ADD / EDIT PROMOTION MODAL -->
<div class="admin-modal" id="promotionModal">
    <div class="admin-modal-content admin-modal-medium">
        <div class="admin-modal-header">
            <h3 id="promotionModalTitle">Add Promotion</h3>
            <button type="button" id="closePromotionModal">&times;</button>
        </div>

        <form id="promotionForm">
            <input type="hidden" id="editPromotionId">

            <div class="admin-form-row">
                <div>
                    <label>Promotion Code *</label>
                    <input type="text" id="promotionCode" placeholder="e.g. WELCOME10" style="text-transform: uppercase;" required>
                </div>

                <div>
                    <label>Status *</label>
                    <select id="promotionStatus" required>
                        <option value="1">Active (Enabled)</option>
                        <option value="0">Inactive (Disabled)</option>
                    </select>
                </div>
            </div>

            <label>Promotion Name *</label>
            <input type="text" id="promotionName" placeholder="e.g. Welcome Discount 10%" required>

            <label>Description</label>
            <input type="text" id="promotionDescription" placeholder="e.g. Discount 10% for new customers.">

            <div class="admin-form-row">
                <div>
                    <label>Discount Type *</label>
                    <select id="promotionDiscountType" required>
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed Amount (VNĐ)</option>
                    </select>
                </div>

                <div>
                    <label id="promotionDiscountValueLabel">Discount Value (%) *</label>
                    <input type="number" id="promotionDiscountValue" min="0.01" step="0.01" placeholder="e.g. 10" required>
                </div>
            </div>

            <div class="admin-form-row">
                <div id="promotionMaxDiscountWrap">
                    <label>Max Discount (VNĐ)</label>
                    <input type="number" id="promotionMaxDiscount" min="0" step="1" placeholder="Optional cap for %">
                </div>

                <div>
                    <label>Min Order Amount (VNĐ) *</label>
                    <input type="number" id="promotionMinOrder" min="0" step="1" value="0" required>
                </div>
            </div>

            <label>Usage Limit (leave blank for unlimited)</label>
            <input type="number" id="promotionUsageLimit" min="1" step="1" placeholder="e.g. 100">

            <div class="admin-form-row">
                <div>
                    <label>Start Date *</label>
                    <input type="date" id="promotionStartDate" required>
                </div>

                <div>
                    <label>End Date *</label>
                    <input type="date" id="promotionEndDate" required>
                </div>
            </div>

            <div class="admin-modal-actions">
                <button type="button" class="admin-cancel-btn" id="cancelPromotion">
                    Cancel
                </button>
                <button type="submit" class="admin-primary-btn">
                    Save Promotion
                </button>
            </div>
        </form>
    </div>
</div>
