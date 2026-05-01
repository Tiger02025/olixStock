<?php
require 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $id = (int)$_POST['product_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        flash('Product not found', 'error');
        header('Location: stock.php');
        exit;
    }
    
    // Move to recycle bin
    $stmt = $pdo->prepare("INSERT INTO recycle_bin (type, item_id, name, category, price, quantity, serial_prefix, created_at) VALUES ('product', ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$product['id'], $product['name'], $product['category'], $product['price'], $product['quantity'], $product['serial_prefix'], $product['created_at']]);
    
    // Delete from products
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    
    flash('Product moved to recycle bin', 'success');
    header('Location: stock.php');
    exit;
}

flash('Invalid request', 'error');
header('Location: stock.php');
exit;