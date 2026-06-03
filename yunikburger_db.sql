-- ================================================================
--  Yunik Burger POS — Database (Final Clean Version)
--  Removed: opening_counts table (shift.php removed)
-- ================================================================

CREATE DATABASE IF NOT EXISTS yunikburger_db;
USE yunikburger_db;

-- ── Users ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    fullname   VARCHAR(100)  NOT NULL,
    username   VARCHAR(50)   UNIQUE NOT NULL,
    password   VARCHAR(255)  NOT NULL,
    role       VARCHAR(20)   DEFAULT 'staff',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Products ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    category   VARCHAR(50)   NOT NULL,
    price      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock      INT           DEFAULT 0,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Sales ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sales (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    shift_id   INT           DEFAULT 1,
    product_id INT           NOT NULL,
    quantity   INT           NOT NULL,
    total      DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ── Closing Counts (staff inventory record) ────────────────────
CREATE TABLE IF NOT EXISTS closing_counts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    shift_id   INT DEFAULT 1,
    product_id INT NOT NULL,
    quantity   INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ================================================================
--  DEFAULT ACCOUNTS
-- ================================================================
INSERT INTO users (fullname, username, password, role) VALUES
('Owner', 'owner', MD5('admin123'), 'owner');

-- ================================================================
--  INGREDIENTS
-- ================================================================
INSERT INTO products (name, category, price, stock) VALUES
('Burger Buns',       'Ingredients', 0.00, 200),
('Footlong Buns',     'Ingredients', 0.00, 100),
('Patty',             'Ingredients', 0.00, 150),
('Ham',               'Ingredients', 0.00, 100),
('Bacon',             'Ingredients', 0.00,  80),
('Egg',               'Ingredients', 0.00, 120),
('Cheese',            'Ingredients', 0.00, 200),
('Lettuce',           'Ingredients', 0.00, 150),
('Tomato',            'Ingredients', 0.00, 150),
('Cucumber',          'Ingredients', 0.00, 100),
('Pineapple',         'Ingredients', 0.00,  80),
('Mayonnaise',        'Ingredients', 0.00,  50),
('Ketchup',           'Ingredients', 0.00,  50),
('Powder Cheese',     'Ingredients', 0.00,  40),
('Sour Cream',        'Ingredients', 0.00,  40),
('Barbeque Sauce',    'Ingredients', 0.00,  40),
('Oil',               'Ingredients', 0.00,  30),
('Fries (raw)',       'Ingredients', 0.00, 200),
('Water',             'Ingredients', 0.00, 100),
('Footlong',          'Ingredients', 0.00, 100),
('Coke (stock)',      'Ingredients', 0.00, 100),
('Mountain Dew (stock)', 'Ingredients', 0.00, 100),
('Mineral Water (stock)', 'Ingredients', 0.00, 100),

-- ================================================================
--  PACKAGING
-- ================================================================
('Burger Wrapper',    'Packaging', 0.00, 500),
('Footlong Wrapper',  'Packaging', 0.00, 300),
('Kraft Paper Bag',   'Packaging', 0.00, 400),
('Plastic Bag',       'Packaging', 0.00, 600),

-- ================================================================
--  MENU — Best Sellers
-- ================================================================
('Burger w/ Bacon',     'Best Sellers',  89.00, 50),
('Burger w/ Pineapple', 'Best Sellers',  89.00, 50),
('Burger w/ Fries',     'Best Sellers',  99.00, 50),

-- ================================================================
--  MENU — Buy 1 Take 1
-- ================================================================
('Hamburger (B1T1)',    'Buy 1 Take 1', 120.00, 30),
('Cheeseburger (B1T1)', 'Buy 1 Take 1', 140.00, 30),
('Footlong (B1T1)',     'Buy 1 Take 1', 150.00, 30),

-- ================================================================
--  MENU — Solo Orders
-- ================================================================
('Burger w/ Egg',            'Solo Orders',  75.00, 50),
('Double Burger',            'Solo Orders',  99.00, 50),
('Double Burger w/ Cheese',  'Solo Orders', 109.00, 50),
('Ham and Egg',              'Solo Orders',  79.00, 50),
('Solo Fries',               'Solo Orders',  45.00, 80),

-- ================================================================
--  MENU — Beverages
-- ================================================================
('Coke',          'Beverages', 35.00, 100),
('Mountain Dew',  'Beverages', 35.00, 100),
('Mineral Water', 'Beverages', 25.00, 100),

-- ================================================================
--  MENU — Add-Ons
-- ================================================================
('Supreme Patty (Add-on)', 'Add-Ons', 30.00, 100),
('Cheese (Add-on)',        'Add-Ons', 15.00, 200),
('Egg (Add-on)',           'Add-Ons', 15.00, 150);

-- ================================================================
--  Additional ingredient fixes
--  Run these if you already imported the previous database.sql
-- ================================================================

-- Rename 'Patty'    to 'Regular Patty'
UPDATE products SET name = 'Regular Patty' WHERE name = 'Patty' AND category = 'Ingredients';

-- Add Supreme Patty as ingredient if not exists
INSERT INTO products (name, category, price, stock)
SELECT 'Supreme Patty', 'Ingredients', 0.00, 100
WHERE NOT EXISTS (
    SELECT 1 FROM products WHERE name = 'Supreme Patty' AND category = 'Ingredients'
);