
<?php
echo "PRODUCTS PAGE IS RUNNING!";

require_once __DIR__ . "/../../config/get_products.php";
?>
<?php
require_once __DIR__ . "/../../config/get_products.php";

// Lấy danh mục từ Database
$categoryQuery = $conn->query(
    "SELECT id, name FROM categories WHERE status = 1"
);

$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="catalog-page">
    <div class="catalog-container">

        <!-- TOP BAR -->
        <div class="catalog-topbar">
            <div class="catalog-heading">
                <div class="catalog-title-row">
                    <h1>Curated Essentials</h1>
                    <span class="catalog-count">86 Products</span>
                </div>
            </div>

            <div class="catalog-toolbar">
                <span class="catalog-result-count">
                    Displaying <strong id="catalogShowing">1–8</strong> of
                    <strong id="catalogTotal">8</strong>
                </span>

                <select id="catalogSort" class="catalog-sort">
                    <option value="featured">Sort by: Curated Featured</option>
                    <option value="low">Price: Low to High</option>
                    <option value="high">Price: High to Low</option>
                    <option value="rating">Top Rated</option>
                    <option value="name">Name: A to Z</option>
                </select>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="catalog-layout">

            <!-- FILTER SIDEBAR -->
            <aside class="catalog-sidebar">
                <div class="catalog-filter-heading">
                    <h2><i class="fa-solid fa-sliders"></i> Filter By</h2>
                    <button type="button" id="catalogReset">Reset All</button>
                </div>

                <div class="catalog-filter-group">
                    <h3>PRODUCT CATEGORIES</h3>

                    <?php foreach ($categories as $category): ?>
                        <label class="catalog-check-row">
                            <span>
                                <input type="checkbox"
                                    class="catalog-category"
                                    value="<?= htmlspecialchars($category['name']) ?>">
                                <?= htmlspecialchars($category['name']) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="catalog-filter-divider"></div>

                <div class="catalog-filter-group">
                    <h3>PRICE RANGE</h3>

                    <div class="catalog-price-inputs">
                        <label>
                            <span>Min (₫)</span>
                            <input type="number" id="catalogMinPrice"
                                   min="0" placeholder="0">
                        </label>

                        <label>
                            <span>Max (₫)</span>
                            <input type="number" id="catalogMaxPrice"
                                   min="0" placeholder="200000">
                        </label>
                    </div>

                    <button type="button" id="catalogApplyPrice"
                            class="catalog-apply-btn">
                        Apply Price
                    </button>
                </div>

                <div class="catalog-filter-divider"></div>

                <div class="catalog-filter-group">
                    <h3>CUSTOMER RATING</h3>

                    <label class="catalog-rating-option">
                        <input type="radio" name="catalogRating" value="4">
                        <span class="catalog-stars">★★★★★</span>
                        <span>& Up</span>
                    </label>

                    <label class="catalog-rating-option">
                        <input type="radio" name="catalogRating" value="3">
                        <span class="catalog-stars">★★★★☆</span>
                        <span>& Up</span>
                    </label>
                </div>
            </aside>

            <!-- PRODUCT GRID -->
            <section class="catalog-results">
                <div class="catalog-search-row">
                    <div class="catalog-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="catalogSearch"
                               placeholder="Search products...">
                    </div>
                    <span class="catalog-filter-label">
                        <i class="fa-solid fa-filter"></i> All Products
                    </span>
                </div>

                
                <div class="catalog-product-grid" id="catalogProductGrid">

                    <?php foreach ($products as $product): ?>

                        <div class="catalog-product-card"
                            data-id="<?= (int)$product['id'] ?>"
                            data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-category="<?= htmlspecialchars($product['category_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-price="<?= (float)($product['sale_price'] ?? $product['price']) ?>"
                            data-rating="5"
                            data-image="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                            <div class="catalog-product-image">
                                <img
                                    src="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>

                            <div class="catalog-product-info">

                                <span class="catalog-product-category">
                                    <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($product['name']) ?>
                                </h3>

                                <div class="catalog-product-price">
                                    <?php if (!empty($product['sale_price'])): ?>
                                        <strong>
                                            <?= number_format($product['sale_price']) ?>₫
                                        </strong>

                                        <del>
                                            <?= number_format($product['price']) ?>₫
                                        </del>
                                    <?php else: ?>
                                        <strong>
                                            <?= number_format($product['price']) ?>₫
                                        </strong>
                                    <?php endif; ?>
                                </div>

                                <div class="catalog-product-actions">
                                    <button type="button" class="catalog-add-btn">
                                        Add to Cart
                                    </button>

                                    <button type="button" class="catalog-quick-btn">
                                        Quick View
                                    </button>
                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="catalog-empty" id="catalogEmpty" hidden>
                    <i class="fa-solid fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>Try changing your search or filter options.</p>
                    <button type="button" id="catalogEmptyReset">
                        Clear filters
                    </button>
                </div>

                <div class="catalog-pagination">
                    <button type="button" disabled>
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <button type="button" class="active">1</button>
                    <button type="button">2</button>
                    <button type="button">3</button>
                    <span>...</span>
                    <button type="button">11</button>
                    <button type="button">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- QUICK VIEW MODAL -->
