(function () {
    const CART_KEY = "uniStationeryCart";
    const CART_OWNER_KEY = "uniStationeryCartOwner";
    const CART_DIRTY_KEY = "uniStationeryCartDirty";
    const CART_API_URL = "api/cart.php";

    const bodyEl = document.body;
    const currentUserId = Number(bodyEl?.dataset?.cartUserId || 0);
    let syncSeq = 0;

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

    function notifyCartSynced(items) {
        window.dispatchEvent(new CustomEvent("uniCartSynced", { detail: { items: items } }));
    }

    // Lấy giỏ hàng mới nhất từ SQL và ghi đè cache localStorage
    async function fetchServerCart() {
        if (currentUserId <= 0) return null;
        try {
            const res = await fetch(CART_API_URL, {
                method: "GET",
                cache: "no-store",
                headers: { "Accept": "application/json" }
            });
            const data = await res.json();
            if (data && data.success && data.logged_in && Array.isArray(data.items)) {
                // Không ghi đè nếu đang có thay đổi chưa kịp đẩy lên server
                if (localStorage.getItem(CART_DIRTY_KEY) === "1") return null;
                writeLocalCart(data.items);
                notifyCartSynced(data.items);
                return data.items;
            }
        } catch (err) {
            console.error("Cart fetch error:", err);
        }
        return null;
    }

    async function syncServer(items) {
        if (currentUserId <= 0) return null;
        localStorage.setItem(CART_DIRTY_KEY, "1");
        const requestSeq = ++syncSeq;
        try {
            const res = await fetch(CART_API_URL, {
                method: "PUT",
                keepalive: true, // vẫn gửi xong dù người dùng chuyển trang ngay (vd: bấm Checkout)
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "sync",
                    items: Array.isArray(items) ? items : []
                })
            });
            const data = await res.json();
            if (data && data.success) {
                // Chỉ đánh dấu "đã lưu" khi đây là lần đồng bộ mới nhất
                if (requestSeq === syncSeq) localStorage.removeItem(CART_DIRTY_KEY);
                return data;
            }
            return null;
        } catch (err) {
            console.error("Cart sync error:", err);
            return null;
        }
    }

    async function clearServerOnly() {
        localStorage.removeItem(CART_DIRTY_KEY);
        if (currentUserId <= 0) return;
        try {
            await fetch(CART_API_URL, { method: "DELETE", keepalive: true });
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
                localStorage.removeItem(CART_DIRTY_KEY);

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
                            notifyCartSynced(data.items);
                        }
                    })
                    .catch(err => console.error("Cart merge error:", err));
            } else if (prevOwner === targetOwner && localStorage.getItem(CART_DIRTY_KEY) === "1") {
                // Cùng tài khoản nhưng lần sửa giỏ trước chưa kịp lưu lên SQL -> đẩy lại, không ghi đè
                syncServer(localCart).then(data => {
                    if (data && Array.isArray(data.items)) {
                        writeLocalCart(data.items);
                        notifyCartSynced(data.items);
                    }
                });
            } else {
                // Đã đăng nhập sẵn hoặc đổi tài khoản -> lấy dữ liệu chuẩn từ SQL làm nguồn chính
                localStorage.removeItem(CART_DIRTY_KEY);
                writeLocalCart(serverCart);
                localStorage.setItem(CART_OWNER_KEY, targetOwner);
            }
        } else {
            // Vừa đăng xuất khỏi tài khoản customer -> xóa cache localStorage của user cũ (dữ liệu đã nằm an toàn trong SQL)
            if (prevOwner.startsWith("user:")) {
                localStorage.removeItem(CART_KEY);
            }
            localStorage.removeItem(CART_DIRTY_KEY);
            localStorage.setItem(CART_OWNER_KEY, "guest");
        }
    })();

    // Khi quay lại trang bằng nút Back/Forward (trang lấy từ bfcache, PHP không chạy lại)
    // -> tải lại giỏ hàng từ SQL để luôn hiển thị dữ liệu mới nhất
    window.addEventListener("pageshow", function (event) {
        if (event.persisted && currentUserId > 0) {
            fetchServerCart();
        }
    });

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
        fetchServerCart,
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
