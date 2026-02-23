-- ============================================
-- Database: db_fustal_bajjar
-- Full schema for Fustal Bajjar / FutsalBazar
-- ============================================

DROP DATABASE IF EXISTS db_fustal_bajjar;
CREATE DATABASE db_fustal_bajjar
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE db_fustal_bajjar;

-- ============================================
-- 1) USERS
-- ============================================
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  role ENUM('USER','ADMIN') NOT NULL DEFAULT 'USER',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- 2) CATEGORIES
-- ============================================
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- 3) PRODUCTS
-- category is stored as category name (string)
-- because your project uses products.category = categories.name
-- ============================================
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  sizes VARCHAR(255) NOT NULL,           -- CSV sizes like "39,40,41" or "S,M,XL"
  description TEXT DEFAULT NULL,
  image VARCHAR(255) NOT NULL DEFAULT 'no-image.png',
  is_active TINYINT(1) NOT NULL DEFAULT 1,  -- for soft delete/hide products
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_category (category),
  INDEX idx_is_active (is_active)
) ENGINE=InnoDB;

-- ============================================
-- 4) CART
-- ============================================
CREATE TABLE cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  size VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_cart_user (user_id),
  INDEX idx_cart_product (product_id),

  CONSTRAINT fk_cart_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT fk_cart_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 5) ORDERS
-- payment_method: COD or ESEWA etc (you use COD)
-- payment_status: UNPAID/PAID (COD usually UNPAID)
-- status: Pending/Processing/Shipped/Delivered/Cancelled
-- ============================================
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  delivery_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_method VARCHAR(30) NOT NULL DEFAULT 'COD',
  payment_status VARCHAR(20) NOT NULL DEFAULT 'UNPAID',
  status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_orders_user (user_id),
  INDEX idx_orders_status (status),

  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 6) ORDER ITEMS
-- IMPORTANT: ON DELETE RESTRICT so product can't be deleted
-- (keeps order history safe)
-- ============================================
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  size VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_oi_order (order_id),
  INDEX idx_oi_product (product_id),

  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 7) WISHLIST
-- ============================================
CREATE TABLE wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY uq_wishlist (user_id, product_id),

  CONSTRAINT fk_wishlist_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

  CONSTRAINT fk_wishlist_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 8) PAYMENTS (optional, kept for future)
-- ============================================
CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  gateway VARCHAR(50) NOT NULL DEFAULT 'COD',
  txn_id VARCHAR(100) DEFAULT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_pay_order (order_id),

  CONSTRAINT fk_payments_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- DEFAULT CATEGORIES
-- ============================================
INSERT INTO categories (name) VALUES
('Shoes'),
('Jerseys'),
('Socks'),
('Accessories');

-- ============================================
-- DEMO ADMIN USER
-- Password: Admin@123
-- ============================================
INSERT INTO users (name, email, password_hash, phone, address, role)
VALUES
('Admin', 'admin@fustalbajjar.com',
 '$2y$10$FLmxflJxYjWcJWU0aLF0X.FiMnGel5ibipqeGOigROfZnK61AThve',
 '', '', 'ADMIN');

-- ============================================
-- DEMO NORMAL USER
-- Password: User@123
-- ============================================
INSERT INTO users (name, email, password_hash, phone, address, role)
VALUES
('Test User', 'user@test.com',
 '$2y$10$GsX/Qt3cb33RNzq6TphkP.PfuIPYcsZTecjM4izUvu70ZVVtqI5yO',
 '', '', 'USER');

-- ============================================
-- OPTIONAL: sample product (you can delete later)
-- ============================================
INSERT INTO products (name, category, price, discount, stock, sizes, description, image, is_active)
VALUES
('Sample Futsal Shoe', 'Shoes', 4500, 500, 10, '39,40,41,42,43',
 'Demo product for testing only.', 'no-image.png', 1);