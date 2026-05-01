<?php
require 'auth.php';

// Handle delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $id = (int)$_POST['product_id'];
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    flash('Product deleted successfully', 'success');
    header('Location: stock.php');
    exit;
}

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $category = $_POST['category'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $serial_prefix = trim($_POST['serial_prefix']);

    $pdo->prepare("INSERT INTO products (name, category, price, quantity, serial_prefix) VALUES (?, ?, ?, ?, ?)")
        ->execute([$name, $category, $price, $quantity, $serial_prefix]);

    flash('Product added successfully', 'success');
    header('Location: stock.php');
    exit;
}

// Get all products
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();

// Calculate total stock value
$totalValue = $pdo->query("SELECT SUM(price * quantity) as total FROM products")->fetchColumn() ?? 0;

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLIX STOCK — Products</title>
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

    <div class="flash-container">
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <!-- Add Product Form -->
        <div class="card">
            <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Add New Product</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="">Select category...</option>
                            <option value="PHONES">PHONES</option>
                            <option value="LAPTOPS">LAPTOPS</option>
                            <option value="TABLETS">TABLETS</option>
                            <option value="ACCESSORIES">ACCESSORIES</option>
                            <option value="OTHER">OTHER</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Serial Prefix</label>
                        <input type="text" name="serial_prefix" class="form-control" placeholder="e.g., ABC123">
                    </div>
                 </div>
                 <button type="submit" name="add_product" class="btn btn-primary" style="margin-top: 1rem;">Add Product</button>
                 <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
             </form>
        </div>

        <!-- Products Table -->
        <div class="card">
            <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Stock Inventory</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Serial Prefix</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <p>No products in stock yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= e($product['id']) ?></td>
                                    <td><?= e($product['name']) ?></td>
                                    <td><?= e($product['category']) ?></td>
                                    <td><?= formatRWF($product['price']) ?></td>
                                    <td><?= e($product['quantity']) ?></td>
                                    <td><?= e($product['serial_prefix'] ?? '-') ?></td>
                                    <td><?= e($product['created_at']) ?></td>
                                     <td>
                                         <a href="edit_product.php?id=<?= e($product['id']) ?>" class="btn btn-warning btn-sm">Edit</a>
                                          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this product? Associated sales will also be removed.');">
                                              <input type="hidden" name="delete_product" value="1">
                                              <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                              <button class="btn btn-danger btn-sm">Delete</button>
                                          </form>
                                     </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Total Stock Value -->
            <div class="total-value">
                <div class="label">Total Stock Value</div>
                <div class="amount"><?= formatRWF($totalValue) ?></div>
            </div>
        </div>
    </div>

    <!-- Flash auto-dismiss -->
    <script>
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