<div class="catalog-modal" id="catalogModal" aria-hidden="true">
    <div class="catalog-modal-backdrop" id="catalogModalBackdrop"></div>

    <div class="catalog-modal-content">
        <button type="button" class="catalog-modal-close"
                id="catalogModalClose">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="catalog-modal-image">
            <img src="" alt="" id="catalogModalImage">
        </div>

        <div class="catalog-modal-info">
            <span class="catalog-product-category" id="catalogModalCategory"></span>
            <h2 id="catalogModalName"></h2>

            <div class="catalog-product-rating">
                <span>★★★★★</span> <small>Customer favorite</small>
            </div>

            <strong class="catalog-modal-price" id="catalogModalPrice"></strong>

            <p>
                A carefully selected stationery essential for your
                everyday study, work and creative needs.
            </p>

            <div class="catalog-modal-actions">
                <button type="button" id="catalogModalAdd">
                    <i class="fa-solid fa-cart-shopping"></i>
                    Add to Cart
                </button>
            </div>
        </div>
    </div>
</div>

<div class="catalog-toast" id="catalogToast">
    <i class="fa-solid fa-circle-check"></i>
    <span>Added to cart successfully!</span>
</div>

<script>
(() => {
    const cards = [...document.querySelectorAll(".catalog-product-card")];
    const searchInput = document.getElementById("catalogSearch");
    const sortSelect = document.getElementById("catalogSort");
    const categoryInputs = [...document.querySelectorAll(".catalog-category")];
    const ratingInputs = [...document.querySelectorAll('input[name="catalogRating"]')];

    const minInput = document.getElementById("catalogMinPrice");
    const maxInput = document.getElementById("catalogMaxPrice");

    const grid = document.getElementById("catalogProductGrid");
    const empty = document.getElementById("catalogEmpty");

    let minPrice = 0;
    let maxPrice = Infinity;
    let selectedQuickProduct = null;

    const formatPrice = value =>
        Number(value).toLocaleString("vi-VN") + "₫";

    function filterProducts() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedCategories = categoryInputs
            .filter(input => input.checked)
            .map(input => input.value);

        const selectedRating = ratingInputs.find(input => input.checked);
        const minRating = selectedRating ? Number(selectedRating.value) : 0;

        const visibleCards = [];

        cards.forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const category = card.dataset.category;
            const price = Number(card.dataset.price);
            const rating = Number(card.dataset.rating);

            const matchKeyword = name.includes(keyword);
            const matchCategory = selectedCategories.length === 0 ||
                selectedCategories.includes(category);
            const matchPrice = price >= minPrice && price <= maxPrice;
            const matchRating = rating >= minRating;

            const visible = matchKeyword && matchCategory &&
                matchPrice && matchRating;

            card.hidden = !visible;

            if (visible) visibleCards.push(card);
        });

        const sortValue = sortSelect.value;

        visibleCards.sort((a, b) => {
            const priceA = Number(a.dataset.price);
            const priceB = Number(b.dataset.price);
            const ratingA = Number(a.dataset.rating);
            const ratingB = Number(b.dataset.rating);

            if (sortValue === "low") return priceA - priceB;
            if (sortValue === "high") return priceB - priceA;
            if (sortValue === "rating") return ratingB - ratingA;
            if (sortValue === "name") {
                return a.dataset.name.localeCompare(b.dataset.name);
            }

            return Number(a.dataset.id) - Number(b.dataset.id);
        });

        visibleCards.forEach(card => grid.appendChild(card));

        const count = visibleCards.length;
        document.getElementById("catalogShowing").textContent =
            count ? `1–${count}` : "0";
        document.getElementById("catalogTotal").textContent = count;

        empty.hidden = count !== 0;
        grid.hidden = count === 0;
    }

    searchInput.addEventListener("input", filterProducts);
    sortSelect.addEventListener("change", filterProducts);
    categoryInputs.forEach(input =>
        input.addEventListener("change", filterProducts)
    );
    ratingInputs.forEach(input =>
        input.addEventListener("change", filterProducts)
    );

    document.getElementById("catalogApplyPrice").addEventListener("click", () => {
        minPrice = Math.max(0, Number(minInput.value) || 0);
        maxPrice = maxInput.value === "" ? Infinity : Number(maxInput.value);

        if (maxPrice < minPrice) {
            alert("Maximum price must be greater than minimum price.");
            return;
        }

        filterProducts();
    });

    function resetFilters() {
        searchInput.value = "";
        minInput.value = "";
        maxInput.value = "";
        minPrice = 0;
        maxPrice = Infinity;

        categoryInputs.forEach(input => input.checked = false);
        ratingInputs.forEach(input => input.checked = false);
        sortSelect.value = "featured";

        filterProducts();
    }

    document.getElementById("catalogReset").addEventListener("click", resetFilters);
    document.getElementById("catalogEmptyReset").addEventListener("click", resetFilters);

    // CART
    function addToCart(product) {
        let cart = [];

        try {
            cart = JSON.parse(localStorage.getItem("uniStationeryCart")) || [];
        } catch (error) {
            cart = [];
        }

        const existing = cart.find(item => Number(item.id) === Number(product.id));

        if (existing) {
            existing.quantity = Number(existing.quantity || 1) + 1;
        } else {
            cart.push({
                id: Number(product.id),
                name: product.name,
                category: product.category,
                price: Number(product.price),
                image: product.image,
                quantity: 1
            });
        }

        localStorage.setItem("uniStationeryCart", JSON.stringify(cart));

        const toast = document.getElementById("catalogToast");
        toast.classList.add("show");
        setTimeout(() => toast.classList.remove("show"), 2200);
    }

    cards.forEach(card => {
        card.querySelector(".catalog-add-btn").addEventListener("click", () => {
            addToCart({
                id: card.dataset.id,
                name: card.dataset.name,
                category: card.dataset.category,
                price: card.dataset.price,
                image: card.dataset.image
            });
        });

        card.querySelector(".catalog-quick-btn").addEventListener("click", () => {
            selectedQuickProduct = {
                id: card.dataset.id,
                name: card.dataset.name,
                category: card.dataset.category,
                price: card.dataset.price,
                image: card.dataset.image
            };

            document.getElementById("catalogModalImage").src = selectedQuickProduct.image;
            document.getElementById("catalogModalImage").alt = selectedQuickProduct.name;
            document.getElementById("catalogModalName").textContent = selectedQuickProduct.name;
            document.getElementById("catalogModalCategory").textContent = selectedQuickProduct.category;
            document.getElementById("catalogModalPrice").textContent =
                formatPrice(selectedQuickProduct.price);

            document.getElementById("catalogModal").classList.add("show");
            document.getElementById("catalogModal").setAttribute("aria-hidden", "false");
        });
    });

    const modal = document.getElementById("catalogModal");

    function closeModal() {
        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
    }

    document.getElementById("catalogModalClose").addEventListener("click", closeModal);
    document.getElementById("catalogModalBackdrop").addEventListener("click", closeModal);

    document.getElementById("catalogModalAdd").addEventListener("click", () => {
        if (selectedQuickProduct) addToCart(selectedQuickProduct);
        closeModal();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeModal();
    });

    filterProducts();
})();
</script>
