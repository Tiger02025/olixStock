-- OLIX STOCK Database Schema
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS olix_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE olix_stock;

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    category ENUM('PHONES', 'LAPTOPS', 'TABLETS', 'ACCESSORIES', 'OTHER') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    serial_prefix VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales table
CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    client_name VARCHAR(255) NOT NULL,
    client_tel VARCHAR(20) NOT NULL,
    serial_number VARCHAR(100),
    buyer_nid VARCHAR(50),
    price DECIMAL(10,2) NOT NULL,
    status ENUM('SOLD', 'PENDING', 'RETURNED') NOT NULL DEFAULT 'PENDING',
    sale_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Seed sample products (Rwandan context)
INSERT INTO products (name, category, price, quantity, serial_prefix) VALUES
;

-- Seed sample sales (Rwandan names, +250 numbers)
INSERT INTO sales (product_id, product_name, client_name, client_tel, serial_number, buyer_nid, price, status, sale_date) VALUES

;
