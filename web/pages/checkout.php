<?php
$checkoutSessionUser = function_exists('current_user') ? current_user() : null;
$checkoutIsLoggedIn = $checkoutSessionUser !== null;
$checkoutUserProfile = null;
$checkoutAddresses = [];
$checkoutDefaultAddr = null;

if ($checkoutIsLoggedIn && isset($conn)) {
    $uid = (int)($checkoutSessionUser['user_id'] ?? $checkoutSessionUser['id'] ?? 0);
    if ($uid > 0) {
        $checkoutUserProfile = getUserById($conn, $uid);
        $checkoutAddresses = getCustomerAddresses($conn, $uid);
        $checkoutDefaultAddr = getCustomerDefaultAddress($conn, $uid);
    }
}

$prefillName = $checkoutDefaultAddr['recipient_name']
    ?? $checkoutUserProfile['name']
    ?? $checkoutSessionUser['name']
    ?? '';
$prefillEmail = $checkoutUserProfile['email']
    ?? $checkoutSessionUser['email']
    ?? '';
$prefillPhone = $checkoutDefaultAddr['recipient_phone']
    ?? $checkoutUserProfile['phone']
    ?? $checkoutSessionUser['phone']
    ?? '';
$prefillStreet = $checkoutDefaultAddr['street_address'] ?? '';
$prefillWard = $checkoutDefaultAddr['ward'] ?? '';
$prefillDistrict = $checkoutDefaultAddr['district'] ?? '';
$prefillCity = $checkoutDefaultAddr['city'] ?? '';
?>

