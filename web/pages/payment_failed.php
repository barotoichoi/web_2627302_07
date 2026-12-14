<?php
$summaryTotalLabel = 'Amount Unpaid';
$summaryTotalClass = 'total-red';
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
            <strong class="crumb-red">PAYMENT FAILED</strong>
        </nav>

        <header class="payment-heading">
            <h1>Payment Failed</h1>
            <p>We could not confirm your bank transfer. Your items remain saved in your shopping bag.</p>
        </header>

        <div class="payment-layout">
            <section class="payment-status-card">
                <div class="status-header">
                    <div class="status-circle-icon icon-red" aria-hidden="true">
                        <i class="bi bi-exclamation-circle-fill"></i>
                    </div>
                    <div class="status-header-body">
                        <span class="status-badge badge-red">Payment Failed</span>
                        <h2 class="status-title">Bank Transfer Not Completed</h2>
                        <p class="status-subtext">
                            We have not received your transfer yet, so your order was not placed. Return to Checkout to retry your payment or switch to Cash on Delivery.
                        </p>
                    </div>
                </div>

                <div class="order-meta-grid">
                    <div class="order-meta-cell">
                        <span class="order-meta-label">ORDER REFERENCE</span>
                        <strong class="order-meta-value" id="orderReferenceEl">#UNI-2026-0000</strong>
                    </div>
                    <div class="order-meta-cell">
                        <span class="order-meta-label">PAYMENT METHOD</span>
                        <strong class="order-meta-value">Bank Transfer (QR)</strong>
                    </div>
                    <div class="order-meta-cell">
                        <span class="order-meta-label">STATUS</span>
                        <strong class="order-meta-value meta-value-red">Not Paid Yet</strong>
                    </div>
                </div>

                <div class="status-banner banner-red">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>No funds were deducted. Please return to the Checkout page to complete your order.</span>
                </div>

                <div class="payment-card-divider"></div>

                <div class="status-footer footer-end">
                    <a href="index.php?page=payment_qr" class="btn-payment-outline">Retry QR Payment</a>
                    <a href="index.php?page=checkout" class="btn-payment-primary">&larr; Return to Checkout</a>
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

    // Never clear cart or pending payment on Payment Failed
    const pendingOrder = flow.getEffectivePendingOrder();
    const orderRefEl = document.getElementById("orderReferenceEl");

    if (orderRefEl) {
        orderRefEl.textContent = flow.formatOrderCode(pendingOrder && (pendingOrder.orderNumber || pendingOrder.orderId || pendingOrder.id));
    }

    flow.renderOrderSummary(pendingOrder);
});
</script>
