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
    const pagination = document.getElementById("catalogPagination");

    if (!grid || !searchInput || !sortSelect) return;

    const ITEMS_PER_PAGE = 12;
    let currentPage = 1;
    let minPrice = 0;
    let maxPrice = Infinity;
    let selectedQuickProduct = null;

    const formatPrice = value =>
        "$" + Number(value).toFixed(2);

    function buildPageList(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        const pages = [1];
        if (current > 3) pages.push("...");

        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);
        for (let p = start; p <= end; p++) {
            pages.push(p);
        }

        if (current < total - 2) pages.push("...");
        pages.push(total);
        return pages;
    }

    function renderPagination(totalPages, totalCount) {
        if (totalCount === 0 || totalPages <= 1) {
            pagination.innerHTML = "";
            pagination.hidden = true;
            return;
        }

        pagination.hidden = false;
        const pageItems = buildPageList(currentPage, totalPages);

        let html = `
            <button type="button" data-page="${currentPage - 1}" ${currentPage <= 1 ? "disabled" : ""} aria-label="Previous page">
                <i class="bi bi-chevron-left"></i>
            </button>
        `;

        pageItems.forEach(item => {
            if (item === "...") {
                html += `<span>...</span>`;
            } else {
                html += `
                    <button type="button" data-page="${item}" class="${item === currentPage ? "active" : ""}">
                        ${item}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" data-page="${currentPage + 1}" ${currentPage >= totalPages ? "disabled" : ""} aria-label="Next page">
                <i class="bi bi-chevron-right"></i>
            </button>
        `;

        pagination.innerHTML = html;
    }

    function filterProducts() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedCategories = categoryInputs
            .filter(input => input.checked)
            .map(input => input.value);

        const selectedRating = ratingInputs.find(input => input.checked);
        const minRating = selectedRating ? Number(selectedRating.value) : 0;

        const matchedCards = [];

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

            const matched = matchKeyword && matchCategory &&
                matchPrice && matchRating;

            card.hidden = true;

            if (matched) matchedCards.push(card);
        });

        const sortValue = sortSelect.value;

        matchedCards.sort((a, b) => {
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

        matchedCards.forEach(card => grid.appendChild(card));

        const count = matchedCards.length;
        const totalPages = Math.max(1, Math.ceil(count / ITEMS_PER_PAGE));
        currentPage = Math.min(Math.max(1, currentPage), totalPages);

        const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
        const endIndex = Math.min(startIndex + ITEMS_PER_PAGE, count);

        matchedCards.slice(startIndex, endIndex).forEach(card => {
            card.hidden = false;
        });

        document.getElementById("catalogShowing").textContent =
            count ? `${startIndex + 1}–${endIndex}` : "0";
        document.getElementById("catalogTotal").textContent = count;

        empty.hidden = count !== 0;
        grid.hidden = count === 0;

        renderPagination(totalPages, count);
    }

    function applyFilterFromFirstPage() {
        currentPage = 1;
        filterProducts();
    }

    pagination.addEventListener("click", event => {
        const button = event.target.closest("button[data-page]");
        if (!button || button.disabled) return;

        const nextPage = Number(button.dataset.page);
        if (!Number.isFinite(nextPage) || nextPage === currentPage) return;

        currentPage = nextPage;
        filterProducts();

        const topbar = document.querySelector(".catalog-topbar");
        if (topbar) {
            topbar.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    });

    searchInput.addEventListener("input", applyFilterFromFirstPage);
    sortSelect.addEventListener("change", applyFilterFromFirstPage);
    categoryInputs.forEach(input =>
        input.addEventListener("change", applyFilterFromFirstPage)
    );
    ratingInputs.forEach(input =>
        input.addEventListener("change", applyFilterFromFirstPage)
    );

    document.getElementById("catalogApplyPrice").addEventListener("click", () => {
        minPrice = Math.max(0, Number(minInput.value) || 0);
        maxPrice = maxInput.value === "" ? Infinity : Number(maxInput.value);

        if (maxPrice < minPrice) {
            alert("Maximum price must be greater than minimum price.");
            return;
        }

        applyFilterFromFirstPage();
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

        applyFilterFromFirstPage();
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
            if (Number(card.dataset.stock) <= 0) return;
            addToCart({
                id: card.dataset.id,
                name: card.dataset.name,
                category: card.dataset.category,
                price: card.dataset.price,
                image: card.dataset.image
            });
        });

        card.querySelector(".catalog-quick-btn").addEventListener("click", () => {
            const stock = Number(card.dataset.stock || 0);
            selectedQuickProduct = {
                id: card.dataset.id,
                name: card.dataset.name,
                category: card.dataset.category,
                price: card.dataset.price,
                stock: stock,
                image: card.dataset.image
            };

            document.getElementById("catalogModalImage").src = selectedQuickProduct.image;
            document.getElementById("catalogModalImage").alt = selectedQuickProduct.name;
            document.getElementById("catalogModalName").textContent = selectedQuickProduct.name;
            document.getElementById("catalogModalCategory").textContent = selectedQuickProduct.category;
            document.getElementById("catalogModalPrice").textContent = `${selectedQuickProduct.price} VNĐ`;
            document.getElementById("catalogModalDesc").textContent =
                stock > 0
                    ? `Category: ${selectedQuickProduct.category} • In stock: ${stock} items available.`
                    : `Category: ${selectedQuickProduct.category} • Currently out of stock.`;

            const modalAddBtn = document.getElementById("catalogModalAdd");
            modalAddBtn.disabled = stock <= 0;
            modalAddBtn.innerHTML = stock > 0
                ? '<i class="fa-solid fa-cart-shopping"></i> Add to Cart'
                : 'Out of Stock';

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
        if (selectedQuickProduct && selectedQuickProduct.stock > 0) {
            addToCart(selectedQuickProduct);
        }
        closeModal();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeModal();
    });

    filterProducts();
})();
