<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $category = $_POST['category'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $serial_prefix = trim($_POST['serial_prefix']);

    $stmt = $pdo->prepare("INSERT INTO products (name, category, price, quantity, serial_prefix) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $category, $price, $quantity, $serial_prefix]);

    flash('Product added successfully', 'success');
    header('Location: stock.php');
    exit;
}

flash('Invalid request', 'error');
header('Location: stock.php');
exit;
