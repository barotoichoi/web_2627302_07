
<?php
$currentPage = 'admin';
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
                        <option value="Writing">Writing</option>
                        <option value="Paper">Paper</option>
                        <option value="Art Supplies">Art Supplies</option>
                        <option value="Accessories">Accessories</option>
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
                <option value="Writing">Writing</option>
                <option value="Paper">Paper</option>
                <option value="Art Supplies">Art Supplies</option>
                <option value="Accessories">Accessories</option>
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
    const STORAGE_KEY = 'uniStationeryProducts';
    const CART_KEY = 'uniStationeryCart';
    const ORDERS_KEY = 'uniStationeryOrders';

    const sampleProducts = [
        {
            id: 'P001',
            name: 'Premium Gel Pen',
            category: 'Writing',
            price: 2.50,
            stock: 100,
            image: 'https://images.unsplash.com/photo-1583485088034-697b5bc54ccd?w=500'
        },
        {
            id: 'P002',
            name: 'Classic Notebook',
            category: 'Paper',
            price: 5.00,
            stock: 80,
            image: 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=500'
        },
        {
            id: 'P003',
            name: 'Watercolor Set',
            category: 'Art Supplies',
            price: 12.00,
            stock: 35,
            image: 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=500'
        },
        {
            id: 'P004',
            name: 'Desk Organizer',
            category: 'Accessories',
            price: 8.50,
            stock: 50,
            image: 'https://images.unsplash.com/photo-1499951360447-b19be8fe80f5?w=500'
        }
    ];

    function getProducts() {
        try {
            const stored = localStorage.getItem(STORAGE_KEY);
            return stored === null ? sampleProducts : JSON.parse(stored);
        } catch {
            return sampleProducts;
        }
    }

    let products = getProducts();

    function saveProducts() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(products));
    }

    function formatPrice(price) {
        return '$' + Number(price).toFixed(2);
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function renderProducts() {
        const keyword = document.getElementById('productSearch').value.toLowerCase();
        const category = document.getElementById('productCategoryFilter').value;

        const filtered = products.filter(product =>
            product.name.toLowerCase().includes(keyword) &&
            (!category || product.category === category)
        );

        const tbody = document.getElementById('adminProductList');

        if (!filtered.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="admin-empty">No products found.</td>
                </tr>`;
            return;
        }

        tbody.innerHTML = filtered.map(product => `
            <tr>
                <td>
                    <div class="admin-product-info">
                        <img src="${escapeHTML(product.image)}"
                             onerror="this.src='https://placehold.co/60x60?text=Image'"
                             alt="">
                        <strong>${escapeHTML(product.name)}</strong>
                    </div>
                </td>
                <td>${escapeHTML(product.category)}</td>
                <td>${formatPrice(product.price)}</td>
                <td>${Number(product.stock ?? 0)}</td>
                <td>
                    <div class="admin-actions">
                        <button class="admin-edit-btn"
                            data-edit="${escapeHTML(product.id)}"
                            title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="admin-delete-btn"
                            data-delete="${escapeHTML(product.id)}"
                            title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function renderDashboard() {
        const orders = JSON.parse(localStorage.getItem(ORDERS_KEY) || '[]');

        document.getElementById('statProducts').textContent = products.length;
        document.getElementById('statOrders').textContent = orders.length;

        const customers = new Set(
            orders.map(order => order.customer?.email).filter(Boolean)
        );

        document.getElementById('statCustomers').textContent = customers.size;

        const revenue = orders
            .filter(order => String(order.status).toLowerCase() === 'completed')
            .reduce((sum, order) => sum + Number(order.total || 0), 0);

        document.getElementById('statRevenue').textContent = formatPrice(revenue);

        const recentOrders = document.getElementById('recentOrders');

        if (!orders.length) {
            recentOrders.innerHTML = `
                <tr><td colspan="5" class="admin-empty">No orders yet.</td></tr>`;
            return;
        }

        recentOrders.innerHTML = orders.slice().reverse().slice(0, 5).map(order => `
            <tr>
                <td>${escapeHTML(order.id)}</td>
                <td>${escapeHTML(order.customer?.name || 'Customer')}</td>
                <td>${escapeHTML(order.createdAt || '-')}</td>
                <td>${formatPrice(order.total || 0)}</td>
                <td><span class="admin-status">${escapeHTML(order.status || 'Pending')}</span></td>
            </tr>
        `).join('');
    }

    function showSection(section) {
        document.querySelectorAll('.admin-nav-link[data-section]').forEach(link => {
            link.classList.toggle('active', link.dataset.section === section);
        });

        document.getElementById('adminDashboard').classList.toggle(
            'active', section === 'dashboard'
        );

        document.getElementById('adminProducts').classList.toggle(
            'active', section === 'products'
        );

        if (section === 'products') renderProducts();
        if (section === 'dashboard') renderDashboard();
    }

    document.querySelectorAll('.admin-nav-link[data-section]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showSection(link.dataset.section);
        });
    });

    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');

    function openModal(product = null) {
        form.reset();

        document.getElementById('editProductId').value = product?.id || '';
        document.getElementById('modalTitle').textContent =
            product ? 'Edit Product' : 'Add Product';

        if (product) {
            document.getElementById('productName').value = product.name;
            document.getElementById('productCategory').value = product.category;
            document.getElementById('productPrice').value = product.price;
            document.getElementById('productStock').value = product.stock ?? 0;
            document.getElementById('productImage').value = product.image || '';
        }

        modal.classList.add('show');
    }

    function closeModal() {
        modal.classList.remove('show');
    }

    document.getElementById('addProductBtn').addEventListener('click', () => openModal());

    document.getElementById('closeProductModal').addEventListener('click', closeModal);
    document.getElementById('cancelProduct').addEventListener('click', closeModal);

    modal.addEventListener('click', event => {
        if (event.target === modal) closeModal();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();

        const id = document.getElementById('editProductId').value;

        const productData = {
            id: id || 'P' + Date.now(),
            name: document.getElementById('productName').value.trim(),
            category: document.getElementById('productCategory').value,
            price: Number(document.getElementById('productPrice').value),
            stock: Number(document.getElementById('productStock').value),
            image: document.getElementById('productImage').value.trim()
        };

        if (id) {
            products = products.map(product =>
                String(product.id) === String(id) ? productData : product
            );
        } else {
            products.push(productData);
        }

        saveProducts();
        renderProducts();
        renderDashboard();
        closeModal();
    });

    document.getElementById('adminProductList').addEventListener('click', event => {
        const editButton = event.target.closest('[data-edit]');
        const deleteButton = event.target.closest('[data-delete]');

        if (editButton) {
            const product = products.find(
                item => String(item.id) === editButton.dataset.edit
            );
            if (product) openModal(product);
        }

        if (deleteButton) {
            const id = deleteButton.dataset.delete;

            if (confirm('Are you sure you want to delete this product?')) {
                products = products.filter(
                    product => String(product.id) !== id
                );

                saveProducts();
                renderProducts();
                renderDashboard();
            }
        }
    });

    document.getElementById('productSearch').addEventListener('input', renderProducts);
    document.getElementById('productCategoryFilter').addEventListener('change', renderProducts);

    document.getElementById('adminDate').textContent =
        new Date().toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

    window.addEventListener('storage', event => {
        if (event.key === STORAGE_KEY) {
            products = getProducts();
            renderProducts();
            renderDashboard();
        }
    });

    // Đồng bộ dữ liệu với Products Page
    // Products Page cần đọc cùng key: uniStationeryProducts
    saveProducts();
    renderDashboard();
    renderProducts();
})();
</script>
