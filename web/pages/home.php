<?php
require_once __DIR__ . '/../../config/database.php';

$stmt = $conn->query("
    SELECT product_id, name, category, price, stock, image_url
    FROM product
    ORDER BY product_id ASC
    LIMIT 8
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$catStmt = $conn->query("
    SELECT category, COUNT(*) AS total
    FROM product
    GROUP BY category
");
$categoryCounts = [];
foreach ($catStmt->fetchAll(PDO::FETCH_ASSOC) as $catRow) {
    $categoryCounts[$catRow['category']] = (int)$catRow['total'];
}

$homeCategories = [
    ['name' => 'Pens',            'icon' => 'bi-pen',       'color' => 'icon-blue'],
    ['name' => 'Notebooks',       'icon' => 'bi-book',      'color' => 'icon-yellow'],
    ['name' => 'Study Tools',     'icon' => 'bi-compass',   'color' => 'icon-purple'],
    ['name' => 'Office Supplies', 'icon' => 'bi-briefcase', 'color' => 'icon-green'],
    ['name' => 'Decor',           'icon' => 'bi-stars',     'color' => 'icon-pink'],
];
?>
<main class="main-container">
      <!-- HERO SECTION -->

      <section class="hero-section">
        <div class="container-fluid">
          <div class="row align-items-center">
            <!-- Hero Content -->
            <div class="col-lg-6">
              <div class="hero-content">
                <div class="hero-label">
                  <i class="bi bi-stars"></i>
                  SPECIAL EDITION 2026 COLLECTION
                </div>

                <h1 class="hero-title">
                  Back to School <span>2026.</span>
                  Elevate Your Daily Craft.
                </h1>

                <p class="hero-description">
                  Precision writing instruments, archival bamboo paper, and
                  intentional desk accessories engineered for students,
                  thinkers, and makers.
                </p>

                <div class="d-flex gap-3 flex-wrap">
                  <a href="#products" class="btn btn-orange">
                    Explore Catalog
                    <i class="bi bi-arrow-right ms-2"></i>
                  </a>

                  <a href="#products" class="btn btn-outline-custom">
                    Explore Gel Pens
                  </a>
                </div>
              </div>
            </div>

            <!-- Hero Image -->
            <div class="col-lg-6">
              <div class="hero-image-wrapper">
                <div class="rating-badge">
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  &nbsp; 4.9/5 Rating
                </div>

                <img
                  src="https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=900"
                  class="hero-image"
                  alt="Stationery collection"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

    <section class="category-section">
        <div class="d-flex justify-content-between align-items-end mb-4">
          <div>
            <div class="section-label">CURATED CATALOG</div>
            <h2 class="section-title mb-0">Shop By Category</h2>
          </div>

          <a href="index.php?page=products" class="view-all">
            View All Products
            <i class="bi bi-chevron-right"></i>
          </a>
        </div>

        <div class="row g-3">
          <?php foreach ($homeCategories as $cat) {
            $catCount = $categoryCounts[$cat['name']] ?? 0;
          ?>
          <div class="col-6 col-md-4 col-lg">
            <a
              href="index.php?page=products&category=<?php echo urlencode($cat['name']); ?>"
              class="text-decoration-none text-reset d-block"
            >
              <div class="category-card">
                <div class="category-icon <?php echo $cat['color']; ?>">
                  <i class="bi <?php echo $cat['icon']; ?>"></i>
                </div>

                <h6><?php echo htmlspecialchars($cat['name']); ?></h6>
                <small><?php echo $catCount . ($catCount === 1 ? ' item' : ' items'); ?></small>
              </div>
            </a>
          </div>
          <?php } ?>
        </div>
      </section>

      <!-- ================= PRODUCT SECTION ================= -->

      <section class="product-section" id="products">
        <div class="container-fluid">
          <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
            <div>
              <div class="section-label">STUDIO SELECTION</div>
              <h2 class="section-title mb-0">Curated Stationery & Fresh Drops</h2>
            </div>

            <a href="index.php?page=products" class="view-all">
              Explore All Products
              <i class="bi bi-chevron-right"></i>
            </a>
          </div>

          <div class="row g-3">
            <?php foreach ($products as $row) {
              $stock = (int)$row['stock'];
              $price = (float)$row['price'];
            ?>
            <div class="col-6 col-md-6 col-lg-3">
              <div class="product-card">
                <div class="product-image-box">
                  <img
                    src="<?php echo htmlspecialchars($row['image_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    class="product-image"
                    alt="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                  />
                  <a href="index.php?page=products" class="product-quick-btn">
                    Quick View
                  </a>
                </div>

                <h6 class="product-name"><?php echo htmlspecialchars($row['name'] ?? ''); ?></h6>

                <p class="product-description">
                  <?php echo htmlspecialchars($row['category'] ?? ''); ?>
                  &middot;
                  <?php echo $stock > 0 ? "In stock: {$stock}" : 'Out of stock'; ?>
                </p>

                <div class="product-price-row">
                  <span class="product-price">$<?php echo number_format($price, 2); ?></span>
                </div>

                <button
                  type="button"
                  class="add-button"
                  data-product-id="<?php echo (int)$row['product_id']; ?>"
                  data-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                  data-category="<?php echo htmlspecialchars($row['category'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                  data-price="<?php echo $price; ?>"
                  data-image="<?php echo htmlspecialchars($row['image_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                  <?php echo $stock <= 0 ? 'disabled' : ''; ?>
                  onclick="addToCart(<?php echo $price; ?>, this)"
                >
                  <i class="bi bi-cart-plus"></i>
                  <?php echo $stock > 0 ? 'Quick Add' : 'Out of Stock'; ?>
                </button>
              </div>
            </div>
            <?php } ?>
          </div>
        </div>
      </section>
    </main>