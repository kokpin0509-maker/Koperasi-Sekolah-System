<?php
/**
 * Teacher Financial Reports
 * Koperasi Sekolah System
 */

$page_title = 'Financial Reports';
$allowed_roles = ['teacher'];
require_once '../includes/header.php';

$pdo = getPDOConnection();

// Get filter parameters
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$payment_method = $_GET['payment_method'] ?? '';

// Build where clause
$where = "WHERE DATE(s.created_at) BETWEEN ? AND ?";
$params = [$date_from, $date_to];

if (!empty($payment_method)) {
    $where .= " AND s.payment_method = ?";
    $params[] = $payment_method;
}

// Get sales summary
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(total_amount), 0) as total_sales,
        COALESCE(AVG(total_amount), 0) as avg_sale
    FROM sales s $where
");
$stmt->execute($params);
$summary = $stmt->fetch();

// Get daily sales trend
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as sale_date,
        COUNT(*) as transactions,
        SUM(total_amount) as daily_total
    FROM sales s $where
    GROUP BY DATE(created_at)
    ORDER BY sale_date
");
$stmt->execute($params);
$daily_trend = $stmt->fetchAll();

// Get payment method breakdown
$stmt = $pdo->prepare("
    SELECT 
        payment_method,
        COUNT(*) as count,
        SUM(total_amount) as total
    FROM sales s $where
    GROUP BY payment_method
");
$stmt->execute($params);
$payment_breakdown = $stmt->fetchAll();

// Get top selling products
$stmt = $pdo->prepare("
    SELECT 
        p.product_name,
        p.product_code,
        SUM(si.quantity) as total_qty,
        SUM(si.subtotal) as total_sales
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN sales s ON si.sale_id = s.id
    $where
    GROUP BY p.id
    ORDER BY total_qty DESC
    LIMIT 10
");
$stmt->execute($params);
$top_products = $stmt->fetchAll();

// Get low stock alerts
$stmt = $pdo->query("
    SELECT product_name, product_code, stock, price
    FROM products 
    WHERE stock <= 10 AND status = 'active'
    ORDER BY stock ASC
    LIMIT 10
");
$low_stock = $stmt->fetchAll();

// Get recent sales
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name as customer_name, c.full_name as cashier_name
    FROM sales s 
    JOIN users u ON s.user_id = u.id 
    JOIN users c ON s.cashier_id = c.id
    $where
    ORDER BY s.created_at DESC
    LIMIT 20
");
$stmt->execute($params);
$recent_sales = $stmt->fetchAll();

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . date('Ymd') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, ['Invoice No.', 'Date', 'Customer', 'Cashier', 'Payment Method', 'Amount (RM)', 'Notes']);
    
    foreach ($recent_sales as $sale) {
        $methods = ['cash' => 'Cash', 'card' => 'Card', 'ewallet' => 'E-Wallet'];
        fputcsv($output, [
            $sale['invoice_number'],
            date('d/m/Y H:i', strtotime($sale['created_at'])),
            $sale['customer_name'],
            $sale['cashier_name'],
            $methods[$sale['payment_method']] ?? $sale['payment_method'],
            number_format($sale['total_amount'], 2),
            $sale['notes']
        ]);
    }
    
    fclose($output);
    exit;
}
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
                    <label class="form-label">Date From</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Payment Method</label>
                    <select class="form-select" name="payment_method">
                        <option value="">All</option>
                        <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="card" <?php echo $payment_method === 'card' ? 'selected' : ''; ?>>Card</option>
                        <option value="ewallet" <?php echo $payment_method === 'ewallet' ? 'selected' : ''; ?>>E-Wallet</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-search me-1"></i>Search
                        </button>
                        <a href="?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&payment_method=<?php echo $payment_method; ?>&export=csv" 
                           class="btn btn-success">
                            <i class="bi bi-download"></i> CSV
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-value"><?php echo $summary['total_transactions']; ?></div>
            <div class="stat-label">Total Transactions</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($summary['total_sales']); ?></div>
            <div class="stat-label">Total Sales</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="bi bi-graph-up"></i>
            </div>
            <div class="stat-value"><?php echo formatRM($summary['avg_sale']); ?></div>
            <div class="stat-label">Average Sale</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Daily Sales Trend -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Daily Sales Trend</h5>
            </div>
            <div class="card-body">
                <canvas id="dailyTrendChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Payment Method Breakdown -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Payment Method Breakdown</h5>
            </div>
            <div class="card-body">
                <canvas id="paymentChart" height="200"></canvas>
                <div class="mt-3">
                    <?php 
                    $method_labels = ['cash' => 'Cash', 'card' => 'Card', 'ewallet' => 'E-Wallet'];
                    $method_colors = ['cash' => '#10b981', 'card' => '#3b82f6', 'ewallet' => '#f59e0b'];
                    foreach ($payment_breakdown as $pb): 
                    ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>
                                <span class="badge" style="background: <?php echo $method_colors[$pb['payment_method']] ?? '#6b7280'; ?>">
                                    <?php echo $method_labels[$pb['payment_method']] ?? $pb['payment_method']; ?>
                                </span>
                            </span>
                            <strong><?php echo formatRM($pb['total']); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Top Selling Products -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Top Selling Products</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($top_products) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_products as $i => $product): ?>
                                    <tr>
                                        <td>
                                            <?php if ($i < 3): ?>
                                                <span class="badge bg-warning text-dark"><?php echo $i + 1; ?></span>
                                            <?php else: ?>
                                                <?php echo $i + 1; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo $product['product_code']; ?></small>
                                        </td>
                                        <td><?php echo $product['total_qty']; ?></td>
                                        <td><strong><?php echo formatRM($product['total_sales']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox" style="font-size: 48px;"></i>
                        <p class="mt-2">No data</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Alerts -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Low Stock Alerts</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($low_stock) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock as $product): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo $product['product_code']; ?></small>
                                        </td>
                                        <td>
                                            <?php if ($product['stock'] <= 5): ?>
                                                <span class="badge bg-danger"><?php echo $product['stock']; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatRM($product['price']); ?></td>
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

