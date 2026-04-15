<?php
/**
 * Database Installation Script
 * Run this once to create all tables
 */

$host = 'localhost:3307';
$user = 'root';
$pass = '123456';
$dbname = 'koperasi_sekolah_system';

echo "<h2>School Cooperative - Database Installation</h2>";

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<p>Connected to MySQL server.</p>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    echo "<p>Database '$dbname' created/verified.</p>";
    
    // Select database
    $pdo->exec("USE `$dbname`");
    
    // Drop existing tables
    $pdo->exec("DROP TABLE IF EXISTS sale_items");
    $pdo->exec("DROP TABLE IF EXISTS sales");
    $pdo->exec("DROP TABLE IF EXISTS products");
    $pdo->exec("DROP TABLE IF EXISTS categories");
    $pdo->exec("DROP TABLE IF EXISTS users");
    echo "<p>Old tables dropped.</p>";
    
    // Create users table
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
        status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "<p>Table 'users' created.</p>";
    
    // Create categories table
    $pdo->exec("CREATE TABLE categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "<p>Table 'categories' created.</p>";
    
    // Create products table
    $pdo->exec("CREATE TABLE products (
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
    )");
    echo "<p>Table 'products' created.</p>";
    
    // Create sales table
    $pdo->exec("CREATE TABLE sales (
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
    )");
    echo "<p>Table 'sales' created.</p>";
    
    // Create sale_items table
    $pdo->exec("CREATE TABLE sale_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");
    echo "<p>Table 'sale_items' created.</p>";
    
    // Insert default users (Password: 123456)
    $password_hash = password_hash('123456', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, password, full_name, role, status) VALUES
        ('admin', '$password_hash', 'Administrator', 'admin', 'active'),
        ('teacher1', '$password_hash', 'John Smith', 'teacher', 'active'),
        ('student1', '$password_hash', 'Alice Johnson', 'student', 'active')
    ");
    echo "<p>Default users created.</p>";
    
    // Insert categories
    $pdo->exec("INSERT INTO categories (name, description) VALUES
        ('Food', 'Food and snacks'),
        ('Beverages', 'Drinks and water'),
        ('Stationery', 'Stationery and school supplies'),
        ('Clothing', 'School uniforms and accessories'),
        ('Books', 'Exercise books and reference books')
    ");
    echo "<p>Categories created.</p>";
    
    // Insert products
    $pdo->exec("INSERT INTO products (product_code, product_name, price, stock, category_id) VALUES
        ('PRD001', 'Fried Rice', 3.50, 50, 1),
        ('PRD002', 'Fried Noodles', 4.00, 30, 1),
        ('PRD003', 'Sandwich', 2.00, 40, 1),
        ('PRD004', 'Chocolate Milk', 2.50, 100, 2),
        ('PRD005', 'Orange Juice', 2.00, 80, 2),
        ('PRD006', 'Mineral Water', 1.50, 200, 2),
        ('PRD007', 'Blue Pen', 1.20, 150, 3),
        ('PRD008', '2B Pencil', 0.80, 200, 3),
        ('PRD009', 'A4 Notebook', 3.00, 100, 3),
        ('PRD010', '30cm Ruler', 1.50, 80, 3),
        ('PRD011', 'Sports Shirt', 25.00, 50, 4),
        ('PRD012', 'Sports Pants', 20.00, 50, 4),
        ('PRD013', 'School Socks', 5.00, 100, 4),
        ('PRD014', 'Math Workbook', 8.50, 30, 5),
        ('PRD015', 'Science Workbook', 8.50, 30, 5)
    ");
    echo "<p>Products created.</p>";
    
    echo "<hr>";
    echo "<h3 style='color: green;'>Installation Complete!</h3>";
    echo "<p><strong>Demo Accounts (Password: 123456)</strong></p>";
    echo "<ul>";
    echo "<li>Admin: admin / 123456</li>";
    echo "<li>Teacher: teacher1 / 123456</li>";
    echo "<li>Student: student1 / 123456</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='font-size: 18px; color: blue;'>Go to Login Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
