(function () {
    const CART_KEY = "uniStationeryCart";
    const CART_OWNER_KEY = "uniStationeryCartOwner";
    const CART_API_URL = "api/cart.php";

    const bodyEl = document.body;
    const currentUserId = Number(bodyEl?.dataset?.cartUserId || 0);

    function readLocalCart() {
        try {
            const parsed = JSON.parse(localStorage.getItem(CART_KEY) || "[]");
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function readServerBootstrapCart() {
        try {
            const parsed = JSON.parse(bodyEl?.dataset?.serverCart || "[]");
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function writeLocalCart(items) {
        const list = Array.isArray(items) ? items : [];
        localStorage.setItem(CART_KEY, JSON.stringify(list));
    }

    async function syncServer(items) {
        if (currentUserId <= 0) return null;
        try {
            const res = await fetch(CART_API_URL, {
                method: "PUT",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "sync",
                    items: Array.isArray(items) ? items : []
                })
            });
            const data = await res.json();
            return data && data.success ? data : null;
        } catch (err) {
            console.error("Cart sync error:", err);
            return null;
        }
    }

    async function clearServerOnly() {
        if (currentUserId <= 0) return;
        try {
            await fetch(CART_API_URL, { method: "DELETE" });
        } catch (err) {
            console.error("Cart clear error:", err);
        }
    }

    // Khởi tạo & đồng bộ giỏ hàng theo phiên đăng nhập ngay khi tải trang
    (function bootstrapCartForSession() {
        const prevOwner = localStorage.getItem(CART_OWNER_KEY) || "guest";

        if (currentUserId > 0) {
            const targetOwner = "user:" + currentUserId;
            const serverCart = readServerBootstrapCart();
            const localCart = readLocalCart();

            // Khách vãng lai đã bỏ hàng vào giỏ rồi vừa đăng nhập -> gộp giỏ tạm vào SQL
            if (prevOwner === "guest" && localCart.length > 0) {
                const mergedMap = new Map();

                serverCart.forEach(item => {
                    const id = Number(item.id);
                    if (id > 0) {
                        mergedMap.set(id, { ...item, id, quantity: Math.max(1, Number(item.quantity) || 1) });
                    }
                });

                localCart.forEach(item => {
                    const id = Number(item.id);
                    if (id <= 0) return;
                    const qty = Math.max(1, Number(item.quantity) || 1);
                    if (mergedMap.has(id)) {
                        mergedMap.get(id).quantity += qty;
                    } else {
                        mergedMap.set(id, {
                            id,
                            name: item.name || "Stationery Product",
                            category: item.category || "Stationery",
                            price: Number(item.price || 0),
                            image: item.image || "",
                            quantity: qty
                        });
                    }
                });

                writeLocalCart([...mergedMap.values()]);
                localStorage.setItem(CART_OWNER_KEY, targetOwner);

                fetch(CART_API_URL, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "merge",
                        items: localCart
                    })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.success && Array.isArray(data.items)) {
                            writeLocalCart(data.items);
                            window.dispatchEvent(new CustomEvent("uniCartSynced", { detail: { items: data.items } }));
                        }
                    })
                    .catch(err => console.error("Cart merge error:", err));
            } else {
                // Đã đăng nhập sẵn hoặc đổi tài khoản -> lấy dữ liệu chuẩn từ SQL làm nguồn chính
                writeLocalCart(serverCart);
                localStorage.setItem(CART_OWNER_KEY, targetOwner);
            }
        } else {
            // Vừa đăng xuất khỏi tài khoản customer -> xóa cache localStorage của user cũ (dữ liệu đã nằm an toàn trong SQL)
            if (prevOwner.startsWith("user:")) {
                localStorage.removeItem(CART_KEY);
            }
            localStorage.setItem(CART_OWNER_KEY, "guest");
        }
    })();

    function saveAndSyncCart(items) {
        const normalized = Array.isArray(items) ? items : [];
        writeLocalCart(normalized);
        if (currentUserId > 0) {
            syncServer(normalized);
        }
    }

    function addProductToCart(product, quantity = 1) {
        if (!product || !product.id) return;
        const cart = readLocalCart();
        const pid = Number(product.id);
        const addQty = Math.max(1, Number(quantity) || 1);

        const existing = cart.find(item => Number(item.id) === pid);
        if (existing) {
            existing.quantity = Math.max(1, Number(existing.quantity) || 1) + addQty;
        } else {
            cart.push({
                id: pid,
                name: product.name || "Stationery Product",
                category: product.category || "Stationery",
                price: Number(product.price || 0),
                image: product.image || "",
                quantity: addQty
            });
        }

        saveAndSyncCart(cart);
    }

    window.UniCartSync = {
        isCustomerLoggedIn: () => currentUserId > 0,
        getCart: readLocalCart,
        saveAndSyncCart,
        syncServer,
        addProductToCart,
        clearServerOnly
    };
})();

// Hàm thêm nhanh sản phẩm vào giỏ từ trang Home
function addToCart(price, buttonEl) {
    if (buttonEl && buttonEl.dataset && buttonEl.dataset.productId && window.UniCartSync) {
        window.UniCartSync.addProductToCart({
            id: Number(buttonEl.dataset.productId),
            name: buttonEl.dataset.name || "Stationery Product",
            category: buttonEl.dataset.category || "Stationery",
            price: Number(buttonEl.dataset.price ?? price ?? 0),
            image: buttonEl.dataset.image || ""
        }, 1);
    }

    const cart = window.UniCartSync ? window.UniCartSync.getCart() : [];
    const totalCount = cart.reduce((s, it) => s + Math.max(1, Number(it.quantity) || 1), 0);
    const totalAmount = cart.reduce((s, it) => s + Number(it.price || 0) * Math.max(1, Number(it.quantity) || 1), 0);

    const countEl = document.getElementById("cartCount");
    if (countEl) {
        countEl.innerText = totalCount;
    }

    const totalEl = document.getElementById("cartTotal");
    if (totalEl) {
        totalEl.innerText = totalAmount.toFixed(2);
    }

    alert("Product added to cart!");
}
