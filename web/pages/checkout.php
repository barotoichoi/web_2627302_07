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
                        <strong id="checkoutSubtotal">0 VNĐ</strong>
                    </div>

                    <div class="checkout-summary-row">
                        <span>Shipping</span>
                        <strong id="checkoutShipping">0 VNĐ</strong>
                    </div>

                    <div class="checkout-summary-divider"></div>

                    <div class="checkout-grand-total">
                        <span>Total</span>
                        <strong id="checkoutTotal">0 VNĐ</strong>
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

    </div>
</div>
<<<<<<< HEAD

<script>
    (function () {
        const CART_KEY = "uniStationeryCart";
        const ORDERS_KEY = "uniStationeryOrders";
        const IS_LOGGED_IN = <?= $checkoutIsLoggedIn ? 'true' : 'false' ?>;
        const flow = window.UniPaymentFlow;

        let savedAddresses = <?= json_encode($checkoutAddresses, JSON_UNESCAPED_UNICODE) ?>;
        let userProfile = <?= json_encode($checkoutUserProfile, JSON_UNESCAPED_UNICODE) ?>;

        const form = document.getElementById("checkoutForm");
        const placeOrderBtn = document.getElementById("placeOrderBtn");
        const itemsContainer = document.getElementById("checkoutItems");
        const subtotalElement = document.getElementById("checkoutSubtotal");
        const shippingElement = document.getElementById("checkoutShipping");
        const totalElement = document.getElementById("checkoutTotal");

        const savedAddrBar = document.getElementById("checkoutSavedAddrBar");
        const savedAddrSelect = document.getElementById("savedAddressSelect");
        const setAsDefaultCheck = document.getElementById("setAsDefaultAddress");
        const saveDefaultNowBtn = document.getElementById("saveDefaultNowBtn");
        const defaultSaveStatus = document.getElementById("defaultSaveStatus");
        const openAddrBookBtn = document.getElementById("openAddrBookFromCheckout");

        let currentSubtotal = 0;

        function getCart() {
            try {
                const cart = JSON.parse(localStorage.getItem(CART_KEY)) || [];
                return Array.isArray(cart) ? cart : [];
            } catch (error) {
                return [];
            }
        }

        function formatPrice(price) {
            if (flow && typeof flow.formatVND === "function") {
                return flow.formatVND(price);
            }
            return Math.round(Number(price || 0)).toLocaleString("en-US") + " VNĐ";
        }

        function escapeHTML(value) {
            return String(value ?? "").replace(/[&<>"']/g, function (char) {
                return {
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;"
                }[char];
            });
        }

        function applyAddressToForm(addr) {
            if (!addr) return;
            document.getElementById("customerName").value =
                addr.recipient_name || userProfile?.name || document.getElementById("customerName").value;
            document.getElementById("customerPhone").value =
                addr.recipient_phone || userProfile?.phone || document.getElementById("customerPhone").value;
            document.getElementById("shippingAddress").value = addr.street_address || "";
            document.getElementById("shippingWard").value = addr.ward || "";
            document.getElementById("shippingDistrict").value = addr.district || "";
            document.getElementById("shippingCity").value = addr.city || "";
            clearErrors();
        }

        function renderSavedAddressesDropdown(selectedId = null) {
            if (!IS_LOGGED_IN || !savedAddrSelect || !savedAddrBar) return;

            if (!Array.isArray(savedAddresses) || savedAddresses.length === 0) {
                savedAddrBar.hidden = true;
                savedAddrSelect.innerHTML = "";
                return;
            }

            savedAddrBar.hidden = false;
            const defaultAddr = savedAddresses.find(a => Number(a.is_default) === 1) || savedAddresses[0];
            const targetId = selectedId !== null ? Number(selectedId) : Number(defaultAddr.address_id);

            savedAddrSelect.innerHTML = savedAddresses.map(addr => {
                const isDef = Number(addr.is_default) === 1;
                const summary = [
                    addr.street_address,
                    addr.ward,
                    addr.district,
                    addr.city
                ].filter(Boolean).join(", ");
                const label = `${isDef ? "[Mặc định] " : ""}${addr.recipient_name || ""} - ${summary}`;
                return `<option value="${Number(addr.address_id)}" ${Number(addr.address_id) === targetId ? "selected" : ""}>${escapeHTML(label)}</option>`;
            }).join("") + `<option value="custom">-- Nhập địa chỉ khác --</option>`;
        }

        if (savedAddrSelect) {
            renderSavedAddressesDropdown();

            savedAddrSelect.addEventListener("change", () => {
                if (savedAddrSelect.value === "custom") {
                    document.getElementById("shippingAddress").value = "";
                    document.getElementById("shippingWard").value = "";
                    document.getElementById("shippingDistrict").value = "";
                    document.getElementById("shippingCity").value = "";
                    document.getElementById("shippingAddress").focus();
                    return;
                }

                const chosen = savedAddresses.find(a => Number(a.address_id) === Number(savedAddrSelect.value));
                if (chosen) {
                    applyAddressToForm(chosen);
                    if (setAsDefaultCheck) {
                        setAsDefaultCheck.checked = false;
                        if (saveDefaultNowBtn) saveDefaultNowBtn.hidden = true;
                    }
                }
            });
        }

        if (openAddrBookBtn) {
            openAddrBookBtn.addEventListener("click", () => {
                if (typeof window.openUniProfileModal === "function") {
                    window.openUniProfileModal("addresses");
                }
            });
        }

        // Đồng bộ ngay khi người dùng sửa hồ sơ hoặc sổ địa chỉ trên Header Modal
        window.addEventListener("uniProfileUpdated", event => {
            const detail = event.detail || {};
            if (detail.profile) {
                userProfile = detail.profile;
                if (userProfile.email) {
                    document.getElementById("customerEmail").value = userProfile.email;
                }
            }
            if (Array.isArray(detail.addresses)) {
                savedAddresses = detail.addresses;
                renderSavedAddressesDropdown();
            }
            if (detail.default_address) {
                applyAddressToForm(detail.default_address);
            } else if (detail.profile) {
                document.getElementById("customerName").value = detail.profile.name || "";
                document.getElementById("customerPhone").value = detail.profile.phone || "";
            }
        });

        function showDefaultStatus(type, message) {
            if (!defaultSaveStatus) return;
            defaultSaveStatus.hidden = false;
            defaultSaveStatus.className = "checkout-default-status " + type;
            defaultSaveStatus.textContent = message;
        }

        async function saveEnteredAddressAsDefault() {
            const recipientName = document.getElementById("customerName").value.trim();
            const recipientPhone = document.getElementById("customerPhone").value.trim();
            const street = document.getElementById("shippingAddress").value.trim();
            const ward = document.getElementById("shippingWard").value.trim();
            const district = document.getElementById("shippingDistrict").value.trim();
            const city = document.getElementById("shippingCity").value.trim();

            if (!street || !district || !city) {
                showDefaultStatus("error", "Vui lòng nhập Số nhà/Tên đường, Quận/Huyện và Tỉnh/Thành phố trước khi lưu mặc định.");
                return false;
            }

            const response = await fetch("api/users.php?action=addresses", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    recipient_name: recipientName,
                    recipient_phone: recipientPhone,
                    street_address: street,
                    ward: ward,
                    district: district,
                    city: city,
                    is_default: 1,
                    upsert_by_location: true
                })
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || "Không thể đặt địa chỉ mặc định.");
            }

            savedAddresses = Array.isArray(result.addresses) ? result.addresses : savedAddresses;
            renderSavedAddressesDropdown(result.address_id || null);
            showDefaultStatus("success", "✓ Đã lưu và đặt làm địa chỉ mặc định của tài khoản!");
            return true;
        }

        if (setAsDefaultCheck) {
            setAsDefaultCheck.addEventListener("change", () => {
                if (defaultSaveStatus) defaultSaveStatus.hidden = true;
                if (saveDefaultNowBtn) {
                    saveDefaultNowBtn.hidden = !setAsDefaultCheck.checked;
                }
            });
        }

        if (saveDefaultNowBtn) {
            saveDefaultNowBtn.addEventListener("click", async () => {
                saveDefaultNowBtn.disabled = true;
                try {
                    await saveEnteredAddressAsDefault();
                } catch (err) {
                    showDefaultStatus("error", err.message);
                } finally {
                    saveDefaultNowBtn.disabled = false;
                }
            });
        }

        function getShippingFee() {
            const selected = document.querySelector(
                'input[name="delivery"]:checked'
            );

            return selected && selected.value === "express" ? 50000 : 0;
        }

        function updateTotal() {
            const shipping = getShippingFee();

            shippingElement.textContent = formatPrice(shipping);
            totalElement.textContent = formatPrice(currentSubtotal + shipping);
        }

        function renderCheckout() {
            const cart = getCart();

            if (cart.length === 0) {
                itemsContainer.innerHTML = `
                    <div class="checkout-empty">
                        <p>Your shopping bag is empty.</p>
                        <a href="index.php?page=products">Explore Products</a>
                    </div>
                `;

                placeOrderBtn.disabled = true;

                currentSubtotal = 0;
                updateTotal();
                return;
            }

            placeOrderBtn.disabled = false;

            currentSubtotal = cart.reduce((sum, item) => {
                return sum + Number(item.price || 0) *
                    Math.max(1, Number(item.quantity) || 1);
            }, 0);

            itemsContainer.innerHTML = cart.map(item => {
                const name = escapeHTML(item.name || "Stationery Product");
                const image = escapeHTML(item.image || "");
                const quantity = Math.max(1, Number(item.quantity) || 1);
                const price = Number(item.price) || 0;

                return `
                    <div class="checkout-item">
                        <div class="checkout-item-image-wrap">
                            <img src="${image}" alt="${name}"
                                class="checkout-item-image"
                                onerror="this.src='https://placehold.co/80x80/f0f3ff/414751?text=Item'">
                            <span class="checkout-item-quantity">${quantity}</span>
                        </div>

                        <div class="checkout-item-info">
                            <strong>${name}</strong>
                            <small>Qty: ${quantity}</small>
                        </div>

                        <strong class="checkout-item-price">
                            ${formatPrice(price * quantity)}
                        </strong>
                    </div>
                `;
            }).join("");

            subtotalElement.textContent = formatPrice(currentSubtotal);
            updateTotal();
        }

        function clearErrors() {
            document.querySelectorAll(".checkout-error").forEach(error => {
                error.textContent = "";
            });

            document.querySelectorAll(".checkout-field input").forEach(input => {
                input.classList.remove("checkout-invalid");
            });
        }

        function validateForm() {
            clearErrors();

            let isValid = true;

            const requiredFields = [
                ["customerName", "Please enter your full name."],
                ["customerEmail", "Please enter your email address."],
                ["customerPhone", "Please enter your phone number."],
                ["shippingAddress", "Please enter your street address."],
                ["shippingDistrict", "Please enter your district."],
                ["shippingCity", "Please enter your city."]
            ];

            requiredFields.forEach(([id, message]) => {
                const input = document.getElementById(id);

                if (!input.value.trim()) {
                    showError(input, message);
                    isValid = false;
                }
            });

            const email = document.getElementById("customerEmail");

            if (email.value.trim() &&
                !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                showError(email, "Please enter a valid email address.");
                isValid = false;
            }

            const phone = document.getElementById("customerPhone");

            if (phone.value.trim() &&
                !/^[0-9+\-\s()]{8,15}$/.test(phone.value.trim())) {
                showError(phone, "Please enter a valid phone number.");
                isValid = false;
            }

            return isValid;
        }

        function showError(input, message) {
            input.classList.add("checkout-invalid");

            const error = input
                .closest(".checkout-field")
                .querySelector(".checkout-error");

            error.textContent = message;
        }

        form.addEventListener("change", function (event) {
            if (event.target.name === "delivery") {
                updateTotal();
            }
        });

        form.addEventListener("submit", async function (event) {
            event.preventDefault();

            const cart = getCart();

            if (cart.length === 0) {
                alert("Your shopping bag is empty.");
                return;
            }

            if (!validateForm()) {
                const firstInvalid = document.querySelector(".checkout-invalid");
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            placeOrderBtn.disabled = true;

            // Nếu người dùng đã đăng nhập và tích chọn "Đặt địa chỉ đã nhập làm địa chỉ mặc định"
            if (IS_LOGGED_IN && setAsDefaultCheck && setAsDefaultCheck.checked) {
                try {
                    await saveEnteredAddressAsDefault();
                } catch (err) {
                    alert(err.message);
                    placeOrderBtn.disabled = false;
                    return;
                }
            }

            const shippingFee = getShippingFee();

            const customerData = {
                name: document.getElementById("customerName").value.trim(),
                email: document.getElementById("customerEmail").value.trim(),
                phone: document.getElementById("customerPhone").value.trim()
            };
            const addressData = {
                street: document.getElementById("shippingAddress").value.trim(),
                ward: document.getElementById("shippingWard").value.trim(),
                district: document.getElementById("shippingDistrict").value.trim(),
                city: document.getElementById("shippingCity").value.trim()
            };
            const noteVal = document.getElementById("orderNote").value.trim();
            const deliveryVal = document.querySelector('input[name="delivery"]:checked').value;
            const paymentVal = document.querySelector('input[name="payment"]:checked').value;

            const existingPending = flow ? flow.getPendingPayment() : null;
            let orderNumber = (existingPending && existingPending.orderNumber)
                ? existingPending.orderNumber
                : (flow ? flow.generateOrderNumber() : "UNI-" + new Date().getFullYear() + "-" + Math.floor(1000 + Math.random() * 9000));

            // Nhánh 1: Bank Transfer -> lưu draft, giữ nguyên giỏ hàng, chuyển sang màn hình QR
            if (paymentVal === "bank") {
                const pendingDraft = {
                    orderNumber: orderNumber,
                    customer: customerData,
                    address: addressData,
                    note: noteVal,
                    delivery: deliveryVal,
                    payment: "bank",
                    items: cart,
                    subtotal: currentSubtotal,
                    shipping: shippingFee,
                    total: currentSubtotal + shippingFee,
                    createdAt: new Date().toISOString()
                };
                if (flow) {
                    flow.savePendingPayment(pendingDraft);
                }
                window.location.href = "index.php?page=payment_qr";
                return;
            }

            // Nhánh 2: Cash on Delivery (COD) -> tạo đơn, xóa giỏ hàng, chuyển sang Cash Order Confirmed
            if (IS_LOGGED_IN) {
                try {
                    const draftForServer = {
                        orderNumber: orderNumber,
                        customer: customerData,
                        address: addressData,
                        note: noteVal,
                        delivery: deliveryVal,
                        items: cart
                    };
                    let apiResult;
                    if (flow && typeof flow.submitOrderToServer === "function") {
                        apiResult = await flow.submitOrderToServer(draftForServer, "cod", "unpaid");
                    } else {
                        const apiRes = await fetch("api/orders.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({
                                order_number: orderNumber,
                                shipping_phone: customerData.phone,
                                shipping_address: addressData.street,
                                shipping_ward: addressData.ward,
                                shipping_district: addressData.district,
                                shipping_city: addressData.city,
                                order_note: noteVal,
                                delivery_method: deliveryVal,
                                payment_method: "cod",
                                payment_status: "unpaid",
                                items: cart
                            })
                        });
                        apiResult = await apiRes.json();
                        if (!apiRes.ok || !apiResult.success) {
                            throw new Error(apiResult.message || "Không thể tạo đơn hàng.");
                        }
                    }
                    if (apiResult && apiResult.order_number) {
                        orderNumber = apiResult.order_number;
                    }
                } catch (err) {
                    alert(err.message);
                    placeOrderBtn.disabled = false;
                    return;
                }
            }

            const order = {
                orderId: orderNumber,
                id: orderNumber,
                orderNumber: orderNumber,
                customer: customerData,
                address: addressData,
                note: noteVal,
                delivery: deliveryVal,
                payment: "cod",
                paymentStatus: "unpaid",
                items: cart,
                subtotal: currentSubtotal,
                shipping: shippingFee,
                total: currentSubtotal + shippingFee,
                status: "Shipped",
                createdAt: new Date().toISOString()
            };

            if (flow) {
                flow.appendOrderHistory(order);
                flow.saveConfirmedOrder(order);
                flow.clearCart();
                flow.clearPendingPayment();
            } else {
                let orders = [];
                try {
                    orders = JSON.parse(localStorage.getItem(ORDERS_KEY)) || [];
                } catch (error) {
                    orders = [];
                }
                orders.push(order);
                localStorage.setItem(ORDERS_KEY, JSON.stringify(orders));
                localStorage.removeItem(CART_KEY);
            }

            window.location.href = "index.php?page=order_confirmed_cash";
        });

        function restorePendingDraftToForm() {
            if (!flow) return;
            const pending = flow.getPendingPayment();
            if (!pending) return;

            if (pending.customer) {
                if (pending.customer.name) document.getElementById("customerName").value = pending.customer.name;
                if (pending.customer.email) document.getElementById("customerEmail").value = pending.customer.email;
                if (pending.customer.phone) document.getElementById("customerPhone").value = pending.customer.phone;
            }
            if (pending.address) {
                if (pending.address.street) document.getElementById("shippingAddress").value = pending.address.street;
                if (typeof pending.address.ward === "string" && pending.address.ward !== "") {
                    document.getElementById("shippingWard").value = pending.address.ward;
                }
                if (pending.address.district) document.getElementById("shippingDistrict").value = pending.address.district;
                if (pending.address.city) document.getElementById("shippingCity").value = pending.address.city;
            }
            if (typeof pending.note === "string" && pending.note !== "") {
                document.getElementById("orderNote").value = pending.note;
            }
            if (pending.delivery) {
                const delRadio = document.querySelector(`input[name="delivery"][value="${pending.delivery}"]`);
                if (delRadio) delRadio.checked = true;
            }
            if (pending.payment) {
                const payRadio = document.querySelector(`input[name="payment"][value="${pending.payment}"]`);
                if (payRadio) payRadio.checked = true;
            }
        }

        restorePendingDraftToForm();
        renderCheckout();
    })();
</script>
=======
>>>>>>> 4240b3e0acf5d301e83198e8ce562e03ec3e20ed
