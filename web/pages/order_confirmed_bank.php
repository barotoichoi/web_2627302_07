<?php
$summaryTotalLabel = 'Total Paid';
$summaryTotalClass = 'total-green';
?>

<div class="payment-page">
    <div class="payment-container">

        <nav class="payment-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php?page=cart">SHOPPING BAG</a>
            <span>&rsaquo;</span>
            <a href="index.php?page=checkout">CHECKOUT</a>
            <span>&rsaquo;</span>
            <a href="index.php?page=payment_qr">PAYMENT</a>
            <span>&rsaquo;</span>
            <strong class="crumb-blue">ORDER CONFIRMED</strong>
        </nav>

        <header class="payment-heading">
            <h1>Order Confirmed</h1>
            <p>Your payment has been received and your stationery order is being prepared.</p>
        </header>

        <div class="payment-layout">
            <section class="payment-status-card">
                <div class="status-header">
                    <div class="status-circle-icon icon-green" aria-hidden="true">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div class="status-header-body">
                        <span class="status-badge badge-green">Payment Successful</span>
                        <h2 class="status-title">Your order will be delivered to you in 1–2 days.</h2>
                        <p class="status-subtext">
                            Thank you for shopping with UniStationery. We are packing your curated items for dispatch.
                        </p>
                    </div>
                </div>

                <div class="order-meta-grid">
                    <div class="order-meta-cell">
                        <span class="order-meta-label">ORDER NUMBER</span>
                        <strong class="order-meta-value" id="orderNumberEl">#UNI-2026-0000</strong>
                    </div>
                    <div class="order-meta-cell">
                        <span class="order-meta-label">PAYMENT STATUS</span>
                        <strong class="order-meta-value">Paid (Verified)</strong>
                    </div>
                    <div class="order-meta-cell">
                        <span class="order-meta-label">ESTIMATED ARRIVAL</span>
                        <strong class="order-meta-value meta-value-green">1–2 Business Days</strong>
                    </div>
                </div>

                <div class="status-banner banner-green">
                    <i class="bi bi-truck"></i>
                    <span id="deliveryBannerText">
                        Standard Delivery — our courier will contact you by phone before arrival within the next 1–2 days.
                    </span>
                </div>

                <div class="payment-card-divider"></div>

                <div class="status-footer footer-between">
                    <a href="index.php?page=checkout" class="btn-payment-link">&larr; Back to Checkout</a>
                    <a href="index.php?page=products" class="btn-payment-primary">Continue Shopping</a>
                </div>
            </section>

            <?php include __DIR__ . '/../includes/payment_summary.php'; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const flow = window.UniPaymentFlow;
    if (!flow) return;

    const order = flow.getConfirmedOrder("bank");
    const orderNumberEl = document.getElementById("orderNumberEl");
    const deliveryBannerEl = document.getElementById("deliveryBannerText");

    if (orderNumberEl) {
        orderNumberEl.textContent = flow.formatOrderCode(order && (order.orderNumber || order.orderId || order.id));
    }

    if (deliveryBannerEl && order) {
        deliveryBannerEl.textContent = flow.getDeliveryBannerText(order.delivery);
    }

    flow.renderOrderSummary(order);
});
</script>