<div class="checkout-page"
     id="checkoutPage"
     data-logged-in="<?= $checkoutIsLoggedIn ? '1' : '0' ?>"
     data-addresses="<?= htmlspecialchars(json_encode($checkoutAddresses, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
     data-profile="<?= htmlspecialchars(json_encode($checkoutUserProfile, JSON_UNESCAPED_UNICODE) ?: 'null', ENT_QUOTES, 'UTF-8') ?>">
    <div class="checkout-container">

        <div class="checkout-breadcrumb">
            <a href="index.php?page=cart">SHOPPING BAG</a>
            <span>›</span>
            <strong>CHECKOUT</strong>
        </div>

        <div class="checkout-heading">
            <h1>Checkout</h1>
            <p>Complete your information to place your order.</p>
        </div>

        <form id="checkoutForm" novalidate>
            <div class="checkout-layout">

                <!-- LEFT: CUSTOMER INFORMATION -->
                <div class="checkout-main">

                    <section class="checkout-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-step">01</span>
                            <div>
                                <h2>Contact Information</h2>
                                <p>How can we reach you?</p>
                            </div>
                        </div>

                        <div class="checkout-form-grid">
                            <div class="checkout-field checkout-full">
                                <label for="customerName">Full Name *</label>
                                <input type="text" id="customerName"
                                       name="customerName"
                                       value="<?= htmlspecialchars($prefillName) ?>"
                                       placeholder="Enter your full name"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="customerEmail">Email Address *</label>
                                <input type="email" id="customerEmail"
                                       name="customerEmail"
                                       value="<?= htmlspecialchars($prefillEmail) ?>"
                                       placeholder="example@email.com"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="customerPhone">Phone Number *</label>
                                <input type="tel" id="customerPhone"
                                       name="customerPhone"
                                       value="<?= htmlspecialchars($prefillPhone) ?>"
                                       placeholder="Enter your phone number"
                                       required>
                                <small class="checkout-error"></small>
                            </div>
                        </div>
                    </section>

                    <section class="checkout-section">
                        <div class="checkout-section-heading checkout-heading-between">
                            <div class="checkout-heading-left">
                                <span class="checkout-step">02</span>
                                <div>
                                    <h2>Shipping Address</h2>
                                    <p>Where should we deliver your order?</p>
                                </div>
                            </div>

                            <?php if ($checkoutIsLoggedIn && !is_admin()): ?>
                                <button type="button" class="checkout-manage-addr-link" id="openAddrBookFromCheckout">
                                    <i class="bi bi-journal-bookmark"></i> Sổ địa chỉ
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if ($checkoutIsLoggedIn): ?>
                            <div class="checkout-saved-addr-bar" id="checkoutSavedAddrBar" <?= empty($checkoutAddresses) ? 'hidden' : '' ?>>
                                <label for="savedAddressSelect">
                                    <i class="bi bi-geo-alt-fill"></i> Chọn từ địa chỉ đã lưu:
                                </label>
                                <select id="savedAddressSelect" class="checkout-saved-select"></select>
                            </div>
                        <?php endif; ?>

                        <div class="checkout-form-grid">
                            <div class="checkout-field checkout-full">
                                <label for="shippingAddress">Street Address *</label>
                                <input type="text" id="shippingAddress"
                                       name="shippingAddress"
                                       value="<?= htmlspecialchars($prefillStreet) ?>"
                                       placeholder="House number, street name"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="shippingWard">Ward / Commune</label>
                                <input type="text" id="shippingWard"
                                       name="shippingWard"
                                       value="<?= htmlspecialchars($prefillWard) ?>"
                                       placeholder="Ward / Commune (Optional)">
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="shippingDistrict">District *</label>
                                <input type="text" id="shippingDistrict"
                                       name="shippingDistrict"
                                       value="<?= htmlspecialchars($prefillDistrict) ?>"
                                       placeholder="District"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field checkout-full">
                                <label for="shippingCity">City / Province *</label>
                                <input type="text" id="shippingCity"
                                       name="shippingCity"
                                       value="<?= htmlspecialchars($prefillCity) ?>"
                                       placeholder="City / Province"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <?php if ($checkoutIsLoggedIn): ?>
                                <div class="checkout-field checkout-full">
                                    <div class="checkout-default-box">
                                        <label class="checkout-default-check" for="setAsDefaultAddress">
                                            <input type="checkbox" id="setAsDefaultAddress" name="setAsDefaultAddress">
                                            <span class="checkout-default-text">
                                                <strong>Đặt địa chỉ đã nhập làm địa chỉ mặc định</strong>
                                                <small>Lưu vào sổ địa chỉ của tài khoản và tự động điền cho những lần mua tiếp theo</small>
                                            </span>
                                        </label>

                                        <button type="button" class="checkout-save-default-btn" id="saveDefaultNowBtn" hidden>
                                            Lưu mặc định ngay
                                        </button>
                                    </div>
                                    <small class="checkout-default-status" id="defaultSaveStatus" hidden></small>
                                </div>
                            <?php endif; ?>

                            <div class="checkout-field checkout-full">
                                <label for="orderNote">Order Notes (Optional)</label>
                                <textarea id="orderNote" name="orderNote"
                                          rows="3"
                                          placeholder="Notes about your order..."></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="checkout-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-step">03</span>
                            <div>
                                <h2>Delivery Method</h2>
                                <p>Choose how you want to receive your order.</p>
                            </div>
                        </div>

                        <div class="checkout-option-list">
                            <label class="checkout-option">
                                <input type="radio" name="delivery"
                                       value="standard" checked>
                                <span class="checkout-option-content">
                                    <strong>Standard Delivery</strong>
                                    <small>Within The day(<=20km)</small>
                                    <small>1-2 day(>20km)</small>
                                </span>
                                <strong class="checkout-option-price">Free (<=20km) <br>
                                                                        20,000 VNĐ (>20km)</strong>
                            
                            </label>

                            <label class="checkout-option">
                                <input type="radio" name="delivery"
                                       value="express">
                                <span class="checkout-option-content">
                                    <strong>Express Delivery (In City)</strong>
                                    <small>1 hour (<=20km)</small>
                                    <small>7-8 hours (>20km)</small>
                                </span>
                                <strong class="checkout-option-price">50,000 VNĐ</strong>
                            </label>
                        </div>
                    </section>

                    <section class="checkout-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-step">04</span>
                            <div>
                                <h2>Payment Method</h2>
                                <p>Select your preferred payment method.</p>
                            </div>
                        </div>

                        <div class="checkout-option-list">
                            <label class="checkout-option">
                                <input type="radio" name="payment"
                                       value="cod" checked>
                                <span class="checkout-option-content">
                                    <strong>Cash on Delivery</strong>
                                    <small>Pay when your order arrives</small>
                                </span>
                                <i class="bi bi-cash-coin"></i>
                            </label>

                            <label class="checkout-option">
                                <input type="radio" name="payment"
                                       value="bank">
                                <span class="checkout-option-content">
                                    <strong>Bank Transfer</strong>
                                    <small>Transfer payment to our bank account</small>
                                </span>
                                <i class="bi bi-bank"></i>
                            </label>
                        </div>
                    </section>
                    

                </div>

                <!-- RIGHT: ORDER SUMMARY -->
                <aside class="checkout-summary">
                    <h2>Order Summary</h2>

                    <div id="checkoutItems" class="checkout-items">
                        <p class="checkout-loading">Loading your items...</p>
                    </div>

                    <div class="checkout-summary-divider"></div>

                    <div class="checkout-summary-row">
                        <span>Subtotal</span>
                        <strong id="checkoutSubtotal">0.00</strong>
                    </div>

                    <div class="checkout-summary-row">
                        <span>Shipping</span>
                        <strong id="checkoutShipping">0.00</strong>
                    </div>

                    <div class="checkout-summary-divider"></div>

                    <div class="checkout-grand-total">
                        <span>Total</span>
                        <strong id="checkoutTotal">0.00</strong>
                    </div>

                    <button type="submit" id="placeOrderBtn"
                            class="checkout-place-order">
                        Place Order <span>→</span>
                    </button>

                    <p class="checkout-secure-note">
                        Your information is protected and secure.
                        <br>If your order is placed after 9 PM, we will deliver it by 8 AM the following day. 
                    </p>

                    <a href="index.php?page=cart"
                       class="checkout-back-cart">
                        ← Back to Shopping Bag
                    </a>
                </aside>

            </div>
        </form>

        <!-- ORDER SUCCESS -->
        <div id="checkoutSuccess" class="checkout-success" hidden>
            <div class="checkout-success-icon">✓</div>
            <h2>Order Placed Successfully!</h2>
            <p>Thank you for shopping with UniStationery.</p>
            <p>Your order number: <strong id="checkoutOrderId"></strong></p>
            <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                <a href="index.php?page=products">Continue Shopping</a>
                <?php if ($checkoutIsLoggedIn && !is_admin()): ?>
                    <a href="#" id="viewPlacedOrderBtn" style="background:#f0f5ff;color:#005da7;border:1px solid #cddbf5;">
                        Xem đơn hàng đang vận chuyển
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
