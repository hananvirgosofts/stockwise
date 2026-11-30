-- StockWise inventory database
-- Import in phpMyAdmin, or run: mysql -u root < sql/stockwise.sql
-- Re-importing drops and recreates the stockwise database.
--
-- Demo accounts:
--   Administrator: admin@stockwise.test / admin123
--   Inventory staff: staff@stockwise.test / staff123

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS stockwise;
CREATE DATABASE stockwise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stockwise;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    min_stock INT UNSIGNED NOT NULL DEFAULT 0,
    unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NULL,
    type ENUM('in', 'out') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transactions_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_transactions_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL,
    INDEX idx_transactions_created (created_at)
) ENGINE=InnoDB;

INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES
    (1, 'Ali Raza', 'admin@stockwise.test', '$2y$12$uCojVS1U2EiIqERp7dzEq.SUldyyzQLWvzYOcoJwh/oJE1C.WIhqy', 'admin', '2026-09-01 09:00:00'),
    (2, 'Sana Iqbal', 'staff@stockwise.test', '$2y$12$PJpQFnEAX5bpNX0MXOIDVOLLxT3tChbNkG0pZQrhSGSV4l9yZUCBa', 'staff', '2026-09-01 09:10:00');

INSERT INTO categories (id, name, description) VALUES
    (1, 'Stationery', 'Paper, pens, and classroom supplies'),
    (2, 'Lab Supplies', 'Consumables used in university laboratories'),
    (3, 'Electronics', 'Cables and small computer accessories'),
    (4, 'Cleaning', 'Sanitizer and general cleaning items');

INSERT INTO suppliers (id, company_name, contact_person, phone, email, address, created_at) VALUES
    (1, 'Bhakkar Office Mart', 'Hassan Raza', '0453-920014', 'orders@bhakkarofficemart.test', 'College Road, Bhakkar', '2026-09-05 10:00:00'),
    (2, 'Punjab Lab Traders', 'Ayesha Khan', '0453-511208', 'sales@punjablabtraders.test', 'GT Road, Darya Khan', '2026-09-05 10:15:00'),
    (3, 'TechHouse Supplies', 'Bilal Ahmed', '0300-1234567', 'hello@techhouse.test', 'Satellite Town, Bhakkar', '2026-09-06 11:00:00');

-- Current quantities match the stock movements inserted below.
INSERT INTO products (id, category_id, supplier_id, name, code, unit_price, quantity, min_stock, unit, created_at) VALUES
    (1, 1, 1, 'A4 Paper Ream', 'STAT-001', 850.00, 40, 15, 'ream', '2026-10-02 09:15:00'),
    (2, 1, 1, 'Ballpoint Pens Box', 'STAT-002', 320.00, 8, 20, 'box', '2026-10-03 10:00:00'),
    (3, 2, 2, 'Disposable Gloves', 'LAB-001', 1450.00, 5, 12, 'box', '2026-10-05 09:40:00'),
    (4, 2, 2, 'Glass Beaker 250ml', 'LAB-002', 280.00, 30, 10, 'pcs', '2026-10-06 12:00:00'),
    (5, 3, 3, 'USB-C Cable', 'ELEC-001', 650.00, 4, 8, 'pcs', '2026-10-08 14:25:00'),
    (6, 4, 1, 'Hand Sanitizer 500ml', 'CLN-001', 420.00, 25, 10, 'bottle', '2026-10-09 11:30:00'),
    (7, 1, 1, 'Whiteboard Marker', 'STAT-003', 90.00, 14, 15, 'pcs', '2026-10-11 09:00:00'),
    (8, 3, 3, 'Ethernet Cable 2m', 'ELEC-002', 550.00, 16, 6, 'pcs', '2026-11-04 10:20:00');

INSERT INTO transactions (product_id, user_id, supplier_id, type, quantity, note, created_at) VALUES
    (1, 1, 1, 'in', 50, 'Opening purchase', '2026-10-02 09:15:00'),
    (1, 2, NULL, 'out', 10, 'Issued to admin office', '2026-10-20 11:05:00'),
    (2, 1, 1, 'in', 24, 'Opening purchase', '2026-10-03 10:00:00'),
    (2, 2, NULL, 'out', 16, 'Issued to exam cell', '2026-11-02 13:20:00'),
    (3, 1, 2, 'in', 18, 'Lab order', '2026-10-05 09:40:00'),
    (3, 2, NULL, 'out', 13, 'Issued to chemistry lab', '2026-11-10 15:10:00'),
    (4, 1, 2, 'in', 36, 'Opening purchase', '2026-10-06 12:00:00'),
    (4, 2, NULL, 'out', 6, 'Issued to physics lab', '2026-10-28 10:15:00'),
    (5, 1, 3, 'in', 12, 'Opening purchase', '2026-10-08 14:25:00'),
    (5, 2, NULL, 'out', 8, 'Issued to computer lab', '2026-11-12 09:50:00'),
    (6, 1, 1, 'in', 30, 'Opening purchase', '2026-10-09 11:30:00'),
    (6, 1, NULL, 'out', 5, 'Washroom refill', '2026-11-01 16:00:00'),
    (7, 1, 1, 'in', 20, 'Opening purchase', '2026-10-11 09:00:00'),
    (7, 2, NULL, 'out', 6, 'Issued to classrooms', '2026-11-08 12:40:00'),
    (8, 1, 3, 'in', 16, 'Network lab stock', '2026-11-04 10:20:00');
