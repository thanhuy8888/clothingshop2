<?php
include 'includes/db.php';
include 'includes/header.php';

// Get featured products
$featured = $conn->query("SELECT id, name, price, sale_price, image_url, category, subcategory, featured FROM products WHERE featured = 1 ORDER BY updated_at DESC LIMIT 8");

// Get sale products
$sale = $conn->query("SELECT id, name, price, sale_price, image_url, category, subcategory FROM products WHERE sale_price IS NOT NULL AND sale_price > 0 ORDER BY updated_at DESC LIMIT 8");

// Get new products
$new = $conn->query("SELECT id, name, price, sale_price, image_url, category, subcategory FROM products ORDER BY created_at DESC LIMIT 6");
?>

<!-- Hero Banner -->
<div class="hero-banner" style="background:url('https://picsum.photos/1200/400') center/cover; color:#fff;">
  <div style="background:rgba(0,0,0,0.4); padding:80px 20px;">
    <h1 class="hero-title" style="color:#fff;">CLOTHING SHOP</h1>
    <p class="hero-subtitle" style="color:#fff;">Khám phá ngay những bộ sưu tập mới nhất</p>
    <div class="hero-actions">
      <a href="products.php" class="btn btn-hero" style="background:#fff; color:#000;">Khám phá ngay</a>
    </div>
  </div>
</div>

<!-- Banner Sale -->
<div style="background:#000; color:#fff; text-align:center; padding:40px 20px; margin:40px 0;">
  <h2 style="margin:0 0 10px; font-size:32px;">Banner Sale</h2>
  <p style="margin:0; font-size:18px;">Giảm giá lên đến 50%</p>
</div>

<!-- Featured Products -->
<?php if ($featured->num_rows > 0): ?>
<div class="section">
  <div class="section-header">
    <h2 class="section-title">Danh sách sản phẩm</h2>
  </div>
  <p style="text-align:center; color:#666; margin-bottom:30px;">Khám phá ngay những bộ sưu tập mới nhất.</p>
  <div class="products-grid">
    <?php while($p = $featured->fetch_assoc()): 
      $img = $p['image_url'] ?: 'https://picsum.photos/seed/p'.intval($p['id']).'/400/400';
      $current_price = $p['sale_price'] ?: $p['price'];
      $discount = $p['sale_price'] ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
    ?>
    <div class="product-card">
      <a href="products.php?id=<?php echo $p['id']; ?>" class="product-card-link">
        <div class="product-card-image">
          <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
          <?php if ($discount > 0): ?>
            <span class="product-badge sale-badge">-<?php echo $discount; ?>%</span>
          <?php endif; ?>
          <span class="product-badge featured-badge">⭐ Nổi bật</span>
        </div>
        <div class="product-card-body">
          <h3 class="product-card-title"><?php echo htmlspecialchars($p['name']); ?></h3>
          <div class="product-card-price">
            <?php if ($p['sale_price']): ?>
              <span class="price-sale"><?php echo number_format($p['sale_price']); ?>₫</span>
              <span class="price-old"><?php echo number_format($p['price']); ?>₫</span>
            <?php else: ?>
              <span class="price"><?php echo number_format($p['price']); ?>₫</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($_SESSION['user'])): ?>
            <form method="post" action="cart.php" class="product-card-actions" onclick="event.stopPropagation();">
              <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
              <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
              <input type="hidden" name="quantity" value="1">
              <button type="submit" name="add_to_cart" class="btn-add-cart">Thêm vào giỏ</button>
            </form>
          <?php endif; ?>
        </div>
      </a>
    </div>
    <?php endwhile; ?>
  </div>
</div>
<?php endif; ?>

<!-- Sale Products -->
<?php if ($sale->num_rows > 0): ?>
<div class="section">
  <div class="section-header">
    <h2 class="section-title">Sản phẩm khuyến mãi</h2>
  </div>
  <div class="products-grid">
    <?php while($p = $sale->fetch_assoc()): 
      $img = $p['image_url'] ?: 'https://picsum.photos/seed/p'.intval($p['id']).'/400/400';
      $discount = $p['sale_price'] ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
    ?>
    <div class="product-card">
      <a href="products.php?id=<?php echo $p['id']; ?>" class="product-card-link">
        <div class="product-card-image">
          <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
          <span class="product-badge sale-badge">-<?php echo $discount; ?>%</span>
        </div>
        <div class="product-card-body">
          <h3 class="product-card-title"><?php echo htmlspecialchars($p['name']); ?></h3>
          <div class="product-card-price">
            <span class="price-sale"><?php echo number_format($p['sale_price']); ?>₫</span>
            <span class="price-old"><?php echo number_format($p['price']); ?>₫</span>
          </div>
          <?php if (!empty($_SESSION['user'])): ?>
            <form method="post" action="cart.php" class="product-card-actions" onclick="event.stopPropagation();">
              <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
              <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
              <input type="hidden" name="quantity" value="1">
              <button type="submit" name="add_to_cart" class="btn-add-cart">Thêm vào giỏ</button>
            </form>
          <?php endif; ?>
        </div>
      </a>
    </div>
    <?php endwhile; ?>
  </div>
</div>
<?php endif; ?>

<!-- New Products -->
<?php if ($new->num_rows > 0): ?>
<div class="section">
  <div class="section-header">
    <h2 class="section-title">Sản phẩm mới</h2>
  </div>
  <div class="products-grid">
    <?php while($p = $new->fetch_assoc()): 
      $img = $p['image_url'] ?: 'https://picsum.photos/seed/p'.intval($p['id']).'/400/400';
      $current_price = $p['sale_price'] ?: $p['price'];
      $discount = $p['sale_price'] ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
    ?>
    <div class="product-card">
      <a href="products.php?id=<?php echo $p['id']; ?>" class="product-card-link">
        <div class="product-card-image">
          <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
          <?php if ($discount > 0): ?>
            <span class="product-badge sale-badge">-<?php echo $discount; ?>%</span>
          <?php endif; ?>
        </div>
        <div class="product-card-body">
          <h3 class="product-card-title"><?php echo htmlspecialchars($p['name']); ?></h3>
          <div class="product-card-price">
            <?php if ($p['sale_price']): ?>
              <span class="price-sale"><?php echo number_format($p['sale_price']); ?>₫</span>
              <span class="price-old"><?php echo number_format($p['price']); ?>₫</span>
            <?php else: ?>
              <span class="price"><?php echo number_format($p['price']); ?>₫</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($_SESSION['user'])): ?>
            <form method="post" action="cart.php" class="product-card-actions" onclick="event.stopPropagation();">
              <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
              <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
              <input type="hidden" name="quantity" value="1">
              <button type="submit" name="add_to_cart" class="btn-add-cart">Thêm vào giỏ</button>
            </form>
          <?php endif; ?>
        </div>
      </a>
    </div>
    <?php endwhile; ?>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
