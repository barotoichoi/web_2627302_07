(function () {
    const adminPageEl = document.getElementById('adminPage');
    if (!adminPageEl) return;

    let products = [];
    let users = [];
    let orders = [];
    let promotions = [];
    try {
        users = JSON.parse(adminPageEl.dataset.users || '[]') || [];
    } catch {
        users = [];
    }

    const API_URL = 'api/products.php';
    const USERS_API_URL = 'api/users.php';
    const ORDERS_API_URL = 'api/orders.php?scope=admin';
    const PROMOTIONS_API_URL = 'api/promotions.php';
    const CURRENT_USER_ID = Number(adminPageEl.dataset.currentUserId || 0);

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

    const orderModal = document.getElementById('orderModal');
    const orderForm = document.getElementById('orderForm');
    const orderList = document.getElementById('adminOrderList');
    const orderPageInfo = document.getElementById('adminOrderPageInfo');
    const orderPagination = document.getElementById('adminOrderPagination');

    const ORDERS_PER_PAGE = 8;
    let currentOrderPage = 1;

    const promotionModal = document.getElementById('promotionModal');
    const promotionForm = document.getElementById('promotionForm');
    const promotionList = document.getElementById('adminPromotionList');
    const promotionPageInfo = document.getElementById('adminPromotionPageInfo');
    const promotionPagination = document.getElementById('adminPromotionPagination');

    const PROMOTIONS_PER_PAGE = 8;
    let currentPromotionPage = 1;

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
        return Number(price || 0).toLocaleString('en-US') + ' VNĐ';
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

    // Dashboard (kết nối trực tiếp dữ liệu đơn hàng thực tế từ SQL)
    function renderDashboard() {
        document.getElementById('statProducts').textContent =
            products.length;

        document.getElementById('statOrders').textContent =
            orders.length;

        document.getElementById('statCustomers').textContent =
            users.filter(u => String(u.account_type) === 'customer').length;

        const revenue = orders
            .filter(order => {
                const st = String(order.order_status || '').toLowerCase();
                const pay = String(order.payment_status || '').toLowerCase();
                return st !== 'cancelled' && (st === 'delivered' || pay === 'paid');
            })
            .reduce((sum, order) =>
                sum + Number(order.total_amount || 0), 0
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
            .slice(0, 5)
            .map(order => {
                const status = String(order.order_status || 'pending').toLowerCase();
                const customerName = order.customer_name || order.customer_account || (order.customer_id ? 'Customer' : 'Guest');
                return `
                    <tr>
                        <td><strong>#${escapeHTML(order.order_number || order.order_id)}</strong></td>
                        <td>${escapeHTML(customerName)}</td>
                        <td>${escapeHTML(order.created_at || '-')}</td>
                        <td><span class="admin-price-text">${formatPrice(order.total_amount)}</span></td>
                        <td>
                            <span class="admin-status-badge admin-status-${escapeHTML(status)}">
                                ${escapeHTML(status)}
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');
    }

    // Chuyển giữa các mục quản trị trên Sidebar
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

        document.getElementById('adminOrders').classList.toggle(
            'active',
            section === 'orders'
        );

        document.getElementById('adminPromotions').classList.toggle(
            'active',
            section === 'promotions'
        );

        document.getElementById('adminUsers').classList.toggle(
            'active',
            section === 'users'
        );

        if (section === 'products') {
            renderProducts();
        }

        if (section === 'orders') {
            renderOrders();
        }

        if (section === 'promotions') {
            renderPromotions();
        }

        if (section === 'users') {
            renderUsers();
        }

        if (section === 'dashboard') {
            renderDashboard();
        }
    }

    const viewAllOrdersBtn = document.getElementById('viewAllOrdersBtn');
    if (viewAllOrdersBtn) {
        viewAllOrdersBtn.addEventListener('click', () => showSection('orders'));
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

    // =============================
    // ORDER MANAGEMENT
    // =============================
    async function orderApiRequest(method, data = null) {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data !== null) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(ORDERS_API_URL, options);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Order request failed.');
        }

        return result;
    }

    async function loadOrders() {
        try {
            const result = await orderApiRequest('GET');
            orders = result.orders || [];
            renderOrders();
            renderDashboard();
        } catch (error) {
            console.error('Load orders error:', error);
            if (orderList) {
                orderList.innerHTML = `
                    <tr>
                        <td colspan="8" class="admin-empty">
                            Cannot load orders from database.
                        </td>
                    </tr>
                `;
            }
        }
    }

    function formatPaymentMethod(method) {
        const map = {
            cod: 'COD (Cash)',
            bank_transfer: 'Bank Transfer',
            e_wallet: 'E-Wallet'
        };
        return map[String(method || '').toLowerCase()] || method || 'COD';
    }

    function formatDeliveryMethod(method) {
        return String(method || '').toLowerCase() === 'express'
            ? 'Express Delivery'
            : 'Standard Delivery';
    }

    function renderOrderPagination(totalPages, totalCount, startIndex, endIndex) {
        if (!orderPageInfo || !orderPagination) return;

        if (totalCount === 0) {
            orderPageInfo.textContent = 'Showing 0 orders';
            orderPagination.innerHTML = '';
            return;
        }

        orderPageInfo.innerHTML =
            `Displaying <strong>${startIndex + 1}–${endIndex}</strong> of <strong>${totalCount}</strong>`;

        const pageItems = buildPageList(currentOrderPage, totalPages);

        let html = `
            <button type="button" data-order-page="${currentOrderPage - 1}" ${currentOrderPage <= 1 ? 'disabled' : ''} aria-label="Previous page">
                <i class="bi bi-chevron-left"></i>
            </button>
        `;

        pageItems.forEach(item => {
            if (item === '...') {
                html += `<span>...</span>`;
            } else {
                html += `
                    <button type="button" data-order-page="${item}" class="${item === currentOrderPage ? 'active' : ''}">
                        ${item}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" data-order-page="${currentOrderPage + 1}" ${currentOrderPage >= totalPages ? 'disabled' : ''} aria-label="Next page">
                <i class="bi bi-chevron-right"></i>
            </button>
        `;

        orderPagination.innerHTML = html;
    }

    function renderOrders() {
        if (!orderList) return;

        const countPill = document.getElementById('adminOrderCountPill');
        if (countPill) {
            countPill.textContent = `${orders.length} Orders`;
        }

        const keyword = (document.getElementById('orderSearch')?.value || '')
            .trim()
            .toLowerCase();
        const statusFilter = document.getElementById('orderStatusFilter')?.value || '';
        const paymentFilter = document.getElementById('orderPaymentFilter')?.value || '';

        const filtered = orders.filter(o => {
            const haystack = [
                o.order_number,
                o.customer_name,
                o.customer_account,
                o.customer_email,
                o.customer_id ? '' : 'guest',
                o.shipping_phone,
                o.shipping_address,
                o.shipping_district,
                o.shipping_city
            ].map(v => String(v || '').toLowerCase()).join(' ');

            const matchKeyword = haystack.includes(keyword);
            const matchStatus = !statusFilter || String(o.order_status) === statusFilter;
            const matchPay = !paymentFilter || String(o.payment_status) === paymentFilter;

            return matchKeyword && matchStatus && matchPay;
        });

        if (!filtered.length) {
            orderList.innerHTML = `
                <tr>
                    <td colspan="8" class="admin-empty">
                        No orders found.
                    </td>
                </tr>
            `;
            renderOrderPagination(1, 0, 0, 0);
            return;
        }

        const totalCount = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalCount / ORDERS_PER_PAGE));
        currentOrderPage = Math.min(Math.max(1, currentOrderPage), totalPages);

        const startIndex = (currentOrderPage - 1) * ORDERS_PER_PAGE;
        const endIndex = Math.min(startIndex + ORDERS_PER_PAGE, totalCount);
        const pageItems = filtered.slice(startIndex, endIndex);

        orderList.innerHTML = pageItems.map(o => {
            const orderStatus = String(o.order_status || 'pending').toLowerCase();
            const paymentStatus = String(o.payment_status || 'unpaid').toLowerCase();
            const customerDisplay = o.customer_name || o.customer_account || (o.customer_id ? 'Customer' : 'Guest');
            const itemCount = Number(o.item_count || (o.items ? o.items.length : 0));

            return `
                <tr>
                    <td>
                        <div class="admin-cell-stack">
                            <strong>#${escapeHTML(o.order_number)}</strong>
                            <small>${itemCount} ${itemCount === 1 ? 'item' : 'items'}</small>
                        </div>
                    </td>
                    <td>
                        <div class="admin-cell-stack">
                            <strong>${escapeHTML(customerDisplay)}</strong>
                            <small>${escapeHTML(o.shipping_phone || o.customer_phone || '-')}</small>
                        </div>
                    </td>
                    <td>${escapeHTML(o.created_at || '-')}</td>
                    <td>
                        <div class="admin-cell-stack">
                            <strong>${escapeHTML(formatDeliveryMethod(o.delivery_method))}</strong>
                            <small>${escapeHTML(formatPaymentMethod(o.payment_method))}</small>
                        </div>
                    </td>
                    <td><span class="admin-price-text">${formatPrice(o.total_amount)}</span></td>
                    <td>
                        <span class="admin-status-badge admin-status-${escapeHTML(orderStatus)}">
                            ${escapeHTML(orderStatus)}
                        </span>
                    </td>
                    <td>
                        <span class="admin-status-badge admin-status-${escapeHTML(paymentStatus)}">
                            ${escapeHTML(paymentStatus)}
                        </span>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <button
                                class="admin-view-btn"
                                data-edit-order="${Number(o.order_id)}"
                                title="View & Update Order"
                            >
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <button
                                class="admin-delete-btn"
                                data-delete-order="${Number(o.order_id)}"
                                title="Delete Order"
                            >
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        renderOrderPagination(totalPages, totalCount, startIndex, endIndex);
    }

    function openOrderModal(order) {
        if (!orderModal || !order) return;

        document.getElementById('orderModalTitle').textContent =
            `Order #${order.order_number}`;

        const customerInfo = order.customer_id
            ? [order.customer_name, order.customer_account ? `(@${order.customer_account})` : ''].filter(Boolean).join(' ')
            : 'Guest (Khách vãng lai)';

        document.getElementById('orderModalMeta').innerHTML = `
            <div>
                <span>Customer</span>
                <strong>${escapeHTML(customerInfo || 'Customer')}</strong>
            </div>
            <div>
                <span>Order Date</span>
                <strong>${escapeHTML(order.created_at || '-')}</strong>
            </div>
            <div>
                <span>Delivery Method</span>
                <strong>${escapeHTML(formatDeliveryMethod(order.delivery_method))}</strong>
            </div>
            <div>
                <span>Payment Method</span>
                <strong>${escapeHTML(formatPaymentMethod(order.payment_method))}${order.promotion_code ? ` • Promo: ${escapeHTML(order.promotion_code)}` : ''}</strong>
            </div>
        `;

        const items = Array.isArray(order.items) ? order.items : [];
        const itemsContainer = document.getElementById('orderModalItems');
        if (!items.length) {
            itemsContainer.innerHTML = `<p class="text-muted mb-0" style="font-size:12.5px;">No item records found for this order.</p>`;
        } else {
            itemsContainer.innerHTML = items.map(it => {
                const lineTotal = Number(it.unit_price || 0) * Number(it.quantity || 1);
                const imgSrc = it.image_url ? escapeHTML(it.image_url) : 'https://placehold.co/60x60?text=Item';
                return `
                    <div class="admin-order-item-row">
                        <div class="admin-order-item-left">
                            <img src="${imgSrc}" onerror="this.src='https://placehold.co/60x60?text=Item'" alt="">
                            <div>
                                <strong>${escapeHTML(it.product_name)}</strong>
                                <small>${formatPrice(it.unit_price)} &times; ${Number(it.quantity)}</small>
                            </div>
                        </div>
                        <strong>${formatPrice(lineTotal)}</strong>
                    </div>
                `;
            }).join('');
        }

        const discountRowHtml = Number(order.discount_amount || 0) > 0
            ? `<div class="admin-order-totals-row"><span>Discount</span><span>-${formatPrice(order.discount_amount)}</span></div>`
            : '';

        document.getElementById('orderModalTotals').innerHTML = `
            <div class="admin-order-totals-row">
                <span>Subtotal</span>
                <span>${formatPrice(order.subtotal)}</span>
            </div>
            <div class="admin-order-totals-row">
                <span>Shipping Fee</span>
                <span>${formatPrice(order.shipping_fee)}</span>
            </div>
            ${discountRowHtml}
            <div class="admin-order-totals-row total">
                <span>Total Amount</span>
                <span>${formatPrice(order.total_amount)}</span>
            </div>
        `;

        document.getElementById('editOrderId').value = order.order_id;
        document.getElementById('editOrderStatus').value = order.order_status || 'pending';
        document.getElementById('editPaymentStatus').value = order.payment_status || 'unpaid';
        document.getElementById('editOrderPhone').value = order.shipping_phone || '';
        document.getElementById('editOrderAddress').value = order.shipping_address || '';
        document.getElementById('editOrderWard').value = order.shipping_ward || '';
        document.getElementById('editOrderDistrict').value = order.shipping_district || '';
        document.getElementById('editOrderCity').value = order.shipping_city || '';
        document.getElementById('editOrderNote').value = order.order_note || '';

        orderModal.classList.add('show');
    }

    function closeOrderModal() {
        if (orderModal) {
            orderModal.classList.remove('show');
        }
    }

    document.getElementById('closeOrderModal')?.addEventListener('click', closeOrderModal);
    document.getElementById('cancelOrderModal')?.addEventListener('click', closeOrderModal);

    orderModal?.addEventListener('click', event => {
        if (event.target === orderModal) {
            closeOrderModal();
        }
    });

    orderForm?.addEventListener('submit', async event => {
        event.preventDefault();

        const payload = {
            order_id: Number(document.getElementById('editOrderId').value),
            order_status: document.getElementById('editOrderStatus').value,
            payment_status: document.getElementById('editPaymentStatus').value,
            shipping_phone: document.getElementById('editOrderPhone').value.trim(),
            shipping_address: document.getElementById('editOrderAddress').value.trim(),
            shipping_ward: document.getElementById('editOrderWard').value.trim(),
            shipping_district: document.getElementById('editOrderDistrict').value.trim(),
            shipping_city: document.getElementById('editOrderCity').value.trim(),
            order_note: document.getElementById('editOrderNote').value.trim()
        };

        try {
            await orderApiRequest('PUT', payload);
            alert('Order updated successfully!');
            closeOrderModal();
            await loadOrders();
        } catch (error) {
            console.error('Update order error:', error);
            alert(error.message);
        }
    });

    orderList?.addEventListener('click', async event => {
        const editBtn = event.target.closest('[data-edit-order]');
        const deleteBtn = event.target.closest('[data-delete-order]');

        if (editBtn) {
            const targetOrder = orders.find(o =>
                String(o.order_id) === editBtn.dataset.editOrder
            );
            if (targetOrder) {
                openOrderModal(targetOrder);
            }
        }

        if (deleteBtn) {
            const targetId = Number(deleteBtn.dataset.deleteOrder);
            if (!confirm('Are you sure you want to delete this order?')) {
                return;
            }

            try {
                await orderApiRequest('DELETE', { order_id: targetId });
                alert('Order deleted successfully!');
                await loadOrders();
            } catch (error) {
                console.error('Delete order error:', error);
                alert(error.message);
            }
        }
    });

    orderPagination?.addEventListener('click', event => {
        const btn = event.target.closest('button[data-order-page]');
        if (!btn || btn.disabled) return;

        const nextPage = Number(btn.dataset.orderPage);
        if (!Number.isFinite(nextPage) || nextPage === currentOrderPage) return;

        currentOrderPage = nextPage;
        renderOrders();
    });

    document.getElementById('orderSearch')?.addEventListener('input', () => {
        currentOrderPage = 1;
        renderOrders();
    });
    document.getElementById('orderStatusFilter')?.addEventListener('change', () => {
        currentOrderPage = 1;
        renderOrders();
    });
    document.getElementById('orderPaymentFilter')?.addEventListener('change', () => {
        currentOrderPage = 1;
        renderOrders();
    });

    // =============================
    // PROMOTION MANAGEMENT
    // =============================
    async function promotionApiRequest(method, data = null) {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json'
            }
        };

        if (data !== null) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(PROMOTIONS_API_URL, options);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Promotion request failed.');
        }

        return result;
    }

    async function loadPromotions() {
        try {
            const result = await promotionApiRequest('GET');
            promotions = result.promotions || [];
            renderPromotions();
        } catch (error) {
            console.error('Load promotions error:', error);
            if (promotionList) {
                promotionList.innerHTML = `
                    <tr>
                        <td colspan="7" class="admin-empty">
                            Cannot load promotions from database.
                        </td>
                    </tr>
                `;
            }
        }
    }

    function getTodayIsoDate() {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function getPromotionState(promo) {
        const today = getTodayIsoDate();
        if (!Number(promo.status)) {
            return { key: 'inactive', label: 'Inactive' };
        }
        if (promo.end_date && today > String(promo.end_date)) {
            return { key: 'expired', label: 'Expired' };
        }
        if (promo.usage_limit !== null && promo.usage_limit !== '' && Number(promo.used_count) >= Number(promo.usage_limit)) {
            return { key: 'expired', label: 'Limit Reached' };
        }
        if (promo.start_date && today < String(promo.start_date)) {
            return { key: 'scheduled', label: 'Scheduled' };
        }
        return { key: 'active', label: 'Active' };
    }

    function renderPromotionPagination(totalPages, totalCount, startIndex, endIndex) {
        if (!promotionPageInfo || !promotionPagination) return;

        if (totalCount === 0) {
            promotionPageInfo.textContent = 'Showing 0 promotions';
            promotionPagination.innerHTML = '';
            return;
        }

        promotionPageInfo.innerHTML =
            `Displaying <strong>${startIndex + 1}–${endIndex}</strong> of <strong>${totalCount}</strong>`;

        const pageItems = buildPageList(currentPromotionPage, totalPages);

        let html = `
            <button type="button" data-promotion-page="${currentPromotionPage - 1}" ${currentPromotionPage <= 1 ? 'disabled' : ''} aria-label="Previous page">
                <i class="bi bi-chevron-left"></i>
            </button>
        `;

        pageItems.forEach(item => {
            if (item === '...') {
                html += `<span>...</span>`;
            } else {
                html += `
                    <button type="button" data-promotion-page="${item}" class="${item === currentPromotionPage ? 'active' : ''}">
                        ${item}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" data-promotion-page="${currentPromotionPage + 1}" ${currentPromotionPage >= totalPages ? 'disabled' : ''} aria-label="Next page">
                <i class="bi bi-chevron-right"></i>
            </button>
        `;

        promotionPagination.innerHTML = html;
    }

    function renderPromotions() {
        if (!promotionList) return;

        const countPill = document.getElementById('adminPromotionCountPill');
        if (countPill) {
            countPill.textContent = `${promotions.length} Promotions`;
        }

        const keyword = (document.getElementById('promotionSearch')?.value || '')
            .trim()
            .toLowerCase();
        const typeFilter = document.getElementById('promotionTypeFilter')?.value || '';
        const statusFilter = document.getElementById('promotionStatusFilter')?.value || '';

        const filtered = promotions.filter(p => {
            const haystack = [
                p.promotion_code,
                p.promotion_name,
                p.description
            ].map(v => String(v || '').toLowerCase()).join(' ');

            const state = getPromotionState(p);

            const matchKeyword = haystack.includes(keyword);
            const matchType = !typeFilter || String(p.discount_type) === typeFilter;
            const matchStatus = !statusFilter || state.key === statusFilter;

            return matchKeyword && matchType && matchStatus;
        });

        if (!filtered.length) {
            promotionList.innerHTML = `
                <tr>
                    <td colspan="7" class="admin-empty">
                        No promotions found.
                    </td>
                </tr>
            `;
            renderPromotionPagination(1, 0, 0, 0);
            return;
        }

        const totalCount = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalCount / PROMOTIONS_PER_PAGE));
        currentPromotionPage = Math.min(Math.max(1, currentPromotionPage), totalPages);

        const startIndex = (currentPromotionPage - 1) * PROMOTIONS_PER_PAGE;
        const endIndex = Math.min(startIndex + PROMOTIONS_PER_PAGE, totalCount);
        const pageItems = filtered.slice(startIndex, endIndex);

        promotionList.innerHTML = pageItems.map(p => {
            const state = getPromotionState(p);
            const isPercent = String(p.discount_type) === 'percent';
            const discountMain = isPercent
                ? `${Number(p.discount_value)}%`
                : formatPrice(p.discount_value);
            const discountSub = isPercent
                ? (p.max_discount !== null && p.max_discount !== ''
                    ? `Max: ${formatPrice(p.max_discount)}`
                    : 'No max cap')
                : 'Fixed discount';
            const usageText = `${Number(p.used_count || 0)} / ${p.usage_limit !== null && p.usage_limit !== '' ? Number(p.usage_limit) : '∞'}`;
            const isEnabled = Number(p.status) === 1;

            return `
                <tr>
                    <td>
                        <div class="admin-cell-stack">
                            <div>
                                <span class="admin-promo-code">
                                    <i class="bi bi-tag-fill"></i>
                                    ${escapeHTML(p.promotion_code)}
                                </span>
                            </div>
                            <strong>${escapeHTML(p.promotion_name)}</strong>
                            ${p.description ? `<small title="${escapeHTML(p.description)}">${escapeHTML(p.description)}</small>` : ''}
                        </div>
                    </td>
                    <td>
                        <div class="admin-cell-stack">
                            <strong class="admin-price-text">${escapeHTML(discountMain)}</strong>
                            <small>${escapeHTML(discountSub)}</small>
                        </div>
                    </td>
                    <td>${formatPrice(p.min_order_amount)}</td>
                    <td><strong>${escapeHTML(usageText)}</strong></td>
                    <td>
                        <div class="admin-cell-stack">
                            <span>${escapeHTML(p.start_date)}</span>
                            <small>to ${escapeHTML(p.end_date)}</small>
                        </div>
                    </td>
                    <td>
                        <span class="admin-status-badge admin-status-${escapeHTML(state.key)}">
                            ${escapeHTML(state.label)}
                        </span>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <button
                                class="admin-toggle-btn"
                                data-toggle-promo="${Number(p.promotion_id)}"
                                title="${isEnabled ? 'Disable Promotion' : 'Enable Promotion'}"
                            >
                                <i class="bi ${isEnabled ? 'bi-toggle-on' : 'bi-toggle-off'}"></i>
                            </button>
                            <button
                                class="admin-edit-btn"
                                data-edit-promo="${Number(p.promotion_id)}"
                                title="Edit Promotion"
                            >
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button
                                class="admin-delete-btn"
                                data-delete-promo="${Number(p.promotion_id)}"
                                title="Delete Promotion"
                            >
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        renderPromotionPagination(totalPages, totalCount, startIndex, endIndex);
    }

    function updatePromotionTypeFields() {
        const typeEl = document.getElementById('promotionDiscountType');
        const labelEl = document.getElementById('promotionDiscountValueLabel');
        const maxInput = document.getElementById('promotionMaxDiscount');
        if (!typeEl || !labelEl || !maxInput) return;

        if (typeEl.value === 'fixed') {
            labelEl.textContent = 'Discount Amount (VNĐ) *';
            maxInput.value = '';
            maxInput.disabled = true;
            maxInput.placeholder = 'Not applicable for fixed';
        } else {
            labelEl.textContent = 'Discount Value (%) *';
            maxInput.disabled = false;
            maxInput.placeholder = 'Optional cap for %';
        }
    }

    document.getElementById('promotionDiscountType')?.addEventListener('change', updatePromotionTypeFields);

    function openPromotionModal(promo = null) {
        if (!promotionModal || !promotionForm) return;
        promotionForm.reset();

        document.getElementById('editPromotionId').value = promo?.promotion_id || '';
        document.getElementById('promotionModalTitle').textContent =
            promo ? 'Edit Promotion' : 'Add Promotion';

        if (promo) {
            document.getElementById('promotionCode').value = promo.promotion_code || '';
            document.getElementById('promotionStatus').value = Number(promo.status) ? '1' : '0';
            document.getElementById('promotionName').value = promo.promotion_name || '';
            document.getElementById('promotionDescription').value = promo.description || '';
            document.getElementById('promotionDiscountType').value = promo.discount_type || 'percent';
            document.getElementById('promotionDiscountValue').value = promo.discount_value ?? '';
            document.getElementById('promotionMaxDiscount').value =
                promo.max_discount !== null && promo.max_discount !== undefined ? promo.max_discount : '';
            document.getElementById('promotionMinOrder').value = promo.min_order_amount ?? 0;
            document.getElementById('promotionUsageLimit').value =
                promo.usage_limit !== null && promo.usage_limit !== undefined ? promo.usage_limit : '';
            document.getElementById('promotionStartDate').value = promo.start_date || getTodayIsoDate();
            document.getElementById('promotionEndDate').value = promo.end_date || getTodayIsoDate();
        } else {
            const today = getTodayIsoDate();
            const nextYear = `${Number(today.slice(0, 4)) + 1}${today.slice(4)}`;
            document.getElementById('promotionStatus').value = '1';
            document.getElementById('promotionDiscountType').value = 'percent';
            document.getElementById('promotionMinOrder').value = '0';
            document.getElementById('promotionStartDate').value = today;
            document.getElementById('promotionEndDate').value = nextYear;
        }

        updatePromotionTypeFields();
        promotionModal.classList.add('show');
    }

    function closePromotionModal() {
        if (promotionModal) {
            promotionModal.classList.remove('show');
        }
    }

    document.getElementById('addPromotionBtn')?.addEventListener('click', () => openPromotionModal());
    document.getElementById('closePromotionModal')?.addEventListener('click', closePromotionModal);
    document.getElementById('cancelPromotion')?.addEventListener('click', closePromotionModal);

    promotionModal?.addEventListener('click', event => {
        if (event.target === promotionModal) {
            closePromotionModal();
        }
    });

    promotionForm?.addEventListener('submit', async event => {
        event.preventDefault();

        const editId = document.getElementById('editPromotionId').value;
        const maxVal = document.getElementById('promotionMaxDiscount').value.trim();
        const limitVal = document.getElementById('promotionUsageLimit').value.trim();

        const payload = {
            promotion_code: document.getElementById('promotionCode').value.trim().toUpperCase(),
            promotion_name: document.getElementById('promotionName').value.trim(),
            description: document.getElementById('promotionDescription').value.trim(),
            discount_type: document.getElementById('promotionDiscountType').value,
            discount_value: Number(document.getElementById('promotionDiscountValue').value),
            max_discount: maxVal !== '' ? Number(maxVal) : null,
            min_order_amount: Number(document.getElementById('promotionMinOrder').value || 0),
            usage_limit: limitVal !== '' ? Number(limitVal) : null,
            start_date: document.getElementById('promotionStartDate').value,
            end_date: document.getElementById('promotionEndDate').value,
            status: Number(document.getElementById('promotionStatus').value)
        };

        try {
            if (editId) {
                payload.promotion_id = Number(editId);
                await promotionApiRequest('PUT', payload);
                alert('Promotion updated successfully!');
            } else {
                await promotionApiRequest('POST', payload);
                currentPromotionPage = 999999;
                alert('Promotion added successfully!');
            }

            closePromotionModal();
            promotionForm.reset();
            await loadPromotions();
        } catch (error) {
            console.error('Save promotion error:', error);
            alert(error.message);
        }
    });

    promotionList?.addEventListener('click', async event => {
        const toggleBtn = event.target.closest('[data-toggle-promo]');
        const editBtn = event.target.closest('[data-edit-promo]');
        const deleteBtn = event.target.closest('[data-delete-promo]');

        if (toggleBtn) {
            const targetPromo = promotions.find(p =>
                String(p.promotion_id) === toggleBtn.dataset.togglePromo
            );
            if (targetPromo) {
                try {
                    await promotionApiRequest('PUT', {
                        promotion_id: Number(targetPromo.promotion_id),
                        toggle_status_only: true,
                        status: Number(targetPromo.status) === 1 ? 0 : 1
                    });
                    await loadPromotions();
                } catch (error) {
                    console.error('Toggle promotion error:', error);
                    alert(error.message);
                }
            }
        }

        if (editBtn) {
            const targetPromo = promotions.find(p =>
                String(p.promotion_id) === editBtn.dataset.editPromo
            );
            if (targetPromo) {
                openPromotionModal(targetPromo);
            }
        }

        if (deleteBtn) {
            const targetId = Number(deleteBtn.dataset.deletePromo);
            if (!confirm('Are you sure you want to delete this promotion?')) {
                return;
            }

            try {
                await promotionApiRequest('DELETE', { promotion_id: targetId });
                alert('Promotion deleted successfully!');
                await loadPromotions();
            } catch (error) {
                console.error('Delete promotion error:', error);
                alert(error.message);
            }
        }
    });

    promotionPagination?.addEventListener('click', event => {
        const btn = event.target.closest('button[data-promotion-page]');
        if (!btn || btn.disabled) return;

        const nextPage = Number(btn.dataset.promotionPage);
        if (!Number.isFinite(nextPage) || nextPage === currentPromotionPage) return;

        currentPromotionPage = nextPage;
        renderPromotions();
    });

    document.getElementById('promotionSearch')?.addEventListener('input', () => {
        currentPromotionPage = 1;
        renderPromotions();
    });
    document.getElementById('promotionTypeFilter')?.addEventListener('change', () => {
        currentPromotionPage = 1;
        renderPromotions();
    });
    document.getElementById('promotionStatusFilter')?.addEventListener('change', () => {
        currentPromotionPage = 1;
        renderPromotions();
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
    loadOrders();
    loadPromotions();
})();
