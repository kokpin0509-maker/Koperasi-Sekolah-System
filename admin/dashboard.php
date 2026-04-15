<?php
/**
 * Admin Dashboard
 * Koperasi Sekolah System
 */

$page_title = 'Admin Dashboard';
$allowed_roles = ['admin'];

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
// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$total_users = $stmt->fetch()['count'];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
$total_products = $stmt->fetch()['count'];

// Today's sales
$stmt = $pdo->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(created_at) = CURDATE()");
$today_sales = $stmt->fetch();

// This month's sales
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$month_sales = $stmt->fetch()['total'];

// Low stock products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock <= 10 AND status = 'active'");
$low_stock = $stmt->fetch()['count'];

// Recent sales
$stmt = $pdo->query("
    SELECT s.*, u.full_name as customer_name, c.full_name as cashier_name
    FROM sales s 
    JOIN users u ON s.user_id = u.id 
    JOIN users c ON s.cashier_id = c.id
    ORDER BY s.id ASC 
    LIMIT 5
");
$recent_sales = $stmt->fetchAll();

// Recent users
$stmt = $pdo->query("SELECT * FROM users ORDER BY id ASC LIMIT 5");
$recent_users = $stmt->fetchAll();
?>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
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
                <i class="bi bi-calendar-month"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($month_sales); ?></div>
            <div class="stat-label">This Month's Sales</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card danger">
            <div class="stat-icon">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-value"><?php echo $low_stock; ?></div>
            <div class="stat-label">Low Stock</div>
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
                <a href="users.php" class="quick-link">
                    <div class="icon primary"><i class="bi bi-people"></i></div>
                    <span>User Management</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="sales.php" class="quick-link">
                    <div class="icon success"><i class="bi bi-cart3"></i></div>
                    <span>Sales</span>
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
                <a href="reports.php" class="btn btn-sm btn-primary">View All</a>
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
    
    <!-- Recent Users -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Recent Users</h5>
                <a href="users.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($recent_users) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                            <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $role_badges = [
                                                'admin' => '<span class="badge bg-danger">Admin</span>',
                                                'teacher' => '<span class="badge bg-success">Teacher</span>',
                                                'student' => '<span class="badge bg-primary">Student</span>'
                                            ];
                                            echo $role_badges[$user['role']] ?? $user['role'];
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-people" style="font-size: 48px;"></i>
                        <p class="mt-2">No users found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
