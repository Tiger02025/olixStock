<?php
require 'auth.php';

// Handle form submission for updating sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sale_id'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        flash('Invalid request', 'error');
        header('Location: index.php');
        exit;
    }
    
    $id = (int)$_POST['sale_id'];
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

    $stmt = $pdo->prepare("UPDATE sales SET product_id = ?, product_name = ?, client_name = ?, client_tel = ?, serial_number = ?, buyer_nid = ?, price = ?, status = ?, sale_date = ? WHERE id = ?");
    $stmt->execute([$product_id, $product['name'], $client_name, $client_tel, $serial_number, $buyer_nid, $price, $status, $sale_date, $id]);

    flash('Sale updated successfully', 'success');
    $redirect = $_POST['redirect'] ?? 'index.php';
    header("Location: $redirect");
    exit;
}

// Handle GET request to show edit form
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
    $stmt->execute([$id]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        flash('Sale not found', 'error');
        header('Location: index.php');
        exit;
    }
    
    // Get products for dropdown
    $products = $pdo->query("SELECT id, name, price FROM products ORDER BY name")->fetchAll();
} else {
    flash('Invalid request', 'error');
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sale - OLIX STOCK</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1 id="olixTitle" style="cursor: pointer; user-select: none;">OLIX STOCK</h1>
        <div class="nav-links">
            <a href="index.php" class="active">Sales</a>
            <a href="stock.php">Stock</a>
            <a href="buys.php">Buys</a>
            <a href="report.php">Report</a>
        </div>
        <div class="nav-links" style="margin-left: auto;">
            <a href="?logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Edit Sale</h2>
            <form method="POST">
                <input type="hidden" name="sale_id" value="<?= e($sale['id']) ?>">
                <input type="hidden" name="redirect" value="index.php">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product</label>
                        <select name="product_id" class="form-control" id="productSelect" required>
                            <option value="">Select product...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= e($product['id']) ?>" <?= $product['id'] == $sale['product_id'] ? 'selected' : '' ?>>
                                    <?= e($product['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="text" name="price" class="form-control" id="priceInput" value="<?= e($sale['price']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Client Name</label>
                        <input type="text" name="client_name" class="form-control" value="<?= e($sale['client_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Client Tel (+250...)</label>
                        <input type="text" name="client_tel" class="form-control" value="<?= e($sale['client_tel']) ?>" placeholder="+250..." required>
                    </div>
                    <div class="form-group">
                        <label>Serial / IMEI</label>
                        <input type="text" name="serial_number" class="form-control" value="<?= e($sale['serial_number']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Buyer NID</label>
                        <input type="text" name="buyer_nid" class="form-control" value="<?= e($sale['buyer_nid']) ?>" placeholder="11985...">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control" required>
                            <option value="PENDING" <?= $sale['status'] === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                            <option value="SOLD" <?= $sale['status'] === 'SOLD' ? 'selected' : '' ?>>SOLD</option>
                            <option value="RETURNED" <?= $sale['status'] === 'RETURNED' ? 'selected' : '' ?>>RETURNED</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sale Date</label>
                        <input type="date" name="sale_date" class="form-control" value="<?= e($sale['sale_date']) ?>" required>
                    </div>
                </div>
                 <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                     <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                     <button type="submit" class="btn btn-primary" style="flex: 1;">Update Sale</button>
                     <a href="index.php" class="btn btn-secondary" style="flex: 1;">Cancel</a>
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