<?php
include 'includes/db.php';
include 'includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'create';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$errors = [];
$name = $sku = $price = $sale_price = $size = $category = $subcategory = $description = $image_url = '';
$featured = 0;
$in_stock = 0;

if ($action === 'edit'){
    if ($id <= 0){ header('Location: products.php'); exit; }
    $stmt = $conn->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()){
        $name = $row['name']; $sku = $row['sku']; $price = $row['price'];
        $sale_price = $row['sale_price']; $size = $row['size']; 
        $category = $row['category']; $subcategory = $row['subcategory'] ?? '';
        $description = $row['description']; $image_url = $row['image_url'];
        $featured = $row['featured'] ?? 0;
        $in_stock = $row['in_stock'] ?? 0;
    } else {
        header('Location: products.php'); exit;
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    if (!csrf_check($_POST['csrf'] ?? '')){ die('Invalid CSRF token'); }
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $sale_price = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : NULL;
    $size = trim($_POST['size'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;
    $in_stock = intval($_POST['in_stock'] ?? 0);

    if (!$name) $errors[] = 'Tên sản phẩm là bắt buộc';
    if (!$sku) $errors[] = 'SKU là bắt buộc';
    if ($price < 0) $errors[] = 'Giá phải >= 0';
    if ($sale_price !== NULL && $sale_price >= $price) $errors[] = 'Giá khuyến mãi phải nhỏ hơn giá gốc';

    if (empty($errors)){
        if ($action === 'edit'){
            $stmt = $conn->prepare('UPDATE products SET name=?, sku=?, price=?, sale_price=?, size=?, category=?, subcategory=?, description=?, image_url=?, featured=?, in_stock=?, updated_at=NOW() WHERE id=?');
            $stmt->bind_param('ssddsssssiii', $name, $sku, $price, $sale_price, $size, $category, $subcategory, $description, $image_url, $featured, $in_stock, $id);
            $stmt->execute(); $stmt->close();
            header('Location: products.php?id=' . $id); exit;
        } else {
            $uid = $_SESSION['user']['id'];
            $stmt = $conn->prepare('INSERT INTO products (name, sku, price, sale_price, size, category, subcategory, description, image_url, featured, in_stock, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssddsssssiii', $name, $sku, $price, $sale_price, $size, $category, $subcategory, $description, $image_url, $featured, $in_stock, $uid);
            $stmt->execute(); $new_id = $stmt->insert_id; $stmt->close();
            header('Location: products.php?id=' . $new_id); exit;
        }
    }
}
include 'includes/header.php';
?>
<div class="card">
  <h2><?php echo ($action === 'edit') ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới'; ?></h2>
  <?php if ($errors): ?>
    <div class="alert alert-error"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
  <?php endif; ?>
  <form method="post" class="product-form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
    
    <div class="form-row">
      <div class="form-group">
        <label>Tên sản phẩm *</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
      </div>
      <div class="form-group">
        <label>SKU *</label>
        <input type="text" name="sku" value="<?php echo htmlspecialchars($sku); ?>" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Giá gốc (₫) *</label>
        <input type="number" step="1000" min="0" name="price" value="<?php echo htmlspecialchars($price); ?>" required>
      </div>
      <div class="form-group">
        <label>Giá khuyến mãi (₫) - để trống nếu không có</label>
        <input type="number" step="1000" min="0" name="sale_price" value="<?php echo htmlspecialchars($sale_price); ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Danh mục *</label>
        <select name="category" required>
          <option value="">Chọn danh mục</option>
          <option value="Áo" <?php echo $category === 'Áo' ? 'selected' : ''; ?>>Áo</option>
          <option value="Quần" <?php echo $category === 'Quần' ? 'selected' : ''; ?>>Quần</option>
        </select>
      </div>
      <div class="form-group">
        <label>Danh mục phụ</label>
        <input type="text" name="subcategory" placeholder="Áo Polo, Quần Tây..." value="<?php echo htmlspecialchars($subcategory); ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Size (phân cách bằng dấu phẩy)</label>
        <input type="text" name="size" placeholder="S, M, L, XL hoặc 28, 30, 32..." value="<?php echo htmlspecialchars($size); ?>">
      </div>
      <div class="form-group">
        <label>Số lượng tồn kho</label>
        <input type="number" min="0" name="in_stock" value="<?php echo htmlspecialchars($in_stock); ?>">
      </div>
    </div>

    <div class="form-group">
      <label>URL hình ảnh</label>
      <input type="url" name="image_url" value="<?php echo htmlspecialchars($image_url); ?>" placeholder="https://...">
    </div>

    <div class="form-group">
      <label>Mô tả sản phẩm</label>
      <textarea name="description" rows="6" placeholder="Mô tả chi tiết về sản phẩm..."><?php echo htmlspecialchars($description); ?></textarea>
    </div>

    <div class="form-group">
      <label>
        <input type="checkbox" name="featured" value="1" <?php echo $featured ? 'checked' : ''; ?>>
        Sản phẩm nổi bật
      </label>
    </div>

    <div class="form-actions">
      <button class="btn" type="submit"><?php echo ($action === 'edit') ? 'Lưu thay đổi' : 'Tạo sản phẩm'; ?></button>
      <a class="btn-secondary" href="products.php">Hủy</a>
    </div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
