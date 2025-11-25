
CREATE DATABASE IF NOT EXISTS clothing_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clothing_shop;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  sku VARCHAR(100) NOT NULL UNIQUE,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  sale_price DECIMAL(10,2) NULL,
  size VARCHAR(50),
  category VARCHAR(100),
  subcategory VARCHAR(100),
  description TEXT,
  image_url VARCHAR(255),
  featured BOOLEAN DEFAULT 0,
  in_stock INT DEFAULT 0,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  size VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY unique_cart_item (user_id, product_id, size)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status VARCHAR(50) DEFAULT 'pending',
  shipping_address TEXT,
  phone VARCHAR(20),
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  size VARCHAR(50),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO products (name, sku, price, sale_price, size, category, subcategory, description, image_url, featured, in_stock)
VALUES
('Áo Polo Nam Cổ Điển', 'POLO-001', 599000, 449000, 'M,L,XL', 'Áo', 'Áo Polo', 'Áo polo nam với chất liệu cotton cao cấp, thoáng mát và bền màu.', 'https://picsum.photos/seed/polo001/640/480', 1, 50),
('Quần Tây Nam Slim Fit', 'PANT-001', 899000, 699000, '28,30,32,34', 'Quần', 'Quần Tây', 'Quần tây nam slim fit, form dáng đẹp, phù hợp công sở.', 'https://picsum.photos/seed/pant001/640/480', 1, 30),
('Áo Sơ Mi Nam Dài Tay', 'SHIRT-001', 799000, NULL, 'M,L,XL', 'Áo', 'Áo Sơ Mi', 'Áo sơ mi nam dài tay, chất liệu vải mềm mại, không nhăn.', 'https://picsum.photos/seed/shirt001/640/480', 0, 25),
('Quần Jeans Nam', 'JEAN-001', 1299000, 999000, '28,30,32,34,36', 'Quần', 'Quần Jeans', 'Quần jeans nam chất lượng cao, co giãn tốt.', 'https://picsum.photos/seed/jean001/640/480', 1, 40),
('Áo Thun Nam Cơ Bản', 'TEE-001', 299000, 199000, 'S,M,L,XL', 'Áo', 'Áo Thun', 'Áo thun nam cơ bản, chất liệu cotton 100%, thoáng mát.', 'https://picsum.photos/seed/tee001/640/480', 0, 60),
('Áo Khoác Nam', 'JACKET-001', 1599000, 1199000, 'M,L,XL', 'Áo', 'Áo Khoác', 'Áo khoác nam chống nước, giữ ấm tốt.', 'https://picsum.photos/seed/jacket001/640/480', 1, 20)
ON DUPLICATE KEY UPDATE name=VALUES(name);
