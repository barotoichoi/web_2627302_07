
<?php
$cartPage = true;
?>

<div class="cart-page">
    <div class="cart-container">

        <!-- Breadcrumb -->
        <div class="cart-breadcrumb">
            <a href="index.php?page=products">CATALOG</a>
            <span>›</span>
            <strong>SHOPPING BAG</strong>
            <span>›</span>
            <span>FULFILLMENT</span>
        </div>

        <!-- Page heading -->
        <div class="cart-heading">
            <h1>Your Cart</h1>
            <span id="cartItemCount">0 Items</span>
        </div>

        <!-- Cart content -->
        <div class="cart-layout">

            <!-- Left: Cart items -->
            <section class="cart-items-card">
                <div class="cart-table-heading">
                    <span class="cart-product-heading">STATIONERY ITEM</span>
                    <span>UNIT PRICE</span>
                    <span>QUANTITY</span>
                    <span>SUBTOTAL</span>
                </div>

                <div id="cartItemsList"></div>

                <div class="cart-continue">
                    <a href="index.php?page=products">
                        <span>←</span> Continue Shopping
                    </a>
                </div>
            </section>

            <!-- Right: Order summary -->
            <aside class="cart-summary-card">
                <h2>Order Summary</h2>

                <div class="cart-summary-row">
                    <span>Subtotal</span>
                    <strong id="cartSubtotal">$0.00</strong>
                </div>

                <div class="cart-summary-row">
                    <span>Shipping</span>
                    <span class="cart-shipping-note">Calculated at checkout</span>
                </div>

                <div class="cart-summary-divider"></div>

                <div class="cart-total-row">
                    <span>Estimated Total</span>
                    <strong id="cartTotal">$0.00</strong>
                </div>

                <p class="cart-tax-note">
                    Taxes and shipping calculated at checkout.
                </p>

                <a href="index.php?page=checkout"
                   class="cart-checkout-btn"
                   id="cartCheckoutBtn">
                    Proceed to Checkout <span>→</span>
                </a>

                <div class="cart-payment-note">
                    <span>🔒</span>
                    Secure checkout
                </div>
            </aside>

        </div>
    </div>
</div>

<script>
(function () {
    const CART_KEY = "uniStationeryCart";

    const itemsContainer = document.getElementById("cartItemsList");
    const countElement = document.getElementById("cartItemCount");
    const subtotalElement = document.getElementById("cartSubtotal");
    const totalElement = document.getElementById("cartTotal");
    const checkoutButton = document.getElementById("cartCheckoutBtn");

    function getCart() {
        try {
            const cart = JSON.parse(localStorage.getItem(CART_KEY)) || [];
            return Array.isArray(cart) ? cart : [];
        } catch (error) {
            return [];
        }
    }

    function saveCart(cart) {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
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

    function renderCart() {
        const cart = getCart();

        const totalQuantity = cart.reduce(
            (sum, item) => sum + Math.max(1, Number(item.quantity) || 1),
            0
        );

        const subtotal = cart.reduce(
            (sum, item) => sum + Number(item.price || 0) * Math.max(1, Number(item.quantity) || 1),
            0
        );

        countElement.textContent =
            totalQuantity + (totalQuantity === 1 ? " Item" : " Items");

        subtotalElement.textContent = formatPrice(subtotal);
        totalElement.textContent = formatPrice(subtotal);

        checkoutButton.classList.toggle("cart-disabled", cart.length === 0);
        checkoutButton.setAttribute("aria-disabled", cart.length === 0 ? "true" : "false");

        if (cart.length === 0) {
            itemsContainer.innerHTML = `
                <div class="cart-empty">
                    <div class="cart-empty-icon">🛒</div>
                    <h3>Your cart is empty</h3>
                    <p>Looks like you haven't added anything to your bag yet.</p>
                    <a href="index.php?page=products">Explore Products</a>
                </div>
            `;
            return;
        }

        itemsContainer.innerHTML = cart.map((item, index) => {
            const quantity = Math.max(1, Number(item.quantity) || 1);
            const price = Number(item.price) || 0;
            const image = escapeHTML(item.image || "");
            const name = escapeHTML(item.name || "Stationery Product");
            const category = escapeHTML(item.category || "Stationery");

            return `
                <div class="cart-item" data-index="${index}">
                    <div class="cart-item-product">
                        <img
                            src="${image}"
                            alt="${name}"
                            class="cart-item-image"
                            onerror="this.src='https://placehold.co/120x120/f0f3ff/414751?text=Product'"
                        >

                        <div class="cart-item-info">
                            <span class="cart-item-category">${category}</span>
                            <h3>${name}</h3>
                        </div>
                    </div>

                    <div class="cart-item-price">
                        ${formatPrice(price)}
                    </div>

                    <div class="cart-quantity">
                        <button type="button" data-action="decrease" data-index="${index}">−</button>
                        <span>${quantity}</span>
                        <button type="button" data-action="increase" data-index="${index}">+</button>
                    </div>

                    <div class="cart-item-subtotal">
                        <strong>${formatPrice(price * quantity)}</strong>
                        <button
                            type="button"
                            class="cart-remove-btn"
                            data-action="remove"
                            data-index="${index}"
                            aria-label="Remove ${name}"
                            title="Remove product"
                        >×</button>
                    </div>
                </div>
            `;
        }).join("");
    }

    itemsContainer.addEventListener("click", function (event) {
        const button = event.target.closest("button[data-action]");
        if (!button) return;

        const index = Number(button.dataset.index);
        const action = button.dataset.action;
        const cart = getCart();

        if (!cart[index]) return;

        if (action === "increase") {
            cart[index].quantity = Number(cart[index].quantity || 1) + 1;
        }

        if (action === "decrease") {
            cart[index].quantity = Number(cart[index].quantity || 1) - 1;

            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
        }

        if (action === "remove") {
            cart.splice(index, 1);
        }

        saveCart(cart);
        renderCart();
    });

    checkoutButton.addEventListener("click", function (event) {
        if (getCart().length === 0) {
            event.preventDefault();
        }
    });

    // Cập nhật khi giỏ hàng thay đổi ở tab khác
    window.addEventListener("storage", function (event) {
        if (event.key === CART_KEY) renderCart();
    });

    renderCart();
})();
</script>
