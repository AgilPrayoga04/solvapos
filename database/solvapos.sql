CREATE DATABASE IF NOT EXISTS solvapos_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE solvapos_db;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner', 'cashier') NOT NULL DEFAULT 'cashier',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  sku VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  unit VARCHAR(24) NOT NULL DEFAULT 'pcs',
  image_url VARCHAR(500) NULL,
  cost_price INT UNSIGNED NOT NULL DEFAULT 0,
  sell_price INT UNSIGNED NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  min_stock INT UNSIGNED NOT NULL DEFAULT 5,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_products_name (name),
  INDEX idx_products_stock (stock, min_stock)
) ENGINE=InnoDB;

CREATE TABLE sales (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_code VARCHAR(32) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  customer_name VARCHAR(80) NOT NULL DEFAULT 'Umum',
  payment_method ENUM('cash', 'qris', 'transfer') NOT NULL DEFAULT 'cash',
  subtotal INT UNSIGNED NOT NULL,
  discount INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NOT NULL,
  paid_amount INT UNSIGNED NOT NULL,
  change_amount INT UNSIGNED NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_sales_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name_snapshot VARCHAR(120) NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  unit_cost INT UNSIGNED NOT NULL DEFAULT 0,
  qty INT UNSIGNED NOT NULL,
  line_total INT UNSIGNED NOT NULL,
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('sale', 'restock', 'adjustment') NOT NULL,
  qty_change INT NOT NULL,
  stock_after INT NOT NULL,
  reference_code VARCHAR(40) NULL,
  note VARCHAR(180) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stock_movements_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_movements_product_date (product_id, created_at)
) ENGINE=InnoDB;

-- Akun default untuk demo lokal:
-- owner / admin123
-- kasir / kasir123
INSERT INTO users (name, username, password_hash, role) VALUES
('Agil Prayoga (Pemilik)', 'owner', '$2y$10$7yoMr76Ku9xcHoXkua627eSIAAo7ptucAK05DL/TpsYyDgZN3WE62', 'owner'),
('Kasir Kedai', 'kasir', '$2y$10$bRK9Vd8DRwD95gUK.FgmEuBjNa1XlMR3Qm3jFMZ6d3bYRV/7jITHW', 'cashier');

INSERT INTO categories (name) VALUES
('Minuman'),
('Makanan'),
('Snack'),
('Bahan Tambahan');

INSERT INTO products (category_id, sku, name, unit, image_url, cost_price, sell_price, stock, min_stock) VALUES
(1, 'MNM-001', 'Kopi Susu Gula Aren', 'cup', 'assets/img/menu/mnm-001.jpg', 8000, 18000, 35, 10),
(1, 'MNM-002', 'Americano Dingin', 'cup', 'assets/img/menu/mnm-002.jpg', 6000, 15000, 28, 8),
(1, 'MNM-003', 'Iced Lemon Tea', 'cup', 'assets/img/menu/mnm-003.jpg', 2500, 8000, 42, 10),
(1, 'MNM-004', 'Matcha Latte', 'cup', 'assets/img/menu/mnm-004.jpg', 10000, 22000, 4, 8),
(2, 'MKN-001', 'Nasi Goreng Kampung', 'porsi', 'assets/img/menu/mkn-001.jpg', 12000, 22000, 18, 5),
(2, 'MKN-002', 'Mie Tek-Tek Pedas', 'porsi', 'assets/img/menu/mkn-002.jpg', 10000, 18000, 14, 5),
(2, 'MKN-003', 'French Toast Caramel', 'porsi', 'assets/img/menu/mkn-003.jpg', 8000, 24000, 3, 6),
(3, 'SNK-001', 'Truffle Parmesan Fries', 'porsi', 'assets/img/menu/snk-001.jpg', 7000, 18000, 22, 6),
(3, 'SNK-002', 'Butter Croissant', 'pcs', 'assets/img/menu/snk-002.jpg', 9000, 20000, 16, 5),
(4, 'BHN-001', 'Extra Shot Espresso', 'shot', 'assets/img/menu/bhn-001.jpg', 3000, 6000, 50, 10);
