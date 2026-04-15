<?php
/**
 * Student Dashboard
 * Koperasi Sekolah System
 */

$page_title = 'Student Dashboard';
$allowed_roles = ['student'];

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

// Get student stats
$user_id = $_SESSION['user_id'];

// Total purchases
$stmt = $pdo->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$purchase_stats = $stmt->fetch();

// Recent purchases count (last 7 days)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sales WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute([$user_id]);
$recent_count = $stmt->fetch()['count'];

// Available products count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active' AND stock > 0");
$products_count = $stmt->fetch()['count'];

// Recent transactions
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name as cashier_name 
    FROM sales s 
    JOIN users u ON s.cashier_id = u.id 
    WHERE s.user_id = ? 
    ORDER BY s.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll();
?>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="bi bi-bag-check"></i>
            </div>
            <div class="stat-value"><?php echo $purchase_stats['count']; ?></div>
            <div class="stat-label">Total Purchases</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($purchase_stats['total']); ?></div>
            <div class="stat-label">Total Spent</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="bi bi-calendar-week"></i>
            </div>
            <div class="stat-value"><?php echo $recent_count; ?></div>
            <div class="stat-label">This Week</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card info">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-value"><?php echo $products_count; ?></div>
            <div class="stat-label">Available Products</div>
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
                <a href="purchases.php" class="quick-link">
                    <div class="icon primary"><i class="bi bi-clock-history"></i></div>
                    <span>Recent Purchases</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="products.php" class="quick-link">
                    <div class="icon success"><i class="bi bi-box-seam"></i></div>
                    <span>Available Products</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="sales.php" class="quick-link">
                    <div class="icon warning"><i class="bi bi-cart3"></i></div>
                    <span>Make Purchase</span>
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

<!-- Recent Transactions -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Recent Transactions</h5>
        <a href="purchases.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body p-0">
        <?php if (count($recent_transactions) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice No.</th>
                            <th>Date</th>
                            <th>Cashier</th>
                            <th>Payment Method</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $trans): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($trans['invoice_number']); ?></strong>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($trans['cashier_name']); ?></td>
                                <td>
                                    <?php
                                    $method_badges = [
                                        'cash' => '<span class="badge bg-success">Cash</span>',
                                        'card' => '<span class="badge bg-primary">Card</span>',
                                        'ewallet' => '<span class="badge bg-info">E-Wallet</span>'
                                    ];
                                    echo $method_badges[$trans['payment_method']] ?? $trans['payment_method'];
                                    ?>
                                </td>
                                <td><strong><?php echo formatRM($trans['total_amount']); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 48px;"></i>
                <p class="text-muted mt-3">No transactions found</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
