CREATE DATABASE IF NOT EXISTS multivendor_shop
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE multivendor_shop;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer', 'seller', 'admin') NOT NULL DEFAULT 'customer',
  shop_name VARCHAR(150) DEFAULT NULL,
  is_approved TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  slug VARCHAR(120) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  image_path VARCHAR(255) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_product (user_id, product_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  shipping_address TEXT NOT NULL,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'COD',
  status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  seller_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  item_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_oi_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Seed categories
INSERT INTO categories (name, slug) VALUES
  ('Electronics', 'electronics'),
  ('Fashion', 'fashion'),
  ('Home & Living', 'home-living'),
  ('Books', 'books');

-- Seed accounts (password for ALL seeded accounts: Password123!)
-- Hash generated via password_hash('Password123!', PASSWORD_DEFAULT)
INSERT INTO users (name, email, password_hash, role, shop_name, is_approved) VALUES
  ('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 1),
  ('Aria Seller', 'seller@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', 'Aria Goods', 1),
  ('Sam Customer', 'customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, 1);

-- Seed sample products (multiple items per category, in INR)
INSERT INTO products (seller_id, category_id, title, description, price, stock, image_path, is_active) VALUES
  -- Electronics (category_id = 1)
  (2, 1, 'Wireless ANC Headphones', 'Over-ear Bluetooth headphones with 30-hour battery life and active noise cancellation.', 2999.00, 15, NULL, 1),
  (2, 1, 'Smart Fitness Watch', '1.4-inch AMOLED display, heart-rate & SpO2 tracking, 7-day battery life.', 2499.00, 20, NULL, 1),
  (2, 1, 'Portable Bluetooth Speaker', 'Compact waterproof speaker with deep bass and 12-hour playtime.', 1499.00, 30, NULL, 1),
  (2, 1, 'Wireless Mouse & Keyboard Combo', 'Ergonomic 2.4GHz wireless combo with silent keys for study and work.', 1199.00, 25, NULL, 1),
  (2, 1, '65W Fast USB-C Charger', 'Compact GaN wall charger compatible with laptops, tablets, and phones.', 1699.00, 40, NULL, 1),

  -- Fashion (category_id = 2)
  (2, 2, 'Classic Cotton T-Shirt', 'Breathable 100% combed cotton crew-neck t-shirt for everyday wear.', 499.00, 50, NULL, 1),
  (2, 2, 'Slim Fit Denim Jeans', 'Stretchable mid-rise blue denim jeans with durable stitching.', 1499.00, 35, NULL, 1),
  (2, 2, 'Canvas Casual Sneakers', 'Lightweight lace-up sneakers with cushioned insole.', 1799.00, 22, NULL, 1),
  (2, 2, 'Minimalist Leather Wallet', 'Slim bifold wallet with RFID protection and 6 card slots.', 699.00, 45, NULL, 1),
  (2, 2, 'College Daypack Backpack', 'Water-resistant 25L backpack with padded laptop compartment.', 1299.00, 28, NULL, 1),

  -- Home & Living (category_id = 3)
  (2, 3, 'Minimalist Desk Lamp', 'Warm LED study lamp with touch dimmer and adjustable neck.', 1299.00, 25, NULL, 1),
  (2, 3, 'Ceramic Coffee Mug Set (2 pcs)', 'Handcrafted 350ml stoneware mugs, microwave and dishwasher safe.', 599.00, 40, NULL, 1),
  (2, 3, 'Insulated Steel Water Bottle', '750ml double-wall vacuum flask keeps drinks cold for 24h or hot for 12h.', 799.00, 60, NULL, 1),
  (2, 3, 'Memory Foam Cushion Pillow', 'Soft orthopedic backrest and seating cushion for study chairs.', 999.00, 18, NULL, 1),
  (2, 3, 'Tabletop Wooden Organizer', 'Multi-slot desk caddy for pens, notebooks, and mobile phone.', 649.00, 32, NULL, 1),

  -- Books (category_id = 4)
  (2, 4, 'Clean PHP Handbook', 'Practical guide to PDO, security, and modern web architecture.', 599.00, 40, NULL, 1),
  (2, 4, 'Mastering SQL & Databases', 'Beginner-to-intermediate workbook covering joins, indexes, and normalization.', 699.00, 35, NULL, 1),
  (2, 4, 'JavaScript Essentials', 'Hands-on guide to ES6+, DOM manipulation, and async programming.', 549.00, 30, NULL, 1),
  (2, 4, 'Web Design with HTML & CSS', 'Build responsive, accessible websites with Flexbox and Grid.', 499.00, 45, NULL, 1),
  (2, 4, 'Data Structures Made Simple', 'Illustrated textbook for college students preparing for exams and interviews.', 649.00, 28, NULL, 1);
