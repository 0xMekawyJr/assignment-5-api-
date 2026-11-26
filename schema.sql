CREATE DATABASE IF NOT EXISTS store_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE store_db;

CREATE TABLE IF NOT EXISTS suppliers (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NULL,
  phone      VARCHAR(30)  NULL,
  address    VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  price       DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantity    INT NOT NULL DEFAULT 0,
  supplier_id INT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL AFTER supplier_id;

INSERT INTO suppliers (name, email, phone, address) VALUES
 ('Alex Trading', 'info@alextrading.com', '0100000001', 'Alexandria, Egypt'),
 ('Cairo Supplies', 'sales@cairosupplies.com', '0100000002', 'Cairo, Egypt');
INSERT INTO products (name, description, price, quantity, supplier_id) VALUES
 ('Notebook', 'A4 notebook, 100 pages', 25.50, 200, 1),
 ('Pen Pack', 'Pack of 10 blue pens', 40.00, 150, 2);
