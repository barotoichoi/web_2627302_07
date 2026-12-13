<?php if (current_user() && !is_admin()): ?>
<style>
    .orders-header-btn {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        text-align: left;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    }

    .orders-header-btn:hover {
        background: #f59e0b;
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(245, 158, 11, 0.32);
    }

    .orders-header-btn > i {
        font-size: 18px;
    }

    .orders-header-btn-text {
        display: flex;
        flex-direction: column;
        line-height: 1.25;
    }

    .uni-orders-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
        padding: 16px;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    }

    .uni-orders-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    .uni-orders-box {
        position: relative;
        background: #ffffff;
        width: 100%;
        max-width: 680px;
        max-height: 90vh;
        overflow-y: auto;
        border-radius: 24px;
        padding: 28px 28px 24px;
        box-shadow: 0 24px 52px -12px rgba(15, 23, 42, 0.24);
        transform: scale(0.94);
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .uni-orders-overlay.active .uni-orders-box {
        transform: scale(1);
    }

    .uni-orders-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 34px;
        height: 34px;
        background: #f1f5f9;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        transition: 0.2s;
    }

    .uni-orders-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .uni-orders-header {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 18px;
        padding-right: 36px;
    }

    .uni-orders-icon {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        background: #fff3db;
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        flex-shrink: 0;
    }

    .uni-orders-header h3 {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .uni-orders-header p {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }

    .uni-orders-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #eef2ff;
        padding: 4px;
        border-radius: 13px;
        gap: 4px;
        margin-bottom: 16px;
    }

    .uni-orders-tab-btn {
        border: none;
        background: transparent;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: all 0.18s ease;
    }

    .uni-orders-tab-btn.active {
        background: #ffffff;
        color: #005da7;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .uni-orders-badge {
        background: #dfe8ff;
        color: #005da7;
        font-size: 11px;
        font-weight: 800;
        padding: 1px 7px;
        border-radius: 999px;
    }

    .uni-orders-panel {
        display: none;
    }

    .uni-orders-panel.active {
        display: block;
    }

    .uni-orders-alert {
        display: none;
        font-size: 13px;
        font-weight: 600;
        padding: 10px 13px;
        border-radius: 10px;
        margin-bottom: 14px;
    }

    .uni-orders-alert.show {
        display: block;
    }

    .uni-orders-alert.success {
        background: #dcfce7;
        color: #15803d;
    }

    .uni-orders-alert.error {
        background: #fee2e2;
        color: #b91c1c;
    }

    .uni-order-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .uni-order-empty {
        text-align: center;
        padding: 36px 18px;
        background: #f8faff;
        border: 1.5px dashed #dbe4f3;
        border-radius: 14px;
        color: #64748b;
        font-size: 13.5px;
    }

    .uni-order-empty a {
        display: inline-block;
        margin-top: 10px;
        padding: 8px 16px;
        border-radius: 8px;
        background: #005da7;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
    }

    .uni-order-card {
        border: 1.5px solid #e6ecf5;
        border-radius: 15px;
        padding: 16px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }

    .uni-order-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 10px;
        padding-bottom: 11px;
        border-bottom: 1px solid #eef2f8;
        margin-bottom: 12px;
    }

    .uni-order-code {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
    }

    .uni-order-date {
        display: block;
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
    }

    .uni-order-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }

    .uni-status-shipping {
        background: #dbeafe;
        color: #005da7;
    }

    .uni-status-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .uni-status-delivered {
        background: #dcfce7;
        color: #15803d;
    }

    .uni-status-cancelled {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* SHIPPING TRACKER */
    .uni-track-steps {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-bottom: 13px;
        background: #f8faff;
        padding: 10px;
        border-radius: 11px;
    }

    .uni-track-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 4px;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 600;
    }

    .uni-track-dot {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
    }

    .uni-track-step.done {
        color: #005da7;
    }

    .uni-track-step.done .uni-track-dot {
        background: #005da7;
        color: #ffffff;
    }

    .uni-order-items {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 12px;
    }

    .uni-order-item-row {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .uni-order-item-thumb {
        width: 42px;
        height: 42px;
        border-radius: 8px;
        background: #eef1fb;
        padding: 4px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .uni-order-item-info {
        flex: 1;
        min-width: 0;
    }

    .uni-order-item-info strong {
        display: block;
        font-size: 13px;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .uni-order-item-info small {
        font-size: 11.5px;
        color: #64748b;
    }

    .uni-order-item-price {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
    }

    .uni-order-meta {
        font-size: 12px;
        color: #475569;
        background: #f8fafc;
        padding: 9px 12px;
        border-radius: 9px;
        margin-bottom: 11px;
        line-height: 1.45;
    }

    .uni-order-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 10px;
        border-top: 1px solid #eef2f8;
    }

    .uni-order-total {
        font-size: 13.5px;
        color: #334155;
    }

    .uni-order-total strong {
        font-size: 16px;
        color: #005da7;
        font-weight: 800;
        margin-left: 4px;
    }

    .uni-order-btns {
        display: inline-flex;
        gap: 8px;
    }

    .uni-btn-order-received {
        border: none;
        background: #16a34a;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        padding: 6.5px 13px;
        border-radius: 8px;
        cursor: pointer;
    }

    .uni-btn-order-received:hover {
        background: #15803d;
    }

    .uni-btn-order-cancel {
        border: 1px solid #fecaca;
        background: #fff5f5;
        color: #dc2626;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 8px;
        cursor: pointer;
    }

    .uni-btn-order-cancel:hover {
        background: #fee2e2;
    }
</style>

<div class="uni-orders-overlay" id="ordersModal">
    <div class="uni-orders-box">
        <button type="button" class="uni-orders-close" id="closeOrdersModal" aria-label="Close">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="uni-orders-header">
            <div class="uni-orders-icon">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <h3>Đơn hàng của tôi</h3>
                <p>Theo dõi đơn hàng đang vận chuyển và xem lịch sử mua hàng</p>
            </div>
        </div>

        <div class="uni-orders-tabs" role="tablist">
            <button type="button" class="uni-orders-tab-btn active" data-orders-tab="shipping">
                <i class="bi bi-box-seam"></i> Đang vận chuyển
                <span class="uni-orders-badge" id="ordersShippingBadge">0</span>
            </button>
            <button type="button" class="uni-orders-tab-btn" data-orders-tab="history">
                <i class="bi bi-clock-history"></i> Lịch sử đơn hàng
                <span class="uni-orders-badge" id="ordersHistoryBadge">0</span>
            </button>
        </div>

        <div class="uni-orders-alert" id="ordersModalAlert"></div>

        <!-- TAB 1: SHIPPING / ACTIVE ORDERS -->
        <div class="uni-orders-panel active" id="ordersPanel-shipping">
            <div class="uni-order-list" id="shippingOrdersList"></div>
        </div>

        <!-- TAB 2: ORDER HISTORY -->
        <div class="uni-orders-panel" id="ordersPanel-history">
            <div class="uni-order-list" id="historyOrdersList"></div>
        </div>
    </div>
</div>

<script>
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
</script>
<?php endif; ?>