<!-- Recent Sales -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Sales</h5>
    </div>
    <div class="card-body p-0">
        <?php if (count($recent_sales) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice No.</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_sales as $sale): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($sale['invoice_number']); ?></strong></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td>
                                    <?php
                                    $method_badges = [
                                        'cash' => '<span class="badge bg-success">Cash</span>',
                                        'card' => '<span class="badge bg-primary">Card</span>',
                                        'ewallet' => '<span class="badge bg-warning text-dark">E-Wallet</span>'
                                    ];
                                    echo $method_badges[$sale['payment_method']] ?? $sale['payment_method'];
                                    ?>
                                </td>
                                <td><strong><?php echo formatRM($sale['total_amount']); ?></strong></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="viewDetails(<?php echo $sale['id']; ?>)">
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
                <p class="text-muted mt-3">No sales found</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Sale Details</h5>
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
$daily_labels = array_column($daily_trend, 'sale_date');
$daily_data = array_column($daily_trend, 'daily_total');

$payment_labels = array_map(function($p) {
    $labels = ['cash' => 'Cash', 'card' => 'Card', 'ewallet' => 'E-Wallet'];
    return $labels[$p['payment_method']] ?? $p['payment_method'];
}, $payment_breakdown);
$payment_data = array_column($payment_breakdown, 'total');

// Convert to JSON before HEREDOC
$daily_labels_json = json_encode($daily_labels);
$daily_data_json = json_encode($daily_data);
$payment_labels_json = json_encode($payment_labels);
$payment_data_json = json_encode($payment_data);

$extra_js = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Trend Chart
new Chart(document.getElementById('dailyTrendChart'), {
    type: 'line',
    data: {
        labels: {$daily_labels_json},
        datasets: [{
            label: 'Daily Sales (RM)',
            data: {$daily_data_json},
            borderColor: '#4f46e5',
            backgroundColor: 'rgba(79, 70, 229, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'RM ' + value.toFixed(2);
                    }
                }
            }
        }
    }
});

// Payment Method Chart
new Chart(document.getElementById('paymentChart'), {
    type: 'doughnut',
    data: {
        labels: {$payment_labels_json},
        datasets: [{
            data: {$payment_data_json},
            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

function viewDetails(id) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
    
    fetch('../api/get_sale_details.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = \`
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>Invoice No.:</strong> \${data.sale.invoice_number}</p>
                            <p><strong>Date:</strong> \${data.sale.created_at}</p>
                            <p><strong>Customer:</strong> \${data.sale.customer_name}</p>
                            <p><strong>Cashier:</strong> \${data.sale.cashier_name}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Payment Method:</strong> \${data.sale.payment_method}</p>
                            <p><strong>Payment:</strong> RM \${parseFloat(data.sale.payment_amount).toFixed(2)}</p>
                            <p><strong>Change:</strong> RM \${parseFloat(data.sale.change_amount).toFixed(2)}</p>
                        </div>
                    </div>
                    <h6 class="mb-3">Sale Items:</h6>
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
                \`;
                
                data.items.forEach(item => {
                    html += \`
                        <tr>
                            <td>\${item.product_name}</td>
                            <td>RM \${parseFloat(item.unit_price).toFixed(2)}</td>
                            <td>\${item.quantity}</td>
                            <td>RM \${parseFloat(item.subtotal).toFixed(2)}</td>
                        </tr>
                    \`;
                });
                
                html += \`
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Grand Total:</th>
                                <th>RM \${parseFloat(data.sale.total_amount).toFixed(2)}</th>
                            </tr>
                        </tfoot>
                    </table>
                \`;
                
                if (data.sale.notes) {
                    html += \`<p class="mt-3"><strong>Notes:</strong> \${data.sale.notes}</p>\`;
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
