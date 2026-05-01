<?php
require 'auth.php';

// Filters
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT s.* FROM sales s WHERE 1=1";
$params = [];

if ($start) {
    $sql .= " AND s.sale_date >= ?";
    $params[] = $start;
}
if ($end) {
    $sql .= " AND s.sale_date <= ?";
    $params[] = $end;
}
if ($status) {
    $sql .= " AND s.status = ?";
    $params[] = $status;
}
if ($search) {
    $sql .= " AND (s.client_name LIKE ? OR s.serial_number LIKE ? OR s.product_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$sql .= " ORDER BY s.sale_date DESC, s.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Summary calculations
$count = count($sales);
$totalRevenue = array_sum(array_column($sales, 'price'));
$avgSale = $count > 0 ? $totalRevenue / $count : 0;

// Get products for modal
$products = $pdo->query("SELECT id, name, price FROM products ORDER BY name")->fetchAll();

// Get flash message
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLIX STOCK — Sales</title>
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

    <div class="flash-container">
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <div class="add-section">
            <h2>Sales Management</h2>
            <button class="btn btn-primary" onclick="openModal()">+ Add Sale</button>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Start Date</label>
                <input type="date" name="start" class="form-control" value="<?= e($start) ?>">
            </div>
            <div class="filter-group">
                <label>End Date</label>
                <input type="date" name="end" class="form-control" value="<?= e($end) ?>">
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="SOLD" <?= $status === 'SOLD' ? 'selected' : '' ?>>SOLD</option>
                    <option value="PENDING" <?= $status === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                    <option value="RETURNED" <?= $status === 'RETURNED' ? 'selected' : '' ?>>RETURNED</option>
                </select>
            </div>
            <div class="filter-group" style="flex: 1;">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Client, Serial, Product..." value="<?= e($search) ?>">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>

        <!-- Period Shortcuts -->
        <div class="period-shortcuts">
            <button type="button" class="period-btn" onclick="setPeriod('today')">TODAY</button>
            <button type="button" class="period-btn" onclick="setPeriod('week')">WEEK</button>
            <button type="button" class="period-btn" onclick="setPeriod('month')">MONTH</button>
            <button type="button" class="period-btn" onclick="setPeriod('all')">ALL</button>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Client</th>
                        <th>Serial</th>
                        <th>Tel</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                <p>No sales found for the selected criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td><?= e($sale['id']) ?></td>
                                <td><?= e($sale['product_name']) ?></td>
                                <td><?= e($sale['client_name']) ?></td>
                                <td><?= e($sale['serial_number'] ?? '-') ?></td>
                                <td><?= e($sale['client_tel']) ?></td>
                                <td><?= formatRWF($sale['price']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($sale['status']) ?>">
                                        <?= e($sale['status']) ?>
                                    </span>
                                </td>
                                <td><?= e($sale['sale_date']) ?></td>
                                 <td>
                                    <a href="edit_sale.php?id=<?= e($sale['id']) ?>" class="btn btn-warning btn-sm">Edit</a>
                                     <form method="POST" action="delete_sale.php" style="display:inline;" onsubmit="return confirm('Move this sale to recycle bin?');">
                                         <input type="hidden" name="id" value="<?= e($sale['id']) ?>">
                                         <input type="hidden" name="redirect" value="index.php?<?= $_SERVER['QUERY_STRING'] ?>">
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

        <!-- Summary -->
        <div class="summary-row">
            <div class="summary-item">
                <span class="summary-label">Total Transactions</span>
                <span class="summary-value"><?= $count ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Total Revenue</span>
                <span class="summary-value"><?= formatRWF($totalRevenue) ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Average Sale</span>
                <span class="summary-value"><?= formatRWF($avgSale) ?></span>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" id="modalOverlay">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Sale</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" action="add_sale.php" id="saleForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product</label>
                        <select name="product_id" class="form-control" id="productSelect" required>
                            <option value="">Select product...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= e($product['id']) ?>">
                                    <?= e($product['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="text" name="price" class="form-control" id="priceInput" required>
                    </div>
                    <div class="form-group">
                        <label>Client Name</label>
                        <input type="text" name="client_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Client Tel (+250...)</label>
                        <input type="text" name="client_tel" class="form-control" placeholder="+250..." required>
                    </div>
                    <div class="form-group">
                        <label>Serial / IMEI</label>
                        <input type="text" name="serial_number" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Buyer NID</label>
                        <input type="text" name="buyer_nid" class="form-control" placeholder="11985...">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control" required>
                            <option value="PENDING">PENDING</option>
                            <option value="SOLD">SOLD</option>
                            <option value="RETURNED">RETURNED</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sale Date</label>
                        <input type="date" name="sale_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                 <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                     <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                     <button type="submit" class="btn btn-primary" style="flex: 1;">Add Sale</button>
                     <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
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

        // Modal
        function openModal() {
            document.getElementById('modalOverlay').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('modalOverlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        document.getElementById('modalOverlay').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) closeModal();
        });

        // Period shortcuts
        function setPeriod(period) {
            const today = new Date();
            let start = new Date();
            let end = new Date();

            switch(period) {
                case 'today':
                    start = today;
                    end = today;
                    break;
                case 'week':
                    start = new Date(today.setDate(today.getDate() - 7));
                    end = new Date();
                    break;
                case 'month':
                    start = new Date(today.getFullYear(), today.getMonth(), 1);
                    end = new Date();
                    break;
                case 'all':
                    document.querySelector('input[name="start"]').value = '';
                    document.querySelector('input[name="end"]').value = '';
                    return;
            }

            document.querySelector('input[name="start"]').value = start.toISOString().split('T')[0];
            document.querySelector('input[name="end"]').value = end.toISOString().split('T')[0];
        }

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