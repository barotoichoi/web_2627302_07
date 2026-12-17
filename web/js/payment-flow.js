(function (globalScope) {
    "use strict";

    const CART_KEY = "uniStationeryCart";
    const ORDERS_KEY = "uniStationeryOrders";
    const PENDING_PAYMENT_KEY = "uniStationeryPendingPayment";
    const CONFIRMED_ORDER_KEY = "uniStationeryConfirmedOrder";

    function getStorage() {
        try {
            if (typeof globalScope !== "undefined" && globalScope.localStorage) {
                return globalScope.localStorage;
            }
            if (typeof localStorage !== "undefined") {
                return localStorage;
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function readJSON(key, fallback) {
        const storage = getStorage();
        if (!storage) return fallback;
        try {
            const raw = storage.getItem(key);
            if (!raw) return fallback;
            const parsed = JSON.parse(raw);
            return parsed ?? fallback;
        } catch (err) {
            return fallback;
        }
    }

    function writeJSON(key, value) {
        const storage = getStorage();
        if (!storage) return;
        try {
            storage.setItem(key, JSON.stringify(value));
        } catch (err) {
            // Ignore storage quota / private mode errors
        }
    }

    function removeKey(key) {
        const storage = getStorage();
        if (!storage) return;
        try {
            storage.removeItem(key);
        } catch (err) {
            // Ignore storage errors
        }
    }

    function formatVND(value) {
        const num = Math.round(Number(value || 0));
        return num.toLocaleString("en-US") + " VNĐ";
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

    function generateOrderNumber() {
        const year = new Date().getFullYear();
        const suffix = Math.floor(1000 + Math.random() * 9000);
        return "UNI-" + year + "-" + suffix;
    }

    function formatOrderCode(orderNumber) {
        const fallback = "UNI-" + new Date().getFullYear() + "-0000";
        const cleaned = String(orderNumber || "").trim().replace(/^#+/, "");
        return "#" + (cleaned || fallback);
    }

    function getCart() {
        const cart = readJSON(CART_KEY, []);
        return Array.isArray(cart) ? cart : [];
    }

    function clearCart() {
        removeKey(CART_KEY);
        if (typeof window !== "undefined" && window.UniCartSync && typeof window.UniCartSync.clearServerOnly === "function") {
            window.UniCartSync.clearServerOnly();
        }
    }

    function getPendingPayment() {
        const draft = readJSON(PENDING_PAYMENT_KEY, null);
        return draft && typeof draft === "object" ? draft : null;
    }

    function savePendingPayment(draft) {
        if (!draft || typeof draft !== "object") return;
        writeJSON(PENDING_PAYMENT_KEY, draft);
    }

    function clearPendingPayment() {
        removeKey(PENDING_PAYMENT_KEY);
    }

    function getOrderHistory() {
        const orders = readJSON(ORDERS_KEY, []);
        return Array.isArray(orders) ? orders : [];
    }

    function appendOrderHistory(order) {
        if (!order || typeof order !== "object") return;
        const orders = getOrderHistory();
        orders.push(order);
        writeJSON(ORDERS_KEY, orders);
    }

    function saveConfirmedOrder(order) {
        if (!order || typeof order !== "object") return;
        writeJSON(CONFIRMED_ORDER_KEY, order);
    }

    function getConfirmedOrder(preferredPayment) {
        const confirmed = readJSON(CONFIRMED_ORDER_KEY, null);
        if (confirmed && typeof confirmed === "object" && Array.isArray(confirmed.items) && confirmed.items.length > 0) {
            if (!preferredPayment || confirmed.payment === preferredPayment) {
                return confirmed;
            }
        }

        const history = getOrderHistory();
        if (preferredPayment) {
            for (let i = history.length - 1; i >= 0; i--) {
                if (history[i] && history[i].payment === preferredPayment) {
                    return history[i];
                }
            }
        }

        if (confirmed && typeof confirmed === "object") {
            return confirmed;
        }

        return history.length > 0 ? history[history.length - 1] : null;
    }

    function calculateTotals(items, delivery, promotion) {
        const list = Array.isArray(items) ? items : [];
        const subtotal = list.reduce(function (sum, item) {
            const price = Math.max(0, Number(item && item.price) || 0);
            const qty = Math.max(1, Number(item && item.quantity) || 1);
            return sum + price * qty;
        }, 0);
        const shipping = delivery === "express" ? 50000 : 0;
        const discount = calculatePromoDiscount(promotion, subtotal);
        return {
            subtotal: subtotal,
            shipping: shipping,
            discount: discount,
            total: Math.max(0, subtotal + shipping - discount)
        };
    }

    /**
     * Tính số tiền giảm (phía client, chỉ để hiển thị) theo cùng quy tắc với server.
     * Server luôn kiểm tra lại khi tạo đơn.
     */
    function calculatePromoDiscount(promotion, subtotal) {
        if (!promotion || typeof promotion !== "object" || !promotion.promotion_code) return 0;
        const sub = Math.max(0, Number(subtotal) || 0);
        if (sub < (Number(promotion.min_order_amount) || 0)) return 0;

        const value = Number(promotion.discount_value) || 0;
        let discount;
        if (promotion.discount_type === "percent") {
            discount = sub * value / 100;
            const maxDiscount = Number(promotion.max_discount);
            if (promotion.max_discount !== null && promotion.max_discount !== undefined && maxDiscount > 0) {
                discount = Math.min(discount, maxDiscount);
            }
        } else {
            discount = value;
        }
        return Math.round(Math.max(0, Math.min(discount, sub)) * 100) / 100;
    }

    function getEffectivePendingOrder() {
        const pending = getPendingPayment();
        const cart = getCart();

        if (cart.length > 0) {
            const delivery = pending && pending.delivery === "express" ? "express" : "standard";
            const promotion = (pending && pending.promotion) || null;
            const totals = calculateTotals(cart, delivery, promotion);
            const merged = {
                orderNumber: (pending && (pending.orderNumber || pending.orderId || pending.id)) || generateOrderNumber(),
                customer: (pending && pending.customer) || { name: "", email: "", phone: "" },
                address: (pending && pending.address) || { street: "", ward: "", district: "", city: "" },
                note: (pending && pending.note) || "",
                delivery: delivery,
                payment: "bank",
                items: cart,
                promotion: totals.discount > 0 ? promotion : null,
                promotionCode: totals.discount > 0 && promotion ? promotion.promotion_code : "",
                customerPromotionId: totals.discount > 0 ? Number((pending && pending.customerPromotionId) || (promotion && promotion.customer_promotion_id) || 0) : 0,
                subtotal: totals.subtotal,
                shipping: totals.shipping,
                discount: totals.discount,
                total: totals.total,
                createdAt: (pending && pending.createdAt) || new Date().toISOString()
            };
            savePendingPayment(merged);
            return merged;
        }

        if (pending && Array.isArray(pending.items) && pending.items.length > 0) {
            return pending;
        }

        return null;
    }

    function getShippingLabel(delivery) {
        return delivery === "express" ? "Shipping (Express)" : "Shipping (Standard)";
    }

    function getDeliveryBannerText(delivery) {
        if (delivery === "express") {
            return "Express Delivery — our courier will contact you by phone before arrival within 1–8 hours.";
        }
        return "Standard Delivery — our courier will contact you by phone before arrival within the next 1–2 days.";
    }

    function renderOrderSummary(orderData, elementIds) {
        if (typeof document === "undefined") return;

        const ids = Object.assign({
            items: "paymentSummaryItems",
            subtotal: "paymentSummarySubtotal",
            shippingLabel: "paymentSummaryShippingLabel",
            shipping: "paymentSummaryShipping",
            total: "paymentSummaryTotal",
            discountRow: "paymentSummaryDiscountRow",
            discount: "paymentSummaryDiscount",
            discountCode: "paymentSummaryDiscountCode"
        }, elementIds || {});

        const itemsEl = document.getElementById(ids.items);
        const subtotalEl = document.getElementById(ids.subtotal);
        const shippingLabelEl = document.getElementById(ids.shippingLabel);
        const shippingEl = document.getElementById(ids.shipping);
        const totalEl = document.getElementById(ids.total);
        const discountRowEl = document.getElementById(ids.discountRow);
        const discountEl = document.getElementById(ids.discount);
        const discountCodeEl = document.getElementById(ids.discountCode);

        if (!itemsEl) return;
        if (discountRowEl) discountRowEl.hidden = true;

        const items = orderData && Array.isArray(orderData.items) ? orderData.items : [];
        const delivery = orderData && orderData.delivery === "express" ? "express" : "standard";

        if (items.length === 0) {
            itemsEl.innerHTML =
                '<div class="summary-empty-state">' +
                    "<p>No items in your current order summary.</p>" +
                    '<a href="index.php?page=products">Browse Products</a>' +
                "</div>";
            if (subtotalEl) subtotalEl.textContent = formatVND(0);
            if (shippingLabelEl) shippingLabelEl.textContent = getShippingLabel(delivery);
            if (shippingEl) shippingEl.textContent = formatVND(0);
            if (totalEl) totalEl.textContent = formatVND(0);
            return;
        }

        const calculated = calculateTotals(items, delivery, orderData.promotion || null);
        const subtotal = typeof orderData.subtotal === "number" ? orderData.subtotal : calculated.subtotal;
        const shipping = typeof orderData.shipping === "number" ? orderData.shipping : calculated.shipping;
        const discount = typeof orderData.discount === "number" ? orderData.discount : calculated.discount;
        const total = typeof orderData.total === "number" ? orderData.total : Math.max(0, subtotal + shipping - discount);

        if (discountRowEl && discount > 0) {
            discountRowEl.hidden = false;
            if (discountEl) discountEl.textContent = "-" + formatVND(discount);
            if (discountCodeEl) {
                const code = orderData.promotionCode || (orderData.promotion && orderData.promotion.promotion_code) || "";
                discountCodeEl.textContent = code ? "(" + code + ")" : "";
            }
        }

        itemsEl.innerHTML = items.map(function (item) {
            const name = escapeHTML((item && item.name) || "Stationery Product");
            const meta = escapeHTML((item && (item.variant || item.category)) || "Stationery");
            const qty = Math.max(1, Number(item && item.quantity) || 1);
            const price = Math.max(0, Number(item && item.price) || 0);
            const lineTotal = price * qty;

            return (
                '<div class="summary-item-row">' +
                    '<div class="summary-item-info">' +
                        "<strong>" + name + "</strong>" +
                        "<small>" + meta + " &middot; &times; " + qty + "</small>" +
                    "</div>" +
                    '<strong class="summary-item-price">' + formatVND(lineTotal) + "</strong>" +
                "</div>"
            );
        }).join("");

        if (subtotalEl) subtotalEl.textContent = formatVND(subtotal);
        if (shippingLabelEl) shippingLabelEl.textContent = getShippingLabel(delivery);
        if (shippingEl) shippingEl.textContent = formatVND(shipping);
        if (totalEl) totalEl.textContent = formatVND(total);
    }

    async function submitOrderToServer(orderDraft, paymentMethod, paymentStatus) {
        const customer = (orderDraft && orderDraft.customer) || {};
        const address = (orderDraft && orderDraft.address) || {};
        const items = (orderDraft && Array.isArray(orderDraft.items)) ? orderDraft.items : [];

        const response = await fetch("api/orders.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                order_number: (orderDraft && (orderDraft.orderNumber || orderDraft.orderId || orderDraft.id)) || "",
                shipping_phone: customer.phone || "",
                shipping_address: address.street || "",
                shipping_ward: address.ward || "",
                shipping_district: address.district || "",
                shipping_city: address.city || "",
                order_note: (orderDraft && orderDraft.note) || "",
                delivery_method: (orderDraft && orderDraft.delivery) === "express" ? "express" : "standard",
                payment_method: paymentMethod,
                payment_status: paymentStatus,
                promotion_code: (orderDraft && (orderDraft.promotionCode || (orderDraft.promotion && orderDraft.promotion.promotion_code))) || "",
                customer_promotion_id: Number((orderDraft && (orderDraft.customerPromotionId || (orderDraft.promotion && orderDraft.promotion.customer_promotion_id))) || 0),
                items: items
            })
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || "Không thể tạo đơn hàng.");
        }

        if (typeof document !== "undefined") {
            const headerOrderBadge = document.getElementById("headerActiveOrderCount");
            if (headerOrderBadge && typeof result.active_count !== "undefined") {
                headerOrderBadge.textContent = Number(result.active_count);
            }
            if (typeof CustomEvent !== "undefined") {
                window.dispatchEvent(new CustomEvent("uniOrdersUpdated"));
            }
        }

        return result;
    }

    const api = {
        CART_KEY: CART_KEY,
        ORDERS_KEY: ORDERS_KEY,
        PENDING_PAYMENT_KEY: PENDING_PAYMENT_KEY,
        CONFIRMED_ORDER_KEY: CONFIRMED_ORDER_KEY,
        formatVND: formatVND,
        escapeHTML: escapeHTML,
        generateOrderNumber: generateOrderNumber,
        formatOrderCode: formatOrderCode,
        getCart: getCart,
        clearCart: clearCart,
        getPendingPayment: getPendingPayment,
        savePendingPayment: savePendingPayment,
        clearPendingPayment: clearPendingPayment,
        getOrderHistory: getOrderHistory,
        appendOrderHistory: appendOrderHistory,
        saveConfirmedOrder: saveConfirmedOrder,
        getConfirmedOrder: getConfirmedOrder,
        calculateTotals: calculateTotals,
        calculatePromoDiscount: calculatePromoDiscount,
        getEffectivePendingOrder: getEffectivePendingOrder,
        getShippingLabel: getShippingLabel,
        getDeliveryBannerText: getDeliveryBannerText,
        renderOrderSummary: renderOrderSummary,
        submitOrderToServer: submitOrderToServer
    };

    if (typeof window !== "undefined") {
        window.UniPaymentFlow = api;
    }
    if (typeof module !== "undefined" && module.exports) {
        module.exports = api;
    }
})(typeof window !== "undefined" ? window : globalThis);
