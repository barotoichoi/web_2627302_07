
<?php
$currentPage = 'admin';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$users = $conn->query("
    SELECT u.user_id, u.account, u.role, u.created_at,
           COALESCE(c.full_name, a.full_name) AS full_name
    FROM users u
    LEFT JOIN customer c ON c.user_id = u.user_id
    LEFT JOIN admin a ON a.user_id = u.user_id
    ORDER BY u.user_id
")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../config/database.php';

$stmt = $conn->query("
    SELECT id, name
    FROM categories
    WHERE status = 1
    ORDER BY name
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<div class="admin-page">
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <i class="bi bi-pencil-square"></i>
            <span>UniStationery</span>
        </div>

        <div class="admin-menu">
            <p class="admin-menu-title">MAIN MENU</p>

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

            <a href="index.php?page=home" class="admin-nav-link">
                <i class="bi bi-house"></i>
                Back to Website
            </a>
        </div>

        <div class="admin-sidebar-bottom">
            <i class="bi bi-person-circle"></i>
            <div>
                <strong>Administrator</strong>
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
                    <h2 id="statRevenue">$0.00</h2>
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
                    <h1>Product Management</h1>
                    <p>Manage your store products.</p>
                </div>

                <button class="admin-primary-btn" id="addProductBtn">
                    <i class="bi bi-plus-lg"></i>
                    Add Product
                </button>
            </header>

            <div class="admin-content-card">
                <div class="admin-product-toolbar">
                    <input
                        type="text"
                        id="productSearch"
                        placeholder="Search products..."
                    >

                    <select id="productCategoryFilter">
                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>">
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
            </div>
        </section>

        <section id="adminUsers" class="admin-section">
            <header class="admin-header"><div><h1>User Management</h1></div></header>
            <div class="admin-content-card">
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>Account</th><th>Name</th><th>Role</th><th>Created</th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= (int)$u['user_id'] ?></td>
                                <td><?= htmlspecialchars($u['account']) ?></td>
                                <td><?= htmlspecialchars($u['full_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($u['role']) ?></td>
                                <td><?= htmlspecialchars($u['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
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
                    <option value="<?= (int)$category['id'] ?>">
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Price ($)</label>
            <input type="number" id="productPrice" min="0" step="0.01" required>

            <label>Stock</label>
            <input type="number" id="productStock" min="0" step="1" required>

            <label>Image URL</label>
            <input type="url" id="productImage" placeholder="https://example.com/image.jpg">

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

    const ORDERS_KEY = 'uniStationeryOrders';
    const API_URL = 'api/products.php';

    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');
    const productList = document.getElementById('adminProductList');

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

        if (!filtered.length) {
            productList.innerHTML = `
                <tr>
                    <td colspan="5" class="admin-empty">
                        No products found.
                    </td>
                </tr>
            `;
            return;
        }

        productList.innerHTML = filtered.map(product => `
            <tr>
                <td>
                    <div class="admin-product-info">
                        <img
                            src="${escapeHTML(product.image)}"
                            onerror="this.src='https://placehold.co/60x60?text=Image'"
                            alt=""
                        >
                        <strong>${escapeHTML(product.name)}</strong>
                    </div>
                </td>

                <td>${escapeHTML(product.category || 'Uncategorized')}</td>

                <td>${formatPrice(product.price)}</td>

                <td>${Number(product.stock || 0)}</td>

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
        `).join('');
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
            <?= count(array_filter($users, fn($u) => $u['role'] === 'customer')) ?>;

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
                product.category_id || '';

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
            category_id: Number(
                document.getElementById('productCategory').value
            ),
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

    // Tìm kiếm và lọc
    document.getElementById('productSearch').addEventListener(
        'input',
        renderProducts
    );

    document.getElementById('productCategoryFilter').addEventListener(
        'change',
        renderProducts
    );

    // Ngày hiện tại
    document.getElementById('adminDate').textContent =
        new Date().toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

    // Khởi chạy
    loadProducts();

})();
</script>
