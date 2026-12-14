
<?php
require_once __DIR__ . '/../../config/database.php';

$selectedCategory = trim($_GET['category'] ?? '');

$catStmt = $conn->query("
    SELECT category, COUNT(*) AS total
    FROM product
    GROUP BY category
    ORDER BY category ASC
");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("
    SELECT product_id, name, category, price, stock, image_url
    FROM product
    ORDER BY product_id ASC
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_products = count($products);
?>

<div class="catalog-page">
    <div class="catalog-container">

        <!-- TOP BAR -->
        <div class="catalog-topbar">
            <div class="catalog-heading">
                <div class="catalog-title-row">
                    <h1>Curated Essentials</h1>
                    <span class="catalog-count"><?php echo $total_products; ?> Products</span>
                </div>
            </div>

            <div class="catalog-toolbar">
                <span class="catalog-result-count">
                    Displaying <strong id="catalogShowing"><?php echo $total_products ? "1–{$total_products}" : '0'; ?></strong> of
                    <strong id="catalogTotal"><?php echo $total_products; ?></strong>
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

                    <?php foreach ($categories as $category) {
                        $catName = $category['category'];
                        $isChecked = ($selectedCategory !== '' && strcasecmp($selectedCategory, $catName) === 0);
                    ?>
                        <label class="catalog-check-row">
                            <span>
                                <input type="checkbox"
                                    class="catalog-category"
                                    value="<?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $isChecked ? 'checked' : ''; ?>>
                                <?php echo htmlspecialchars($catName); ?>
                            </span>
                            <small><?php echo (int)$category['total']; ?></small>
                        </label>
                    <?php } ?>
                </div>

                <div class="catalog-filter-divider"></div>

                <div class="catalog-filter-group">
                    <h3>PRICE RANGE</h3>

                    <div class="catalog-price-inputs">
                        <label>
                            <span>Min (VNĐ)</span>
                            <input type="number" id="catalogMinPrice"
                                   min="0" step="0.01" placeholder="0">
                        </label>

                        <label>
                            <span>Max (VNĐ)</span>
                            <input type="number" id="catalogMaxPrice"
                                   min="0" step="0.01" placeholder="50">
                        </label>
                    </div>

                    <button type="button" id="catalogApplyPrice"
                            class="catalog-apply-btn">
                        Apply Price
                    </button>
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

                    <?php foreach ($products as $row) {
                        $productId = (int)$row['product_id'];
                        $stock = (int)$row['stock'];
                        $price = (float)$row['price'];
                        $name = $row['name'] ?? '';
                        $categoryName = $row['category'] ?? '';
                        $imageUrl = $row['image_url'] ?? '';
                    ?>

                        <div class="catalog-product-card"
                            data-id="<?php echo $productId; ?>"
                            data-name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                            data-category="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>"
                            data-price="<?php echo $price; ?>"
                            data-stock="<?php echo $stock; ?>"
                            data-rating="5"
                            data-image="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="catalog-product-image">
                                <img
                                    src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                >
                                <button type="button" class="catalog-quick-btn">
                                    Quick View
                                </button>
                            </div>

                            <div class="catalog-product-info">
                                <h3>
                                    <?php echo htmlspecialchars($name); ?>
                                </h3>

                                <p class="catalog-product-desc">
                                    <?php echo htmlspecialchars($categoryName); ?>
                                    &middot;
                                    <?php echo $stock > 0 ? "In stock: {$stock}" : 'Out of stock'; ?>
                                </p>

                                <div class="catalog-product-price">
                                    <strong>
                                        <?php echo number_format($price, 0); ?> VNĐ
                                    </strong>
                                </div>

                                <button
                                    type="button"
                                    class="catalog-add-btn"
                                    <?php echo $stock <= 0 ? 'disabled' : ''; ?>
                                >
                                    <i class="bi bi-cart-plus"></i>
                                    <?php echo $stock > 0 ? 'Quick Add' : 'Out of Stock'; ?>
                                </button>
                            </div>
                        </div>

                    <?php } ?>

                </div>

                <div class="catalog-empty" id="catalogEmpty" hidden>
                    <i class="fa-solid fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>Try changing your search or filter options.</p>
                    <button type="button" id="catalogEmptyReset">
                        Clear filters
                    </button>
                </div>

                <div class="catalog-pagination" id="catalogPagination"></div>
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

            <p id="catalogModalDesc">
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
