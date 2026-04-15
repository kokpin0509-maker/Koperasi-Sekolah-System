<?php
/**
 * Teacher Dashboard
 * Koperasi Sekolah System
 */

$page_title = 'Teacher Dashboard';
$allowed_roles = ['teacher'];

// Check for login success message
$login_success = '';
if (isset($_GET['login']) && $_GET['login'] === 'success') {
    $login_success = 'Login Successfully!';
}

require_once '../includes/header.php';

// Display login success toast
if ($login_success): ?>
<style>
    .toast-container {
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
    }
    .toast-message {
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        background: #059669;
        color: #ffffff;
    }
</style>
<div class="toast-container">
    <div class="toast-message" id="loginToast">
        <i class="bi bi-check-circle"></i>
        <span><?php echo $login_success; ?></span>
    </div>
</div>
<script>
    setTimeout(function() {
        var toast = document.getElementById('loginToast');
        if (toast) toast.style.display = 'none';
    }, 3000);
</script>
<?php endif;

$pdo = getPDOConnection();

// Get stats
// Total products managed
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
$total_products = $stmt->fetch()['count'];

// Low stock products (stock 1-10)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock > 0 AND stock <= 10");
$low_stock = $stmt->fetch()['count'];

// Out of stock products (stock = 0 or inactive)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock = 0 OR status = 'inactive'");
$out_of_stock = $stmt->fetch()['count'];

// Today's sales
$stmt = $pdo->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(created_at) = CURDATE()");
$today_sales = $stmt->fetch();

// This month's sales
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$month_sales = $stmt->fetch()['total'];

// Recent sales
$stmt = $pdo->query("
    SELECT s.*, u.full_name as customer_name
    FROM sales s 
    JOIN users u ON s.user_id = u.id 
    ORDER BY s.created_at DESC 
    LIMIT 5
");
$recent_sales = $stmt->fetchAll();

// Low stock products list (including out of stock)
$stmt = $pdo->query("
    SELECT * FROM products 
    WHERE stock <= 10
    ORDER BY stock ASC
    LIMIT 8
");
$low_stock_products = $stmt->fetchAll();
?>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-value"><?php echo $total_products; ?></div>
            <div class="stat-label">Active Products</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="bi bi-cart-check"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($today_sales['total']); ?></div>
            <div class="stat-label">Today's Sales</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-value"><?php echo $low_stock; ?></div>
            <div class="stat-label">Low Stock</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card danger">
            <div class="stat-icon">
                <i class="bi bi-x-circle"></i>
            </div>
            <div class="stat-value"><?php echo $out_of_stock; ?></div>
            <div class="stat-label">Out of Stock</div>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Links</h5>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-6 col-md-3">
                <a href="products.php" class="quick-link">
                    <div class="icon primary"><i class="bi bi-box-seam"></i></div>
                    <span>Product Management</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="history.php" class="quick-link">
                    <div class="icon success"><i class="bi bi-clock-history"></i></div>
                    <span>Purchase History</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="reports.php" class="quick-link">
                    <div class="icon warning"><i class="bi bi-graph-up"></i></div>
                    <span>Financial Reports</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="../logout.php" class="quick-link">
                    <div class="icon danger"><i class="bi bi-box-arrow-left"></i></div>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Sales -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Recent Sales</h5>
                <a href="history.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($recent_sales) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Invoice No.</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sales as $sale): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($sale['invoice_number']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                                        <td><strong><?php echo formatRM($sale['total_amount']); ?></strong></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox" style="font-size: 48px;"></i>
                        <p class="mt-2">No sales found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Alerts -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Stock Alerts</h5>
                <a href="products.php" class="btn btn-sm btn-primary">Manage Stock</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($low_stock_products) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Status</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo $product['product_code']; ?></small>
                                        </td>
                                        <td>
                                            <?php if ($product['status'] === 'inactive'): ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($product['stock'] == 0): ?>
                                                <span class="badge bg-dark">Out of Stock</span>
                                            <?php elseif ($product['stock'] <= 5): ?>
                                                <span class="badge bg-danger"><?php echo $product['stock']; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle" style="font-size: 48px;"></i>
                        <p class="mt-2">All stock levels are sufficient</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
