<?php
require 'auth.php';

// Handle form submission for updating product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $id = (int)$_POST['product_id'];
    $name = trim($_POST['name']);
    $category = $_POST['category'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $serial_prefix = trim($_POST['serial_prefix']);

    $stmt = $pdo->prepare("UPDATE products SET name = ?, category = ?, price = ?, quantity = ?, serial_prefix = ? WHERE id = ?");
    $stmt->execute([$name, $category, $price, $quantity, $serial_prefix, $id]);

    flash('Product updated successfully', 'success');
    header('Location: stock.php');
    exit;
}

// Handle GET request to show edit form
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        flash('Product not found', 'error');
        header('Location: stock.php');
        exit;
    }
} else {
    flash('Invalid request', 'error');
    header('Location: stock.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - OLIX STOCK</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1 id="olixTitle" style="cursor: pointer; user-select: none;">OLIX STOCK</h1>
        <div class="nav-links">
            <a href="index.php">Sales</a>
            <a href="stock.php" class="active">Stock</a>
            <a href="buys.php">Buys</a>
            <a href="report.php">Report</a>
        </div>
        <div class="nav-links" style="margin-left: auto;">
            <a href="?logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Edit Product</h2>
            <form method="POST">
                <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" class="form-control" value="<?= e($product['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="">Select category...</option>
                            <option value="PHONES" <?= $product['category'] === 'PHONES' ? 'selected' : '' ?>>PHONES</option>
                            <option value="LAPTOPS" <?= $product['category'] === 'LAPTOPS' ? 'selected' : '' ?>>LAPTOPS</option>
                            <option value="TABLETS" <?= $product['category'] === 'TABLETS' ? 'selected' : '' ?>>TABLETS</option>
                            <option value="ACCESSORIES" <?= $product['category'] === 'ACCESSORIES' ? 'selected' : '' ?>>ACCESSORIES</option>
                            <option value="OTHER" <?= $product['category'] === 'OTHER' ? 'selected' : '' ?>>OTHER</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?= e($product['price']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" class="form-control" value="<?= e($product['quantity']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Serial Prefix</label>
                        <input type="text" name="serial_prefix" class="form-control" value="<?= e($product['serial_prefix']) ?>" placeholder="e.g., ABC123">
                    </div>
                </div>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Update Product</button>
                    <a href="stock.php" class="btn btn-secondary" style="flex: 1;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Flash auto-dismiss
        setTimeout(() => {
            const flash = document.querySelector('.flash');
            if (flash) flash.remove();
        }, 3000);

        // 7-click secret to recycle bin
        let clickCount = 0;
        document.getElementById('olixTitle').addEventListener('click', () => {
            clickCount++;
            if (clickCount >= 7) {
                window.location.href = 'recycle_bin.php';
                clickCount = 0;
            }
        });
        document.addEventListener('click', (e) => {
            if (e.target !== document.getElementById('olixTitle')) {
                clickCount = 0;
            }
        });
    </script>
</body>
</html>