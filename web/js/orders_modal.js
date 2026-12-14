document.addEventListener('DOMContentLoaded', () => {
    const ordersModal = document.getElementById('ordersModal');
    if (!ordersModal) return;

    const openBtns = document.querySelectorAll('.js-open-orders-modal');
    const closeBtn = document.getElementById('closeOrdersModal');
    const tabBtns = ordersModal.querySelectorAll('.uni-orders-tab-btn');
    const panels = ordersModal.querySelectorAll('.uni-orders-panel');
    const alertBox = document.getElementById('ordersModalAlert');
    const shippingListEl = document.getElementById('shippingOrdersList');
    const historyListEl = document.getElementById('historyOrdersList');
    const shippingBadge = document.getElementById('ordersShippingBadge');
    const historyBadge = document.getElementById('ordersHistoryBadge');

    function escapeHTML(val) {
        return String(val ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c]));
    }

    function formatMoney(v) {
        return '$' + Number(v || 0).toFixed(2);
    }

    function showOrdersAlert(type, msg) {
        alertBox.className = 'uni-orders-alert show ' + type;
        alertBox.textContent = msg;
    }

    function clearOrdersAlert() {
        alertBox.className = 'uni-orders-alert';
        alertBox.textContent = '';
    }

    function switchOrdersTab(tabName) {
        clearOrdersAlert();
        tabBtns.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.ordersTab === tabName);
        });
        panels.forEach(panel => {
            panel.classList.toggle('active', panel.id === 'ordersPanel-' + tabName);
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => switchOrdersTab(btn.dataset.ordersTab));
    });

    function statusMeta(status) {
        switch (status) {
            case 'pending':
                return { label: 'Chờ xác nhận', cls: 'uni-status-pending', step: 1, icon: 'bi-hourglass-split' };
            case 'confirmed':
            case 'processing':
                return { label: 'Đang chuẩn bị hàng', cls: 'uni-status-pending', step: 2, icon: 'bi-box-seam' };
            case 'shipped':
                return { label: 'Đang vận chuyển', cls: 'uni-status-shipping', step: 3, icon: 'bi-truck' };
            case 'delivered':
                return { label: 'Giao thành công', cls: 'uni-status-delivered', step: 4, icon: 'bi-check-circle-fill' };
            case 'cancelled':
                return { label: 'Đã hủy', cls: 'uni-status-cancelled', step: 0, icon: 'bi-x-circle-fill' };
            default:
                return { label: status, cls: 'uni-status-pending', step: 1, icon: 'bi-info-circle' };
        }
    }

    function renderOrderCard(order, isShippingTab) {
        const meta = statusMeta(order.order_status);
        const addrText = [
            order.shipping_address,
            order.shipping_ward,
            order.shipping_district,
            order.shipping_city
        ].filter(Boolean).map(escapeHTML).join(', ');

        const deliveryLabel = order.delivery_method === 'express' ? 'Giao nhanh (1–2 ngày)' : 'Tiêu chuẩn (3–5 ngày)';
        const paymentLabel = order.payment_method === 'bank_transfer' ? 'Chuyển khoản' : 'Thanh toán khi nhận hàng (COD)';

        const itemsHtml = (order.items || []).map(item => `
            <div class="uni-order-item-row">
                <img
                    src="${escapeHTML(item.image_url || '')}"
                    class="uni-order-item-thumb"
                    onerror="this.src='https://placehold.co/60x60/eef1fb/414751?text=Item'"
                    alt=""
                >
                <div class="uni-order-item-info">
                    <strong>${escapeHTML(item.product_name)}</strong>
                    <small>${formatMoney(item.unit_price)} &times; ${Number(item.quantity)}</small>
                </div>
                <span class="uni-order-item-price">${formatMoney(Number(item.unit_price) * Number(item.quantity))}</span>
            </div>
        `).join('');

        const trackerHtml = isShippingTab ? `
            <div class="uni-track-steps">
                <div class="uni-track-step ${meta.step >= 1 ? 'done' : ''}">
                    <span class="uni-track-dot"><i class="bi bi-receipt"></i></span>
                    <span>Đặt đơn</span>
                </div>
                <div class="uni-track-step ${meta.step >= 2 ? 'done' : ''}">
                    <span class="uni-track-dot"><i class="bi bi-box-seam"></i></span>
                    <span>Chuẩn bị</span>
                </div>
                <div class="uni-track-step ${meta.step >= 3 ? 'done' : ''}">
                    <span class="uni-track-dot"><i class="bi bi-truck"></i></span>
                    <span>Đang giao</span>
                </div>
                <div class="uni-track-step ${meta.step >= 4 ? 'done' : ''}">
                    <span class="uni-track-dot"><i class="bi bi-house-check"></i></span>
                    <span>Nhận hàng</span>
                </div>
            </div>
        ` : '';

        let actionBtns = '';
        if (isShippingTab) {
            if (['shipped', 'processing', 'confirmed'].includes(order.order_status)) {
                actionBtns += `
                    <button type="button" class="uni-btn-order-received" data-order-received="${Number(order.order_id)}">
                        <i class="bi bi-check2-circle"></i> Đã nhận được hàng
                    </button>
                `;
            }
            if (['pending', 'confirmed', 'processing'].includes(order.order_status)) {
                actionBtns += `
                    <button type="button" class="uni-btn-order-cancel" data-order-cancel="${Number(order.order_id)}">
                        Hủy đơn
                    </button>
                `;
            }
        }

        return `
            <div class="uni-order-card">
                <div class="uni-order-top">
                    <div>
                        <span class="uni-order-code">Mã đơn: #${escapeHTML(order.order_number)}</span>
                        <span class="uni-order-date">${escapeHTML(order.created_at)} &middot; ${deliveryLabel}</span>
                    </div>
                    <span class="uni-order-status-pill ${meta.cls}">
                        <i class="bi ${meta.icon}"></i> ${meta.label}
                    </span>
                </div>

                ${trackerHtml}

                <div class="uni-order-items">
                    ${itemsHtml}
                </div>

                <div class="uni-order-meta">
                    <div><i class="bi bi-geo-alt-fill" style="color:#005da7"></i> <strong>Giao tới:</strong> ${addrText} (${escapeHTML(order.shipping_phone)})</div>
                    <div><i class="bi bi-credit-card" style="color:#005da7"></i> <strong>Thanh toán:</strong> ${paymentLabel}</div>
                </div>

                <div class="uni-order-bottom">
                    <div class="uni-order-total">
                        Tổng thanh toán: <strong>${formatMoney(order.total_amount)}</strong>
                    </div>
                    <div class="uni-order-btns">
                        ${actionBtns}
                    </div>
                </div>
            </div>
        `;
    }

    function updateHeaderBadge(count) {
        const headerBadge = document.getElementById('headerActiveOrderCount');
        if (headerBadge) {
            headerBadge.textContent = Number(count || 0);
        }
    }

    async function loadMyOrders() {
        try {
            const response = await fetch('api/orders.php');
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể tải danh sách đơn hàng.');
            }

            const shipping = Array.isArray(result.shipping_orders) ? result.shipping_orders : [];
            const history = Array.isArray(result.history_orders) ? result.history_orders : [];

            shippingBadge.textContent = shipping.length;
            historyBadge.textContent = history.length;
            updateHeaderBadge(shipping.length);

            if (!shipping.length) {
                shippingListEl.innerHTML = `
                    <div class="uni-order-empty">
                        <i class="bi bi-truck" style="font-size:28px;color:#005da7;display:block;margin-bottom:8px;"></i>
                        Hiện không có đơn hàng nào đang vận chuyển.<br>
                        <a href="index.php?page=products">Mua sắm ngay</a>
                    </div>
                `;
            } else {
                shippingListEl.innerHTML = shipping.map(o => renderOrderCard(o, true)).join('');
            }

            if (!history.length) {
                historyListEl.innerHTML = `
                    <div class="uni-order-empty">
                        <i class="bi bi-clock-history" style="font-size:28px;color:#64748b;display:block;margin-bottom:8px;"></i>
                        Chưa có lịch sử đơn hàng đã hoàn tất hoặc đã hủy.
                    </div>
                `;
            } else {
                historyListEl.innerHTML = history.map(o => renderOrderCard(o, false)).join('');
            }
        } catch (error) {
            showOrdersAlert('error', error.message);
        }
    }

    function openOrdersModal(e, initialTab = 'shipping') {
        if (e) e.preventDefault();
        switchOrdersTab(initialTab);
        ordersModal.classList.add('active');
        loadMyOrders();
    }

    window.openUniOrdersModal = function (tab = 'shipping') {
        openOrdersModal(null, tab);
    };

    window.addEventListener('uniOrdersUpdated', () => {
        loadMyOrders();
    });

    function closeOrdersModal() {
        ordersModal.classList.remove('active');
    }

    openBtns.forEach(btn => btn.addEventListener('click', e => openOrdersModal(e, 'shipping')));
    closeBtn.addEventListener('click', closeOrdersModal);

    ordersModal.addEventListener('click', e => {
        if (e.target === ordersModal) closeOrdersModal();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && ordersModal.classList.contains('active')) {
            closeOrdersModal();
        }
    });

    ordersModal.addEventListener('click', async e => {
        const receivedBtn = e.target.closest('[data-order-received]');
        const cancelBtn = e.target.closest('[data-order-cancel]');

        if (receivedBtn) {
            const orderId = Number(receivedBtn.dataset.orderReceived);
            clearOrdersAlert();
            try {
                const res = await fetch('api/orders.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, order_action: 'confirm_delivered' })
                });
                const result = await res.json();
                if (!res.ok || !result.success) {
                    throw new Error(result.message || 'Không thể cập nhật đơn hàng.');
                }
                await loadMyOrders();
                showOrdersAlert('success', result.message);
            } catch (err) {
                showOrdersAlert('error', err.message);
            }
        }

        if (cancelBtn) {
            const orderId = Number(cancelBtn.dataset.orderCancel);
            if (!confirm('Bạn có chắc muốn hủy đơn hàng này?')) return;
            clearOrdersAlert();
            try {
                const res = await fetch('api/orders.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, order_action: 'cancel_order' })
                });
                const result = await res.json();
                if (!res.ok || !result.success) {
                    throw new Error(result.message || 'Không thể hủy đơn hàng.');
                }
                await loadMyOrders();
                showOrdersAlert('success', result.message);
            } catch (err) {
                showOrdersAlert('error', err.message);
            }
        }
    });
});
