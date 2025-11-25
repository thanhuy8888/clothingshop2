<?php
include 'includes/db.php';
include 'includes/auth.php';
require_login();

$user_id = $_SESSION['user']['id'];
$errors = [];
$success = '';

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!csrf_check($_POST['csrf'] ?? '')) { die('Invalid CSRF token'); }
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    $size = trim($_POST['size'] ?? '');
    
    if ($product_id > 0 && $quantity > 0) {
        // Check if item already in cart
        $check = $conn->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size = ?');
        $check->bind_param('iis', $user_id, $product_id, $size);
        $check->execute();
        $result = $check->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Update quantity
            $new_qty = $row['quantity'] + $quantity;
            $update = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
            $update->bind_param('ii', $new_qty, $row['id']);
            $update->execute();
            $update->close();
        } else {
            // Insert new
            $insert = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity, size) VALUES (?, ?, ?, ?)');
            $insert->bind_param('iiis', $user_id, $product_id, $quantity, $size);
            $insert->execute();
            $insert->close();
        }
        $check->close();
        $success = 'Đã thêm vào giỏ hàng!';
    }
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    if (!csrf_check($_POST['csrf'] ?? '')) { die('Invalid CSRF token'); }
    $cart_id = intval($_POST['cart_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if ($cart_id > 0) {
        if ($quantity > 0) {
            $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?');
            $stmt->bind_param('iii', $quantity, $cart_id, $user_id);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $cart_id, $user_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Handle remove from cart
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    $stmt = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $cart_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header('Location: cart.php');
    exit;
}

// Get cart items
$stmt = $conn->prepare('
    SELECT c.id, c.quantity, c.size, p.id as product_id, p.name, p.sku, p.price, p.sale_price, p.image_url, p.in_stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$cart_items = $stmt->get_result();
$total = 0;
$item_count = 0;

include 'includes/header.php';
?>

<div class="page-header">
  <h1>Giỏ hàng của bạn</h1>
</div>

<?php if ($success): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($cart_items->num_rows > 0): ?>
  <div class="cart-container">
    <div class="cart-items">
      <table class="cart-table">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>Giá</th>
            <th>Số lượng</th>
            <th>Tổng</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($item = $cart_items->fetch_assoc()): 
            $current_price = $item['sale_price'] ?: $item['price'];
            $item_total = $current_price * $item['quantity'];
            $total += $item_total;
            $item_count += $item['quantity'];
            $img = $item['image_url'] ?: 'https://picsum.photos/seed/p'.$item['product_id'].'/200/200';
          ?>
            <tr>
              <td>
                <div class="cart-product">
                  <img src="<?php echo htmlspecialchars($img); ?>" alt="" class="cart-product-img">
                  <div class="cart-product-info">
                    <a href="products.php?id=<?php echo $item['product_id']; ?>">
                      <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                    </a>
                    <div class="cart-product-meta">
                      <span>SKU: <?php echo htmlspecialchars($item['sku']); ?></span>
                      <?php if ($item['size']): ?>
                        <span>Size: <?php echo htmlspecialchars($item['size']); ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <?php if ($item['sale_price']): ?>
                  <span class="price-sale"><?php echo number_format($item['sale_price']); ?>₫</span>
                  <span class="price-old"><?php echo number_format($item['price']); ?>₫</span>
                <?php else: ?>
                  <span class="price"><?php echo number_format($item['price']); ?>₫</span>
                <?php endif; ?>
              </td>
              <td>
                <form method="post" class="cart-qty-form">
                  <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                  <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                  <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['in_stock']; ?>" class="qty-input">
                  <button type="submit" name="update_cart" class="btn-small">Cập nhật</button>
                </form>
              </td>
              <td class="price-total"><?php echo number_format($item_total); ?>₫</td>
              <td>
                <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn-remove" onclick="return confirm('Xóa sản phẩm này?');">🗑️</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    
    <div class="cart-summary">
      <div class="summary-card">
        <h3>Tóm tắt đơn hàng</h3>
        <div class="summary-row">
          <span>Tổng sản phẩm:</span>
          <span><?php echo $item_count; ?> sản phẩm</span>
        </div>
        <div class="summary-row">
          <span>Tạm tính:</span>
          <span><?php echo number_format($total); ?>₫</span>
        </div>
        <div class="summary-row">
          <span>Phí vận chuyển:</span>
          <span><?php echo $total >= 299000 ? 'Miễn phí' : '30,000₫'; ?></span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-row summary-total">
          <span><strong>Tổng cộng:</strong></span>
          <span><strong><?php echo number_format($total + ($total >= 299000 ? 0 : 30000)); ?>₫</strong></span>
        </div>
        <a href="checkout.php" class="btn btn-checkout">Thanh toán</a>
        <a href="products.php" class="btn-secondary">Tiếp tục mua sắm</a>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="card">
    <div class="empty-cart">
      <p>🛒 Giỏ hàng của bạn đang trống</p>
      <a href="products.php" class="btn">Xem sản phẩm</a>
    </div>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

