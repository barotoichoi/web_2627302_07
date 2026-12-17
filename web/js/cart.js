(function () {
    const CART_KEY = "uniStationeryCart";

    const itemsContainer = document.getElementById("cartItemsList");
    const countElement = document.getElementById("cartItemCount");
    const subtotalElement = document.getElementById("cartSubtotal");
    const totalElement = document.getElementById("cartTotal");
    const checkoutButton = document.getElementById("cartCheckoutBtn");

    if (!itemsContainer || !checkoutButton) return;

    function getCart() {
        try {
            const cart = JSON.parse(localStorage.getItem(CART_KEY)) || [];
            return Array.isArray(cart) ? cart : [];
        } catch (error) {
            return [];
        }
    }

    function saveCart(cart) {
        if (window.UniCartSync && typeof window.UniCartSync.saveAndSyncCart === "function") {
            window.UniCartSync.saveAndSyncCart(cart);
        } else {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
        }
    }

    function formatPrice(price) {
        return Number(price || 0).toFixed(2);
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

    // Cập nhật khi giỏ hàng thay đổi ở tab khác hoặc vừa gộp từ SQL
    window.addEventListener("storage", function (event) {
        if (event.key === CART_KEY) renderCart();
    });
    window.addEventListener("uniCartSynced", function () {
        renderCart();
    });

    renderCart();
})();
