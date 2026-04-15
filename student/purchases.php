<?php
/**
 * Student Recent Purchases
 * Koperasi Sekolah System
 */

$page_title = 'Recent Purchases';
$allowed_roles = ['student'];
require_once '../includes/header.php';

$pdo = getPDOConnection();
$user_id = $_SESSION['user_id'];

// Get filter parameters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = "WHERE s.user_id = ?";
$params = [$user_id];

if (!empty($start_date)) {
    $where .= " AND DATE(s.created_at) >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $where .= " AND DATE(s.created_at) <= ?";
    $params[] = $end_date;
}

if (!empty($search)) {
    $where .= " AND (s.invoice_number LIKE ? OR s.notes LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get purchases
$sql = "
    SELECT s.*, u.full_name as cashier_name 
    FROM sales s 
    JOIN users u ON s.cashier_id = u.id 
    $where 
    ORDER BY s.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

// Calculate totals
$total_amount = array_sum(array_column($purchases, 'total_amount'));
?>

<!-- Filter Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Search & Filter</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search invoice no. or notes..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Summary Card -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-value"><?php echo count($purchases); ?></div>
            <div class="stat-label">Total Transactions</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($total_amount); ?></div>
            <div class="stat-label">Total Purchases</div>
        </div>
    </div>
</div>

<!-- Purchases Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Purchase List</h5>
    </div>
    <div class="card-body p-0">
        <?php if (count($purchases) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice No.</th>
                            <th>Date & Time</th>
                            <th>Cashier</th>
                            <th>Payment Method</th>
                            <th>Amount</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $purchase): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($purchase['invoice_number']); ?></strong></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($purchase['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($purchase['cashier_name']); ?></td>
                                <td>
                                    <?php
                                    $method_badges = [
                                        'cash' => '<span class="badge bg-success">Cash</span>',
                                        'card' => '<span class="badge bg-primary">Card</span>',
                                        'ewallet' => '<span class="badge bg-info">E-Wallet</span>'
                                    ];
                                    echo $method_badges[$purchase['payment_method']] ?? $purchase['payment_method'];
                                    ?>
                                </td>
                                <td><strong><?php echo formatRM($purchase['total_amount']); ?></strong></td>
                                <td><?php echo htmlspecialchars($purchase['notes'] ?: '-'); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="viewDetails(<?php echo $purchase['id']; ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 48px;"></i>
                <p class="text-muted mt-3">No purchases found</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Purchase Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
function viewDetails(id) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
    
    fetch('../api/get_sale_details.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = `
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>Invoice No.:</strong> \${data.sale.invoice_number}</p>
                            <p><strong>Date:</strong> \${data.sale.created_at}</p>
                            <p><strong>Cashier:</strong> \${data.sale.cashier_name}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Payment Method:</strong> \${data.sale.payment_method}</p>
                            <p><strong>Payment:</strong> RM \${parseFloat(data.sale.payment_amount).toFixed(2)}</p>
                            <p><strong>Change:</strong> RM \${parseFloat(data.sale.change_amount).toFixed(2)}</p>
                        </div>
                    </div>
                    <h6 class="mb-3">Purchase Items:</h6>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                data.items.forEach(item => {
                    html += `
                        <tr>
                            <td>\${item.product_name}</td>
                            <td>RM \${parseFloat(item.unit_price).toFixed(2)}</td>
                            <td>\${item.quantity}</td>
                            <td>RM \${parseFloat(item.subtotal).toFixed(2)}</td>
                        </tr>
                    `;
                });
                
                html += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Grand Total:</th>
                                <th>RM \${parseFloat(data.sale.total_amount).toFixed(2)}</th>
                            </tr>
                        </tfoot>
                    </table>
                `;
                
                if (data.sale.notes) {
                    html += `<p class="mt-3"><strong>Notes:</strong> \${data.sale.notes}</p>`;
                }
                
                document.getElementById('detailsContent').innerHTML = html;
            } else {
                document.getElementById('detailsContent').innerHTML = '<p class="text-danger">Failed to load details</p>';
            }
        })
        .catch(error => {
            document.getElementById('detailsContent').innerHTML = '<p class="text-danger">An error occurred</p>';
        });
}
</script>
JS;
require_once '../includes/footer.php';
?>
