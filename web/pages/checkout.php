
<div class="checkout-page">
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
                                       placeholder="Enter your full name"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="customerEmail">Email Address *</label>
                                <input type="email" id="customerEmail"
                                       name="customerEmail"
                                       placeholder="example@email.com"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="customerPhone">Phone Number *</label>
                                <input type="tel" id="customerPhone"
                                       name="customerPhone"
                                       placeholder="Enter your phone number"
                                       required>
                                <small class="checkout-error"></small>
                            </div>
                        </div>
                    </section>

                    <section class="checkout-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-step">02</span>
                            <div>
                                <h2>Shipping Address</h2>
                                <p>Where should we deliver your order?</p>
                            </div>
                        </div>

                        <div class="checkout-form-grid">
                            <div class="checkout-field checkout-full">
                                <label for="shippingAddress">Street Address *</label>
                                <input type="text" id="shippingAddress"
                                       name="shippingAddress"
                                       placeholder="House number, street name"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="shippingCity">City *</label>
                                <input type="text" id="shippingCity"
                                       name="shippingCity"
                                       placeholder="City"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

                            <div class="checkout-field">
                                <label for="shippingDistrict">District *</label>
                                <input type="text" id="shippingDistrict"
                                       name="shippingDistrict"
                                       placeholder="District"
                                       required>
                                <small class="checkout-error"></small>
                            </div>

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
                                    <small>3–5 business days</small>
                                </span>
                                <strong class="checkout-option-price">Free</strong>
                            </label>

                            <label class="checkout-option">
                                <input type="radio" name="delivery"
                                       value="express">
                                <span class="checkout-option-content">
                                    <strong>Express Delivery</strong>
                                    <small>1–2 business days</small>
                                </span>
                                <strong class="checkout-option-price">$5.00</strong>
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
                                <span class="checkout-payment-icon">💵</span>
                            </label>

                            <label class="checkout-option">
                                <input type="radio" name="payment"
                                       value="bank">
                                <span class="checkout-option-content">
                                    <strong>Bank Transfer</strong>
                                    <small>Transfer payment to our bank account</small>
                                </span>
                                <span class="checkout-payment-icon">🏦</span>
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
                        <strong id="checkoutSubtotal">$0.00</strong>
                    </div>

                    <div class="checkout-summary-row">
                        <span>Shipping</span>
                        <strong id="checkoutShipping">$0.00</strong>
                    </div>

                    <div class="checkout-summary-divider"></div>

                    <div class="checkout-grand-total">
                        <span>Total</span>
                        <strong id="checkoutTotal">$0.00</strong>
                    </div>

                    <button type="submit" id="placeOrderBtn"
                            class="checkout-place-order">
                        Place Order <span>→</span>
                    </button>

                    <p class="checkout-secure-note">
                        🔒 Your information is protected and secure.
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
            <a href="index.php?page=products">Continue Shopping</a>
        </div>

    </div>
</div>

<script>
(function () {
    const CART_KEY = "uniStationeryCart";
    const ORDERS_KEY = "uniStationeryOrders";

    const form = document.getElementById("checkoutForm");
    const itemsContainer = document.getElementById("checkoutItems");
    const subtotalElement = document.getElementById("checkoutSubtotal");
    const shippingElement = document.getElementById("checkoutShipping");
    const totalElement = document.getElementById("checkoutTotal");
    const successSection = document.getElementById("checkoutSuccess");
    const orderIdElement = document.getElementById("checkoutOrderId");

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
        return "$" + Number(price || 0).toFixed(2);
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

    function getShippingFee() {
        const selected = document.querySelector(
            'input[name="delivery"]:checked'
        );

        return selected && selected.value === "express" ? 5 : 0;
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

            form.querySelectorAll("input, textarea, button").forEach(el => {
                el.disabled = true;
            });

            currentSubtotal = 0;
            updateTotal();
            return;
        }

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
            ["shippingCity", "Please enter your city."],
            ["shippingDistrict", "Please enter your district."]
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

    form.addEventListener("submit", function (event) {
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

        const shippingFee = getShippingFee();
        const orderId = "US" + Date.now().toString().slice(-8);

        const order = {
            orderId: orderId,
            customer: {
                name: document.getElementById("customerName").value.trim(),
                email: document.getElementById("customerEmail").value.trim(),
                phone: document.getElementById("customerPhone").value.trim()
            },
            address: {
                street: document.getElementById("shippingAddress").value.trim(),
                city: document.getElementById("shippingCity").value.trim(),
                district: document.getElementById("shippingDistrict").value.trim()
            },
            note: document.getElementById("orderNote").value.trim(),
            delivery: document.querySelector('input[name="delivery"]:checked').value,
            payment: document.querySelector('input[name="payment"]:checked').value,
            items: cart,
            subtotal: currentSubtotal,
            shipping: shippingFee,
            total: currentSubtotal + shippingFee,
            status: "Pending",
            createdAt: new Date().toISOString()
        };

        let orders = [];

        try {
            orders = JSON.parse(localStorage.getItem(ORDERS_KEY)) || [];
        } catch (error) {
            orders = [];
        }

        orders.push(order);

        localStorage.setItem(ORDERS_KEY, JSON.stringify(orders));
        localStorage.removeItem(CART_KEY);

        form.hidden = true;
        successSection.hidden = false;
        orderIdElement.textContent = orderId;

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    });

    renderCheckout();
})();
</script>
