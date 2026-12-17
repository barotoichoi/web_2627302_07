<?php
$summaryTotalLabel = 'Total';
$summaryTotalClass = 'total-blue';
?>

<div class="payment-page">
    <div class="payment-container">

        <nav class="payment-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php?page=cart">SHOPPING BAG</a>
            <span>&rsaquo;</span>
            <a href="index.php?page=checkout">CHECKOUT</a>
            <span>&rsaquo;</span>
            <strong class="crumb-blue">PAYMENT</strong>
        </nav>

        <header class="payment-heading">
            <h1>Order Payment &amp; Status</h1>
            <p>Review your payment method and confirm your order delivery timeline.</p>
        </header>

        <div class="payment-layout">
            <section class="payment-status-card">
                <span class="status-badge badge-blue">
                    <i class="bi bi-bank"></i> Awaiting Bank Transfer
                </span>

                <h2 class="status-title">Scan QR Code to Pay</h2>
                <p class="status-subtext">
                    Open your banking app, scan the QR code below, and confirm your payment status.
                </p>

                <div class="payment-card-divider"></div>

                <div class="qr-box-outer">
                    <div class="qr-box-inner">
                        <svg class="qr-svg" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="VietQR Payment Code">
                            <rect width="21" height="21" fill="#ffffff"/>
                            <!-- Top-left finder pattern -->
                            <path fill="#121c2c" d="M0 0h7v7H0V0zm1 1v5h5V1H1zm1 1h3v3H2V2z"/>
                            <!-- Top-right finder pattern -->
                            <path fill="#121c2c" d="M14 0h7v7h-7V0zm1 1v5h5V1h-5zm1 1h3v3h-3V2z"/>
                            <!-- Bottom-left finder pattern -->
                            <path fill="#121c2c" d="M0 14h7v7H0v-7zm1 1v5h5v-5H1zm1 1h3v3H2v-3z"/>
                            <!-- Data modules -->
                            <path fill="#121c2c" d="
                                M9 0h2v1H9z M12 0h1v2h-1z
                                M8 1h1v2H8z M10 2h2v1h-2z
                                M8 4h2v1H8z M11 4h2v2h-2z
                                M8 6h1v1H8z M10 6h1v1h-1z M12 6h1v1h-1z
                                M0 8h2v1H0z M3 8h2v2H3z M6 8h1v2H6z M8 8h2v1H8z M11 8h1v1h-1z M14 8h2v1h-2z M18 8h3v1h-3z
                                M1 10h2v1H1z M5 10h1v2H5z M13 10h2v1h-2z M16 10h2v2h-2z M19 10h2v1h-2z
                                M0 12h3v1H0z M4 12h2v1H4z M7 12h2v1H7z M12 12h1v2h-1z M14 12h2v1h-2z M19 12h2v2h-2z
                                M8 14h2v1H8z M11 14h1v2h-1z M15 14h2v1h-2z M18 14h1v2h-1z
                                M8 16h1v2H8z M10 16h2v1h-2z M13 16h2v2h-2z M16 16h3v1h-3z M20 16h1v2h-1z
                                M9 18h2v2H9z M12 18h1v3h-1z M15 18h1v2h-1z M17 18h2v1h-2z
                                M8 20h1v1H8z M14 20h2v1h-2z M18 20h3v1h-3z
                            "/>
                            <!-- UniStationery blue accent modules -->
                            <rect x="9" y="9" width="3" height="3" rx="0.4" fill="#005da7"/>
                            <rect x="15" y="15" width="2" height="2" rx="0.3" fill="#005da7"/>
                            <rect x="6" y="6" width="1" height="1" fill="#005da7"/>
                        </svg>
                    </div>
                    <p class="qr-caption">VietQR &middot; Instant Verification</p>
                </div>

                <div class="payment-card-divider"></div>

                <div class="qr-actions">
                    <button type="button" id="btnNotPaidYet" class="btn-payment-outline">
                        <i class="bi bi-x-lg"></i> Not Paid Yet
                    </button>
                    <button type="button" id="btnIHavePaid" class="btn-payment-primary">
                        <i class="bi bi-check-circle"></i> I Have Paid
                    </button>
                </div>

                <div id="qrPaymentError" class="payment-inline-alert" hidden></div>

                <div id="qrEmptyNotice" class="payment-empty-notice" hidden>
                    Your shopping bag is currently empty. Add items before completing bank transfer payment.
                    <br>
                    <a href="index.php?page=products">Explore Products &rarr;</a>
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

    const notPaidBtn = document.getElementById("btnNotPaidYet");
    const paidBtn = document.getElementById("btnIHavePaid");
    const errorBox = document.getElementById("qrPaymentError");
    const emptyNotice = document.getElementById("qrEmptyNotice");

    let pendingOrder = flow.getEffectivePendingOrder();
    flow.renderOrderSummary(pendingOrder);

    if (!pendingOrder || !Array.isArray(pendingOrder.items) || pendingOrder.items.length === 0) {
        if (emptyNotice) emptyNotice.hidden = false;
        if (notPaidBtn) notPaidBtn.disabled = true;
        if (paidBtn) paidBtn.disabled = true;
        return;
    }

    if (notPaidBtn) {
        notPaidBtn.addEventListener("click", function () {
            // Keep uniStationeryCart and uniStationeryPendingPayment untouched
            window.location.href = "index.php?page=payment_failed";
        });
    }

    if (paidBtn) {
        paidBtn.addEventListener("click", async function () {
            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = "";
            }

            paidBtn.disabled = true;
            if (notPaidBtn) notPaidBtn.disabled = true;
            const originalLabel = paidBtn.innerHTML;
            paidBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Verifying Payment...';

            try {
                pendingOrder = flow.getEffectivePendingOrder() || pendingOrder;
                let finalOrderNumber = pendingOrder.orderNumber || flow.generateOrderNumber();

                const hasShipping = pendingOrder.customer &&
                    pendingOrder.customer.phone &&
                    pendingOrder.address &&
                    pendingOrder.address.street &&
                    pendingOrder.address.district &&
                    pendingOrder.address.city;

                if (!hasShipping) {
                    throw new Error("Thiếu thông tin giao hàng. Vui lòng quay lại trang Checkout để nhập đầy đủ thông tin.");
                }

                const apiResult = await flow.submitOrderToServer(pendingOrder, "bank_transfer", "paid");
                if (apiResult && apiResult.order_number) {
                    finalOrderNumber = apiResult.order_number;
                }

                const totals = flow.calculateTotals(pendingOrder.items, pendingOrder.delivery, pendingOrder.promotion || null);
                const serverDiscount = apiResult && typeof apiResult.discount_amount !== "undefined"
                    ? Number(apiResult.discount_amount) || 0
                    : totals.discount;
                const serverTotal = apiResult && typeof apiResult.total_amount !== "undefined"
                    ? Number(apiResult.total_amount) || 0
                    : totals.total;
                const confirmedOrder = {
                    orderId: finalOrderNumber,
                    id: finalOrderNumber,
                    orderNumber: finalOrderNumber,
                    customer: pendingOrder.customer || {},
                    address: pendingOrder.address || {},
                    note: pendingOrder.note || "",
                    delivery: pendingOrder.delivery === "express" ? "express" : "standard",
                    payment: "bank",
                    paymentStatus: "paid",
                    items: pendingOrder.items,
                    promotion: pendingOrder.promotion || null,
                    promotionCode: (apiResult && apiResult.promotion_code) || pendingOrder.promotionCode || "",
                    subtotal: totals.subtotal,
                    shipping: totals.shipping,
                    discount: serverDiscount,
                    total: serverTotal,
                    status: "Shipped",
                    createdAt: new Date().toISOString()
                };

                flow.appendOrderHistory(confirmedOrder);
                flow.saveConfirmedOrder(confirmedOrder);
                flow.clearCart();
                flow.clearPendingPayment();

                window.location.href = "index.php?page=order_confirmed_bank";
            } catch (err) {
                if (errorBox) {
                    errorBox.hidden = false;
                    errorBox.textContent = err && err.message ? err.message : "Could not verify payment. Please try again.";
                }
                paidBtn.disabled = false;
                paidBtn.innerHTML = originalLabel;
                if (notPaidBtn) notPaidBtn.disabled = false;
            }
        });
    }
});
</script>
