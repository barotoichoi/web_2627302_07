<?php
include __DIR__ . '/../connect.php';

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.status = 1
        ORDER BY p.id ASC";
$result = mysqli_query($conn, $sql);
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

          <a href="#products" class="view-all">
            View All Products
            <i class="bi bi-chevron-right"></i>
          </a>
        </div>

        <div class="row g-3">
          <!-- Category 1 -->
          <div class="col-6 col-md-4 col-lg">
            <div class="category-card">
              <div class="category-icon icon-blue">
                <i class="bi bi-pen"></i>
              </div>

              <h6>Pens</h6>
              <small>28 items</small>
            </div>
          </div>

          <!-- Category 2 -->
          <div class="col-6 col-md-4 col-lg">
            <div class="category-card">
              <div class="category-icon icon-yellow">
                <i class="bi bi-book"></i>
              </div>

              <h6>Notebooks</h6>
              <small>42 items</small>
            </div>
          </div>

          <!-- Category 3 -->
          <div class="col-6 col-md-4 col-lg">
            <div class="category-card">
              <div class="category-icon icon-purple">
                <i class="bi bi-compass"></i>
              </div>

              <h6>Study Tools</h6>
              <small>19 items</small>
            </div>
          </div>

          <!-- Category 4 -->
          <div class="col-6 col-md-4 col-lg">
            <div class="category-card">
              <div class="category-icon icon-green">
                <i class="bi bi-briefcase"></i>
              </div>

              <h6>Office Supplies</h6>
              <small>35 items</small>
            </div>
          </div>

          <!-- Category 5 -->
          <div class="col-6 col-md-4 col-lg">
            <div class="category-card">
              <div class="category-icon icon-pink">
                <i class="bi bi-stars"></i>
              </div>

              <h6>Decor</h6>
              <small>16 items</small>
            </div>
          </div>
        </div>
      </section>

      <!-- ================= PRODUCT SECTION ================= -->

      <section class="product-section" id="products">
        <div class="container-fluid">
          <div class="section-label">STUDIO SELECTION</div>

          <h2 class="section-title">Curated Stationery & Fresh Drops</h2>

          <div class="row g-3">
            <?php while ($row = mysqli_fetch_assoc($result)) {
              $display_price = !empty($row['sale_price']) ? $row['sale_price'] : $row['price'];
            ?>
            <div class="col-6 col-md-6 col-lg-3">
              <div class="product-card">
                <div class="product-image-box">
                  <img
                    src="<?php echo htmlspecialchars($row['image'] ?? ''); ?>"
                    class="product-image"
                    alt="<?php echo htmlspecialchars($row['name'] ?? ''); ?>"
                  />
                  <a href="index.php?page=products" class="product-quick-btn">
                    Quick View
                  </a>
                </div>

                <h6 class="product-name"><?php echo htmlspecialchars($row['name'] ?? ''); ?></h6>

                <p class="product-description">
                  <?php echo htmlspecialchars($row['description'] ?? ''); ?>
                </p>

                <div class="product-price-row">
                  <?php if (!empty($row['sale_price'])) { ?>
                    <span class="product-price">$<?php echo number_format($row['sale_price'], 2); ?></span>
                    <del class="product-old-price">$<?php echo number_format($row['price'], 2); ?></del>
                  <?php } else { ?>
                    <span class="product-price">$<?php echo number_format($row['price'], 2); ?></span>
                  <?php } ?>
                </div>

                <button class="add-button" onclick="addToCart(<?php echo (float)$display_price; ?>)">
                  <i class="bi bi-cart-plus"></i> Quick Add
                </button>
              </div>
            </div>
            <?php } ?>
          </div>
        </div>
      </section>
    </main>