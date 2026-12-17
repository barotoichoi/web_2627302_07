(function () {
    const CART_KEY = "uniStationeryCart";
    const ORDERS_KEY = "uniStationeryOrders";

    const pageEl = document.getElementById("checkoutPage");
    const form = document.getElementById("checkoutForm");
    if (!pageEl || !form) return;

    const IS_LOGGED_IN = pageEl.dataset.loggedIn === "1";
    const flow = window.UniPaymentFlow;

    let savedAddresses = [];
    let userProfile = null;
    let ownedPromos = [];
    try {
        savedAddresses = JSON.parse(pageEl.dataset.addresses || "[]") || [];
        userProfile = JSON.parse(pageEl.dataset.profile || "null");
        ownedPromos = JSON.parse(pageEl.dataset.ownedPromos || "[]") || [];
    } catch {
        savedAddresses = [];
        userProfile = null;
        ownedPromos = [];
    }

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

    const promoInput = document.getElementById("promoCodeInput");
    const promoInputGroup = document.getElementById("promoInputGroup");
    const promoQuickList = document.getElementById("promoQuickList");
    const ownedPromoSelect = document.getElementById("ownedPromoSelect");
    const ownedPromoCountBadge = document.getElementById("ownedPromoCountBadge");
    const openRedeemFromCheckoutBtn = document.getElementById("openRedeemFromCheckout");
    const earnedPointsEl = document.getElementById("checkoutEarnedPoints");
    const applyPromoBtn = document.getElementById("applyPromoBtn");
    const removePromoBtn = document.getElementById("removePromoBtn");
    const promoFormRow = document.getElementById("promoFormRow");
    const promoAppliedBox = document.getElementById("promoAppliedBox");
    const promoAppliedCode = document.getElementById("promoAppliedCode");
    const promoAppliedName = document.getElementById("promoAppliedName");
    const promoMessage = document.getElementById("promoMessage");
    const discountRow = document.getElementById("checkoutDiscountRow");
    const discountElement = document.getElementById("checkoutDiscount");
    const discountCodeElement = document.getElementById("checkoutDiscountCode");

    let currentSubtotal = 0;
    let appliedPromo = null; // { promotion_code, promotion_name, discount_type, discount_value, max_discount, min_order_amount }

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

    function getDiscount() {
        if (!appliedPromo) return 0;
        if (flow && typeof flow.calculatePromoDiscount === "function") {
            return flow.calculatePromoDiscount(appliedPromo, currentSubtotal);
        }
        return 0;
    }

    function showPromoMessage(type, message) {
        if (!promoMessage) return;
        if (!message) {
            promoMessage.hidden = true;
            promoMessage.textContent = "";
            return;
        }
        promoMessage.hidden = false;
        promoMessage.className = "checkout-promo-message " + type;
        promoMessage.textContent = message;
    }

    function renderPromoState() {
        if (!promoFormRow || !promoAppliedBox) return;
        if (appliedPromo) {
            promoFormRow.hidden = true;
            promoAppliedBox.hidden = false;
            promoAppliedCode.textContent = appliedPromo.promotion_code;
            const typeText = appliedPromo.discount_type === "percent"
                ? `Giảm ${Number(appliedPromo.discount_value)}%` +
                    (appliedPromo.max_discount ? ` (tối đa ${formatPrice(appliedPromo.max_discount)})` : "")
                : `Giảm ${formatPrice(appliedPromo.discount_value)}`;
            promoAppliedName.textContent = (appliedPromo.promotion_name ? appliedPromo.promotion_name + " • " : "") + typeText;
        } else {
            promoFormRow.hidden = false;
            promoAppliedBox.hidden = true;
        }
    }

    function renderOwnedPromosDropdown(selectedCustomerPromoId = 0) {
        if (!ownedPromoSelect) return;

        if (ownedPromoCountBadge) {
            ownedPromoCountBadge.textContent = `(${ownedPromos.length})`;
        }

        if (!Array.isArray(ownedPromos) || ownedPromos.length === 0) {
            ownedPromoSelect.innerHTML = `<option value="">-- Bạn chưa sở hữu mã nào (Bấm Đổi điểm để nhận mã) --</option>`;
            return;
        }

        const optionsHtml = ownedPromos.map(op => {
            const cpId = Number(op.customer_promotion_id);
            const isPercent = String(op.discount_type) === "percent";
            const discText = isPercent
                ? `Giảm ${Number(op.discount_value)}%` + (op.max_discount ? ` (tối đa ${formatPrice(op.max_discount)})` : "")
                : `Giảm ${formatPrice(op.discount_value)}`;
            const minText = Number(op.min_order_amount) > 0
                ? ` • Đơn từ ${formatPrice(op.min_order_amount)}`
                : "";
            const label = `[${op.promotion_code}] ${discText}${minText}`;

            return `<option value="${cpId}" data-promo-code="${escapeHTML(op.promotion_code)}" ${cpId === Number(selectedCustomerPromoId) ? "selected" : ""}>${escapeHTML(label)}</option>`;
        }).join("");

        ownedPromoSelect.innerHTML =
            `<option value="">-- Chọn promotion đang sở hữu (${ownedPromos.length} mã) --</option>` + optionsHtml;
    }

    if (ownedPromoSelect) {
        renderOwnedPromosDropdown();

        ownedPromoSelect.addEventListener("change", async () => {
            const chosenCpId = Number(ownedPromoSelect.value || 0);
            if (chosenCpId <= 0) {
                return;
            }
            const selectedOpt = ownedPromoSelect.options[ownedPromoSelect.selectedIndex];
            const code = selectedOpt?.dataset?.promoCode || "";
            if (!code) return;

            const ok = await applyPromoCode(code, false, chosenCpId);
            if (!ok) {
                ownedPromoSelect.value = "";
            }
        });
    }

    if (openRedeemFromCheckoutBtn) {
        openRedeemFromCheckoutBtn.addEventListener("click", () => {
            if (typeof window.openUniProfileModal === "function") {
                window.openUniProfileModal("redeem");
            }
        });
    }

    window.addEventListener("uniPromotionsUpdated", event => {
        const detail = event.detail || {};
        if (Array.isArray(detail.owned_promotions)) {
            ownedPromos = detail.owned_promotions;
            const currentCpId = appliedPromo ? Number(appliedPromo.customer_promotion_id || 0) : 0;
            renderOwnedPromosDropdown(currentCpId);
        }
    });

    function clearPromo(message, type = "error") {
        appliedPromo = null;
        if (ownedPromoSelect) {
            ownedPromoSelect.value = "";
        }
        renderPromoState();
        showPromoMessage(type, message || "");
        updateTotal();
    }

    async function applyPromoCode(rawCode, silent = false, preferredCustomerPromoId = 0) {
        const code = String(rawCode || "").replace(/\s+/g, "").toUpperCase();
        if (!code) {
            if (!silent) {
                showPromoMessage("error", "Vui lòng nhập hoặc chọn mã khuyến mãi.");
                promoInput && promoInput.focus();
            }
            return false;
        }
        if (currentSubtotal <= 0) {
            if (!silent) showPromoMessage("error", "Giỏ hàng đang trống.");
            return false;
        }

        if (applyPromoBtn) applyPromoBtn.disabled = true;
        if (promoInput) promoInput.classList.remove("checkout-invalid");
        if (promoInputGroup) promoInputGroup.classList.remove("is-invalid");

        try {
            const url = "api/promotions.php?action=validate"
                + "&code=" + encodeURIComponent(code)
                + "&subtotal=" + encodeURIComponent(currentSubtotal);
            const res = await fetch(url, { headers: { "Accept": "application/json" } });
            const data = await res.json();

            if (!res.ok || !data.success || !data.promotion) {
                appliedPromo = null;
                if (ownedPromoSelect) ownedPromoSelect.value = "";
                renderPromoState();
                if (!silent) {
                    showPromoMessage("error", data.message || "Mã khuyến mãi không hợp lệ hoặc không còn active.");
                    if (promoInput) promoInput.classList.add("checkout-invalid");
                    if (promoInputGroup) promoInputGroup.classList.add("is-invalid");
                } else {
                    showPromoMessage("error", data.message ? `Mã ${code}: ${data.message}` : "");
                }
                updateTotal();
                return false;
            }

            let matchedCpId = Number(preferredCustomerPromoId || 0);
            if (matchedCpId <= 0 && Array.isArray(ownedPromos)) {
                const matchedOwned = ownedPromos.find(op =>
                    String(op.promotion_code || "").toUpperCase() === String(data.promotion.promotion_code || "").toUpperCase()
                );
                if (matchedOwned) {
                    matchedCpId = Number(matchedOwned.customer_promotion_id || 0);
                }
            }

            appliedPromo = {
                ...data.promotion,
                customer_promotion_id: matchedCpId
            };
            renderPromoState();
            showPromoMessage("success", `${data.message} Bạn được giảm ${formatPrice(data.discount)}.`);
            if (promoInput) promoInput.value = "";
            if (ownedPromoSelect) {
                ownedPromoSelect.value = matchedCpId > 0 ? String(matchedCpId) : "";
            }
            updateTotal();
            return true;
        } catch (err) {
            if (!silent) showPromoMessage("error", "Không thể kiểm tra mã khuyến mãi. Vui lòng thử lại.");
            return false;
        } finally {
            if (applyPromoBtn) applyPromoBtn.disabled = false;
        }
    }

    if (applyPromoBtn) {
        applyPromoBtn.addEventListener("click", () =>
            applyPromoCode(promoInput ? promoInput.value : "")
        );
    }

    if (promoInput) {
        // Nhấn Enter trong ô mã -> áp dụng mã thay vì submit form đặt hàng
        promoInput.addEventListener("keydown", event => {
            if (event.key === "Enter") {
                event.preventDefault();
                applyPromoCode(promoInput.value);
            }
        });
        promoInput.addEventListener("input", () => {
            promoInput.classList.remove("checkout-invalid");
            if (promoInputGroup) promoInputGroup.classList.remove("is-invalid");
        });
    }

    if (promoQuickList) {
        promoQuickList.addEventListener("click", event => {
            const chip = event.target.closest("[data-promo-code]");
            if (!chip) return;
            const code = chip.dataset.promoCode || "";
            if (promoInput) promoInput.value = code;
            applyPromoCode(code);
        });
    }

    if (removePromoBtn) {
        removePromoBtn.addEventListener("click", () => clearPromo("Đã gỡ mã khuyến mãi.", "success"));
    }

    function updateTotal() {
        const shipping = getShippingFee();

        // Nếu giỏ hàng thay đổi khiến đơn không còn đủ điều kiện tối thiểu -> tự gỡ mã
        if (appliedPromo && currentSubtotal < (Number(appliedPromo.min_order_amount) || 0)) {
            const minText = formatPrice(appliedPromo.min_order_amount);
            appliedPromo = null;
            renderPromoState();
            showPromoMessage("error", `Đơn hàng cần tối thiểu ${minText} để dùng mã này. Mã đã được gỡ.`);
        }

        const discount = getDiscount();

        shippingElement.textContent = formatPrice(shipping);

        if (discountRow) {
            discountRow.hidden = discount <= 0;
            if (discountElement) discountElement.textContent = "-" + formatPrice(discount);
            if (discountCodeElement) {
                discountCodeElement.textContent = appliedPromo ? appliedPromo.promotion_code : "";
            }
        }

        const finalGrandTotal = Math.max(0, currentSubtotal + shipping - discount);
        totalElement.textContent = formatPrice(finalGrandTotal);

        if (earnedPointsEl) {
            const earnedRow = document.getElementById("checkoutEarnedPointsRow");
            if (appliedPromo && discount > 0) {
                earnedPointsEl.textContent = "0 pts (đã dùng mã)";
                if (earnedRow) earnedRow.classList.add("is-muted");
            } else {
                const pts = Math.max(0, Math.floor(finalGrandTotal / 1000));
                earnedPointsEl.textContent = `+${pts} pts`;
                if (earnedRow) earnedRow.classList.remove("is-muted");
            }
        }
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
            subtotalElement.textContent = formatPrice(0);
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
        const discountAmount = getDiscount();
        const promoForOrder = discountAmount > 0 ? appliedPromo : null;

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
                promotion: promoForOrder,
                promotionCode: promoForOrder ? promoForOrder.promotion_code : "",
                customerPromotionId: promoForOrder ? Number(promoForOrder.customer_promotion_id || 0) : 0,
                subtotal: currentSubtotal,
                shipping: shippingFee,
                discount: discountAmount,
                total: Math.max(0, currentSubtotal + shippingFee - discountAmount),
                createdAt: new Date().toISOString()
            };
            if (flow) {
                flow.savePendingPayment(pendingDraft);
            }
            window.location.href = "index.php?page=payment_qr";
            return;
        }

        // Nhánh 2: Cash on Delivery (COD) -> tạo đơn trong DB (cả đã đăng nhập và khách vãng lai), xóa giỏ hàng, chuyển sang Cash Order Confirmed
        let finalDiscount = discountAmount;
        let finalTotal = Math.max(0, currentSubtotal + shippingFee - discountAmount);
        try {
            const draftForServer = {
                orderNumber: orderNumber,
                customer: customerData,
                address: addressData,
                note: noteVal,
                delivery: deliveryVal,
                promotionCode: promoForOrder ? promoForOrder.promotion_code : "",
                customerPromotionId: promoForOrder ? Number(promoForOrder.customer_promotion_id || 0) : 0,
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
                        promotion_code: promoForOrder ? promoForOrder.promotion_code : "",
                        customer_promotion_id: promoForOrder ? Number(promoForOrder.customer_promotion_id || 0) : 0,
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
            if (apiResult && typeof apiResult.discount_amount !== "undefined") {
                finalDiscount = Number(apiResult.discount_amount) || 0;
            }
            if (apiResult && typeof apiResult.total_amount !== "undefined") {
                finalTotal = Number(apiResult.total_amount) || 0;
            }
        } catch (err) {
            alert(err.message);
            // Mã khuyến mãi không còn hợp lệ (hết lượt / hết hạn...) -> gỡ mã để khách kiểm tra lại tổng tiền
            if (promoForOrder && /khuyến mãi|mã này/i.test(err.message || "")) {
                clearPromo(err.message);
            }
            placeOrderBtn.disabled = false;
            return;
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
            promotion: promoForOrder,
            promotionCode: promoForOrder ? promoForOrder.promotion_code : "",
            subtotal: currentSubtotal,
            shipping: shippingFee,
            discount: finalDiscount,
            total: finalTotal,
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

    // Khôi phục mã khuyến mãi đã áp dụng trước đó (ví dụ quay lại từ trang QR) và kiểm tra lại với server
    (function restorePendingPromo() {
        const pending = flow ? flow.getPendingPayment() : null;
        const code = pending && (pending.promotionCode || (pending.promotion && pending.promotion.promotion_code));
        if (code) {
            applyPromoCode(code, true);
        }
    })();

    // Giỏ hàng vừa được đồng bộ từ SQL -> vẽ lại Order Summary
    window.addEventListener("uniCartSynced", renderCheckout);
    window.addEventListener("storage", event => {
        if (event.key === CART_KEY) renderCheckout();
    });
})();
