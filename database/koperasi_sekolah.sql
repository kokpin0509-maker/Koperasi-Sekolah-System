-- School Cooperative Database

CREATE DATABASE IF NOT EXISTS koperasi_sekolah;
USE koperasi_sekolah;

-- Drop existing tables (in correct order due to foreign keys)
DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    category_id INT,
    image VARCHAR(255),
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Sales table
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    cashier_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'ewallet') NOT NULL DEFAULT 'cash',
    payment_amount DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (cashier_id) REFERENCES users(id)
);

-- Sale items table
CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Insert default users
-- admin password: admin
-- teacher1 password: teacher
-- student1 password: student
INSERT INTO users (username, password, full_name, role, status) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZRGdjGj/n3.aWry/h5jhOBBlgP9Gm', 'Administrator', 'admin', 'active'),
('teacher1', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQbLgtnOoNFMpH5F5bz6VKHWqB1Ibe', 'John Smith', 'teacher', 'active'),
('student1', '$2y$10$XQxBtq.3tr1zt6clNPIxN.ckjv6Rn1D6Fq4iZBTGOC7GQz7P6JKGK', 'Alice Johnson', 'student', 'active');

-- Insert categories
INSERT INTO categories (name, description) VALUES
('Food', 'Food and snacks'),
('Beverages', 'Drinks and water'),
('Stationery', 'Stationery and school supplies'),
('Clothing', 'School uniforms and accessories'),
('Books', 'Exercise books and reference books');

-- Insert sample products
INSERT INTO products (product_code, product_name, price, stock, category_id, image) VALUES
('PRD001', 'Fried Rice', 3.50, 50, 1, NULL),
('PRD002', 'Fried Noodles', 4.00, 30, 1, NULL),
('PRD003', 'Sandwich', 2.00, 40, 1, NULL),
('PRD004', 'Chocolate Milk', 2.50, 100, 2, NULL),
('PRD005', 'Orange Juice', 2.00, 80, 2, NULL),
('PRD006', 'Mineral Water', 1.50, 200, 2, NULL),
('PRD007', 'Blue Pen', 1.20, 150, 3, NULL),
('PRD008', '2B Pencil', 0.80, 200, 3, NULL),
('PRD009', 'A4 Notebook', 3.00, 100, 3, NULL),
('PRD010', '30cm Ruler', 1.50, 80, 3, NULL),
('PRD011', 'Sports Shirt', 25.00, 50, 4, NULL),
('PRD012', 'Sports Pants', 20.00, 50, 4, NULL),
('PRD013', 'School Socks', 5.00, 100, 4, NULL),
('PRD014', 'Math Workbook', 8.50, 30, 5, NULL),
('PRD015', 'Science Workbook', 8.50, 30, 5, NULL);

-- Insert sample sales
INSERT INTO sales (invoice_number, user_id, cashier_id, total_amount, payment_method, payment_amount, change_amount, notes, created_at) VALUES
('INV-20260115-001', 3, 1, 12.00, 'cash', 15.00, 3.00, 'Lunch purchase', '2026-01-15 12:30:00'),
('INV-20260116-001', 3, 2, 8.50, 'ewallet', 8.50, 0.00, '', '2026-01-16 10:15:00'),
('INV-20260117-001', 3, 1, 25.00, 'card', 25.00, 0.00, 'Sports shirt purchase', '2026-01-17 14:00:00'),
('INV-20260118-001', 3, 2, 5.70, 'cash', 10.00, 4.30, '', '2026-01-18 09:30:00'),
('INV-20260119-001', 3, 1, 15.00, 'cash', 20.00, 5.00, '', '2026-01-19 11:45:00');

-- Insert sample sale items
INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES
(1, 1, 2, 3.50, 7.00),
(1, 4, 2, 2.50, 5.00),
(2, 14, 1, 8.50, 8.50),
(3, 11, 1, 25.00, 25.00),
(4, 7, 3, 1.20, 3.60),
(4, 8, 2, 0.80, 1.60),
(4, 6, 1, 1.50, 1.50),
(5, 2, 2, 4.00, 8.00),
(5, 5, 2, 2.00, 4.00),
(5, 9, 1, 3.00, 3.00);
