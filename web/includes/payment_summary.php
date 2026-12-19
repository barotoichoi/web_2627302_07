<?php
$summaryTotalLabel = $summaryTotalLabel ?? 'Total';
$summaryTotalClass = $summaryTotalClass ?? 'total-blue';
?>
<aside class="payment-summary-card">
    <h2>Order Summary</h2>

    <div id="paymentSummaryItems" class="summary-items-list"></div>

    <div class="summary-divider"></div>

    <div class="summary-row">
        <span>Subtotal</span>
        <strong id="paymentSummarySubtotal">0 VND</strong>
    </div>

    <div class="summary-row">
        <span id="paymentSummaryShippingLabel">Shipping (Standard)</span>
        <strong id="paymentSummaryShipping">0 VND</strong>
    </div>

    <div class="summary-row" id="paymentSummaryDiscountRow" hidden>
        <span>Discount <small id="paymentSummaryDiscountCode"></small></span>
        <strong id="paymentSummaryDiscount" style="color:#2e9e5b;">-0 VND</strong>
    </div>

    <div class="summary-divider"></div>

    <div class="summary-total-row">
        <span><?= htmlspecialchars($summaryTotalLabel) ?></span>
        <strong id="paymentSummaryTotal" class="<?= htmlspecialchars($summaryTotalClass) ?>">0 VND</strong>
    </div>
</aside>
