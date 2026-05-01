<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        flash('Invalid request', 'error');
        header('Location: index.php');
        exit;
    }
    
    $product_id = (int)$_POST['product_id'];
    $client_name = trim($_POST['client_name']);
    $client_tel = trim($_POST['client_tel']);
    $serial_number = trim($_POST['serial_number'] ?? '');
    $buyer_nid = trim($_POST['buyer_nid'] ?? '');
    $price = (float)$_POST['price'];
    $status = $_POST['status'];
    $sale_date = $_POST['sale_date'];

    // Get product name for record keeping
    $productStmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
    $productStmt->execute([$product_id]);
    $product = $productStmt->fetch();

    if (!$product) {
        flash('Product not found', 'error');
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO sales (product_id, product_name, client_name, client_tel, serial_number, buyer_nid, price, status, sale_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$product_id, $product['name'], $client_name, $client_tel, $serial_number, $buyer_nid, $price, $status, $sale_date]);

    flash('Sale added successfully', 'success');
    $redirect = $_POST['redirect'] ?? 'index.php';
    header("Location: $redirect");
    exit;
}

flash('Invalid request', 'error');
header('Location: index.php');
exit;
