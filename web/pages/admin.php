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


<div class="admin-page">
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


<script>
(function () {
    let products = [];
    let users = <?= json_encode($users, JSON_UNESCAPED_UNICODE) ?>;

    const ORDERS_KEY = 'uniStationeryOrders';
    const API_URL = 'api/products.php';
    const USERS_API_URL = 'api/users.php';
    const CURRENT_USER_ID = <?= (int)(current_user()['user_id'] ?? current_user()['id'] ?? 0) ?>;

    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');
    const productList = document.getElementById('adminProductList');
    const productPageInfo = document.getElementById('adminProductPageInfo');
    const productPagination = document.getElementById('adminProductPagination');

    const PRODUCTS_PER_PAGE = 10;
    let currentProductPage = 1;

    const userModal = document.getElementById('userModal');
    const userForm = document.getElementById('userForm');
    const userList = document.getElementById('adminUserList');
    const userPageInfo = document.getElementById('adminUserPageInfo');
    const userPagination = document.getElementById('adminUserPagination');

    const USERS_PER_PAGE = 8;
    let currentUserPage = 1;

    // Chuyển dữ liệu thành chuỗi an toàn khi hiển thị HTML
    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function formatPrice(price) {
        return '$' + Number(price || 0).toFixed(2);
    }

    // Gửi yêu cầu đến API
    async function apiRequest(method, data = null) {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data !== null) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(API_URL, options);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Request failed.');
        }

        return result;
    }

    // Lấy sản phẩm từ SQL
    async function loadProducts() {
        try {
            const result = await apiRequest('GET');

            products = result.products || [];

            renderProducts();
            renderDashboard();

        } catch (error) {
            console.error('Load products error:', error);

            productList.innerHTML = `
                <tr>
                    <td colspan="5" class="admin-empty">
                        Cannot load products from database.
                    </td>
                </tr>
            `;

            alert(error.message);
        }
    }

    function buildPageList(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        const pages = [1];
        if (current > 3) pages.push('...');

        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);
        for (let p = start; p <= end; p++) {
            pages.push(p);
        }

        if (current < total - 2) pages.push('...');
        pages.push(total);
        return pages;
    }

    function renderProductPagination(totalPages, totalCount, startIndex, endIndex) {
        if (totalCount === 0) {
            productPageInfo.textContent = 'Showing 0 products';
            productPagination.innerHTML = '';
            return;
        }

        productPageInfo.innerHTML =
            `Displaying <strong>${startIndex + 1}–${endIndex}</strong> of <strong>${totalCount}</strong>`;

        const pageItems = buildPageList(currentProductPage, totalPages);

        let html = `
            <button type="button" data-product-page="${currentProductPage - 1}" ${currentProductPage <= 1 ? 'disabled' : ''} aria-label="Previous page">
                <i class="bi bi-chevron-left"></i>
            </button>
        `;

        pageItems.forEach(item => {
            if (item === '...') {
                html += `<span>...</span>`;
            } else {
                html += `
                    <button type="button" data-product-page="${item}" class="${item === currentProductPage ? 'active' : ''}">
                        ${item}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" data-product-page="${currentProductPage + 1}" ${currentProductPage >= totalPages ? 'disabled' : ''} aria-label="Next page">
                <i class="bi bi-chevron-right"></i>
            </button>
        `;

        productPagination.innerHTML = html;
    }

    // Hiển thị danh sách sản phẩm
    function renderProducts() {
        const keyword = document
            .getElementById('productSearch')
            .value.trim()
            .toLowerCase();

        const categoryId = document.getElementById(
            'productCategoryFilter'
        ).value;

        const filtered = products.filter(product => {
            const name = String(product.name || '').toLowerCase();

            return name.includes(keyword) &&
                (!categoryId ||
                    String(product.category_id) === String(categoryId));
        });

        const countPill = document.getElementById('adminProductCountPill');
        if (countPill) {
            countPill.textContent = `${products.length} Products`;
        }

        if (!filtered.length) {
            productList.innerHTML = `
                <tr>
                    <td colspan="5" class="admin-empty">
                        No products found.
                    </td>
                </tr>
            `;
            renderProductPagination(1, 0, 0, 0);
            return;
        }

        const totalCount = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalCount / PRODUCTS_PER_PAGE));
        currentProductPage = Math.min(Math.max(1, currentProductPage), totalPages);

        const startIndex = (currentProductPage - 1) * PRODUCTS_PER_PAGE;
        const endIndex = Math.min(startIndex + PRODUCTS_PER_PAGE, totalCount);
        const pageItems = filtered.slice(startIndex, endIndex);

        productList.innerHTML = pageItems.map(product => {
            const stock = Number(product.stock || 0);
            const stockClass = stock <= 0
                ? 'admin-badge-stock-out'
                : (stock <= 10 ? 'admin-badge-stock-low' : 'admin-badge-stock-ok');
            const stockLabel = stock <= 0
                ? 'Out of stock'
                : `${stock} in stock`;

            return `
            <tr>
                <td>
                    <div class="admin-product-info">
                        <div class="admin-product-thumb">
                            <img
                                src="${escapeHTML(product.image)}"
                                onerror="this.src='https://placehold.co/60x60?text=Image'"
                                alt=""
                            >
                        </div>
                        <div class="admin-product-meta">
                            <strong>${escapeHTML(product.name)}</strong>
                            <small>ID #${escapeHTML(product.id)}</small>
                        </div>
                    </div>
                </td>

                <td>
                    <span class="admin-badge admin-badge-category">
                        ${escapeHTML(product.category || 'Uncategorized')}
                    </span>
                </td>

                <td><span class="admin-price-text">${(product.price)} VNĐ</span></td>

                <td>
                    <span class="admin-badge ${stockClass}">
                        ${stockLabel}
                    </span>
                </td>

                <td>
                    <div class="admin-actions">
                        <button
                            class="admin-edit-btn"
                            data-edit="${escapeHTML(product.id)}"
                            title="Edit"
                        >
                            <i class="bi bi-pencil"></i>
                        </button>

                        <button
                            class="admin-delete-btn"
                            data-delete="${escapeHTML(product.id)}"
                            title="Delete"
                        >
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
            `;
        }).join('');

        renderProductPagination(totalPages, totalCount, startIndex, endIndex);
    }

    // Dashboard
    function renderDashboard() {
        let orders = [];

        try {
            orders = JSON.parse(
                localStorage.getItem(ORDERS_KEY) || '[]'
            );
        } catch {
            orders = [];
        }

        document.getElementById('statProducts').textContent =
            products.length;

        document.getElementById('statOrders').textContent =
            orders.length;

        const customers = new Set(
            orders.map(order => order.customer?.email).filter(Boolean)
        );

        document.getElementById('statCustomers').textContent =
            users.filter(u => String(u.account_type) === 'customer').length;

        const revenue = orders
            .filter(order =>
                String(order.status).toLowerCase() === 'completed'
            )
            .reduce((sum, order) =>
                sum + Number(order.total || 0), 0
            );

        document.getElementById('statRevenue').textContent =
            formatPrice(revenue);

        const recentOrders = document.getElementById('recentOrders');

        if (!orders.length) {
            recentOrders.innerHTML = `
                <tr>
                    <td colspan="5" class="admin-empty">
                        No orders yet.
                    </td>
                </tr>
            `;
            return;
        }

        recentOrders.innerHTML = orders
            .slice()
            .reverse()
            .slice(0, 5)
            .map(order => `
                <tr>
                    <td>${escapeHTML(order.id)}</td>
                    <td>${escapeHTML(order.customer?.name || 'Customer')}</td>
                    <td>${escapeHTML(order.createdAt || '-')}</td>
                    <td>${formatPrice(order.total)}</td>
                    <td>
                        <span class="admin-status">
                            ${escapeHTML(order.status || 'Pending')}
                        </span>
                    </td>
                </tr>
            `).join('');
    }

    // Chuyển giữa Dashboard và Products
    function showSection(section) {
        document.querySelectorAll(
            '.admin-nav-link[data-section]'
        ).forEach(link => {
            link.classList.toggle(
                'active',
                link.dataset.section === section
            );
        });

        document.getElementById('adminDashboard').classList.toggle(
            'active',
            section === 'dashboard'
        );

        document.getElementById('adminProducts').classList.toggle(
            'active',
            section === 'products'
        );

        document.getElementById('adminUsers').classList.toggle(
            'active',
            section === 'users'
        );

        if (section === 'products') {
            renderProducts();
        }

        if (section === 'users') {
            renderUsers();
        }

        if (section === 'dashboard') {
            renderDashboard();
        }
    }

    document.querySelectorAll(
        '.admin-nav-link[data-section]'
    ).forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showSection(link.dataset.section);
        });
    });

    // Mở form thêm hoặc sửa
    function openModal(product = null) {
        form.reset();

        document.getElementById('editProductId').value =
            product?.id || '';

        document.getElementById('modalTitle').textContent =
            product ? 'Edit Product' : 'Add Product';

        if (product) {
            document.getElementById('productName').value =
                product.name || '';

            document.getElementById('productCategory').value =
                product.category || product.category_id || '';

            document.getElementById('productPrice').value =
                product.price || 0;

            document.getElementById('productStock').value =
                product.stock || 0;

            document.getElementById('productImage').value =
                product.image || '';
        }

        modal.classList.add('show');
    }

    function closeModal() {
        modal.classList.remove('show');
    }

    document.getElementById('addProductBtn').addEventListener(
        'click',
        () => openModal()
    );

    document.getElementById('closeProductModal').addEventListener(
        'click',
        closeModal
    );

    document.getElementById('cancelProduct').addEventListener(
        'click',
        closeModal
    );

    modal.addEventListener('click', event => {
        if (event.target === modal) {
            closeModal();
        }
    });

    // Thêm hoặc cập nhật sản phẩm trong SQL
    form.addEventListener('submit', async event => {
        event.preventDefault();

        const id = document.getElementById('editProductId').value;

        const productData = {
            name: document.getElementById('productName').value.trim(),
            category: document.getElementById('productCategory').value.trim(),
            price: Number(
                document.getElementById('productPrice').value
            ),
            stock: Number(
                document.getElementById('productStock').value
            ),
            image: document.getElementById('productImage').value.trim()
        };

        try {
            if (id) {
                productData.id = Number(id);

                await apiRequest('PUT', productData);

                alert('Product updated successfully!');
            } else {
                await apiRequest('POST', productData);
                currentProductPage = 1;

                alert('Product added successfully!');
            }

            closeModal();
            form.reset();

            await loadProducts();

        } catch (error) {
            console.error('Save product error:', error);
            alert(error.message);
        }
    });

    // Sửa và xóa sản phẩm
    productList.addEventListener('click', async event => {
        const editButton = event.target.closest('[data-edit]');
        const deleteButton = event.target.closest('[data-delete]');

        if (editButton) {
            const product = products.find(item =>
                String(item.id) === editButton.dataset.edit
            );

            if (product) {
                openModal(product);
            }
        }

        if (deleteButton) {
            const id = deleteButton.dataset.delete;

            if (!confirm('Are you sure you want to delete this product?')) {
                return;
            }

            try {
                await apiRequest('DELETE', {
                    id: Number(id)
                });

                alert('Product deleted successfully!');

                await loadProducts();

            } catch (error) {
                console.error('Delete product error:', error);
                alert(error.message);
            }
        }
    });

    // Chuyển trang sản phẩm
    productPagination.addEventListener('click', event => {
        const btn = event.target.closest('button[data-product-page]');
        if (!btn || btn.disabled) return;

        const nextPage = Number(btn.dataset.productPage);
        if (!Number.isFinite(nextPage) || nextPage === currentProductPage) return;

        currentProductPage = nextPage;
        renderProducts();
    });

    // Tìm kiếm và lọc
    document.getElementById('productSearch').addEventListener(
        'input',
        () => {
            currentProductPage = 1;
            renderProducts();
        }
    );

    document.getElementById('productCategoryFilter').addEventListener(
        'change',
        () => {
            currentProductPage = 1;
            renderProducts();
        }
    );

    // =============================
    // USER MANAGEMENT
    // =============================
    async function userApiRequest(method, data = null) {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data !== null) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(USERS_API_URL, options);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'User request failed.');
        }

        return result;
    }

    async function loadUsers() {
        try {
            const result = await userApiRequest('GET');
            users = result.users || [];
            renderUsers();
            renderDashboard();
        } catch (error) {
            console.error('Load users error:', error);
            alert(error.message);
        }
    }

    function renderUserPagination(totalPages, totalCount, startIndex, endIndex) {
        if (totalCount === 0) {
            userPageInfo.textContent = 'Showing 0 users';
            userPagination.innerHTML = '';
            return;
        }

        userPageInfo.innerHTML =
            `Displaying <strong>${startIndex + 1}–${endIndex}</strong> of <strong>${totalCount}</strong>`;

        const pageItems = buildPageList(currentUserPage, totalPages);

        let html = `
            <button type="button" data-user-page="${currentUserPage - 1}" ${currentUserPage <= 1 ? 'disabled' : ''} aria-label="Previous page">
                <i class="bi bi-chevron-left"></i>
            </button>
        `;

        pageItems.forEach(item => {
            if (item === '...') {
                html += `<span>...</span>`;
            } else {
                html += `
                    <button type="button" data-user-page="${item}" class="${item === currentUserPage ? 'active' : ''}">
                        ${item}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" data-user-page="${currentUserPage + 1}" ${currentUserPage >= totalPages ? 'disabled' : ''} aria-label="Next page">
                <i class="bi bi-chevron-right"></i>
            </button>
        `;

        userPagination.innerHTML = html;
    }

    function renderUsers() {
        const userCountPill = document.getElementById('adminUserCountPill');
        if (userCountPill) {
            userCountPill.textContent = `${users.length} Users`;
        }

        const keyword = document
            .getElementById('userSearch')
            .value.trim()
            .toLowerCase();

        const roleFilter = document.getElementById('userRoleFilter').value;

        const filtered = users.filter(u => {
            const haystack = [
                u.account,
                u.name,
                u.email,
                u.phone
            ].map(v => String(v || '').toLowerCase()).join(' ');

            return haystack.includes(keyword) &&
                (!roleFilter || String(u.account_type) === roleFilter);
        });

        if (!filtered.length) {
            userList.innerHTML = `
                <tr>
                    <td colspan="8" class="admin-empty">
                        No users found.
                    </td>
                </tr>
            `;
            renderUserPagination(1, 0, 0, 0);
            return;
        }

        const totalCount = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalCount / USERS_PER_PAGE));
        currentUserPage = Math.min(Math.max(1, currentUserPage), totalPages);

        const startIndex = (currentUserPage - 1) * USERS_PER_PAGE;
        const endIndex = Math.min(startIndex + USERS_PER_PAGE, totalCount);
        const pageItems = filtered.slice(startIndex, endIndex);

        userList.innerHTML = pageItems.map(u => {
            const isSelf = Number(u.user_id) === CURRENT_USER_ID;
            const roleClass = u.account_type === 'admin'
                ? 'admin-badge-admin'
                : 'admin-badge-customer';
            const initial = String(u.name || u.account || 'U').trim().charAt(0);

            return `
                <tr>
                    <td>#${Number(u.user_id)}</td>
                    <td>
                        <div class="admin-user-account">
                            <span class="admin-user-initial">${escapeHTML(initial)}</span>
                            <strong>${escapeHTML(u.account)}</strong>
                        </div>
                    </td>
                    <td>${escapeHTML(u.name || '-')}</td>
                    <td>${escapeHTML(u.email || '-')}</td>
                    <td>${escapeHTML(u.phone || '-')}</td>
                    <td>
                        <span class="admin-badge ${roleClass}">
                            ${escapeHTML(u.account_type)}
                        </span>
                    </td>
                    <td>${escapeHTML(u.created_at || '-')}</td>
                    <td>
                        <div class="admin-actions">
                            <button
                                class="admin-edit-btn"
                                data-edit-user="${Number(u.user_id)}"
                                title="Edit User"
                            >
                                <i class="bi bi-pencil"></i>
                            </button>
                            ${isSelf ? '' : `
                            <button
                                class="admin-delete-btn"
                                data-delete-user="${Number(u.user_id)}"
                                title="Delete User"
                            >
                                <i class="bi bi-trash"></i>
                            </button>
                            `}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        renderUserPagination(totalPages, totalCount, startIndex, endIndex);
    }

    function openUserModal(user = null) {
        userForm.reset();

        const passInput = document.getElementById('userPassword');
        const passLabel = document.getElementById('userPasswordLabel');

        document.getElementById('editUserId').value = user?.user_id || '';
        document.getElementById('userModalTitle').textContent =
            user ? 'Edit User' : 'Add User';

        if (user) {
            document.getElementById('userAccount').value = user.account || '';
            document.getElementById('userName').value = user.name || '';
            document.getElementById('userEmail').value = user.email || '';
            document.getElementById('userPhone').value = user.phone || '';
            document.getElementById('userRole').value = user.account_type || 'customer';

            passInput.required = false;
            passInput.placeholder = 'Leave blank to keep current password';
            passLabel.textContent = 'New Password (optional)';
        } else {
            document.getElementById('userRole').value = 'customer';
            passInput.required = true;
            passInput.placeholder = 'At least 6 characters';
            passLabel.textContent = 'Password *';
        }

        userModal.classList.add('show');
    }

    function closeUserModal() {
        userModal.classList.remove('show');
    }

    document.getElementById('addUserBtn').addEventListener('click', () => openUserModal());
    document.getElementById('closeUserModal').addEventListener('click', closeUserModal);
    document.getElementById('cancelUser').addEventListener('click', closeUserModal);

    userModal.addEventListener('click', event => {
        if (event.target === userModal) {
            closeUserModal();
        }
    });

    userForm.addEventListener('submit', async event => {
        event.preventDefault();

        const editId = document.getElementById('editUserId').value;
        const payload = {
            account: document.getElementById('userAccount').value.trim(),
            name: document.getElementById('userName').value.trim(),
            email: document.getElementById('userEmail').value.trim(),
            phone: document.getElementById('userPhone').value.trim(),
            account_type: document.getElementById('userRole').value,
            password: document.getElementById('userPassword').value
        };

        try {
            if (editId) {
                payload.user_id = Number(editId);
                await userApiRequest('PUT', payload);
                alert('User updated successfully!');
            } else {
                await userApiRequest('POST', payload);
                currentUserPage = 999999;
                alert('User added successfully!');
            }

            closeUserModal();
            userForm.reset();
            await loadUsers();
        } catch (error) {
            console.error('Save user error:', error);
            alert(error.message);
        }
    });

    userList.addEventListener('click', async event => {
        const editBtn = event.target.closest('[data-edit-user]');
        const deleteBtn = event.target.closest('[data-delete-user]');

        if (editBtn) {
            const targetUser = users.find(u =>
                String(u.user_id) === editBtn.dataset.editUser
            );
            if (targetUser) {
                openUserModal(targetUser);
            }
        }

        if (deleteBtn) {
            const targetId = Number(deleteBtn.dataset.deleteUser);
            if (!confirm('Are you sure you want to delete this user?')) {
                return;
            }

            try {
                await userApiRequest('DELETE', { user_id: targetId });
                alert('User deleted successfully!');
                await loadUsers();
            } catch (error) {
                console.error('Delete user error:', error);
                alert(error.message);
            }
        }
    });

    userPagination.addEventListener('click', event => {
        const btn = event.target.closest('button[data-user-page]');
        if (!btn || btn.disabled) return;

        const nextPage = Number(btn.dataset.userPage);
        if (!Number.isFinite(nextPage) || nextPage === currentUserPage) return;

        currentUserPage = nextPage;
        renderUsers();
    });

    document.getElementById('userSearch').addEventListener('input', () => {
        currentUserPage = 1;
        renderUsers();
    });
    document.getElementById('userRoleFilter').addEventListener('change', () => {
        currentUserPage = 1;
        renderUsers();
    });

    // Ngày hiện tại
    document.getElementById('adminDate').textContent =
        new Date().toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

    // Khởi chạy
    renderUsers();
    loadProducts();

})();
</script>
