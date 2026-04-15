<?php
/**
 * Get Sale Details API
 * Koperasi Sekolah System
 */

header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$sale_id = intval($_GET['id'] ?? 0);

if (!$sale_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    $pdo = getPDOConnection();
    
    // Get sale details
    $stmt = $pdo->prepare("
        SELECT s.*, u.full_name as cashier_name, c.full_name as customer_name
        FROM sales s 
        JOIN users u ON s.cashier_id = u.id 
        JOIN users c ON s.user_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Sale not found']);
        exit;
    }
    
    // Format payment method
    $methods = [
        'cash' => 'Cash',
        'card' => 'Card',
        'ewallet' => 'E-Wallet'
    ];
    $sale['payment_method'] = $methods[$sale['payment_method']] ?? $sale['payment_method'];
    $sale['created_at'] = date('d/m/Y H:i', strtotime($sale['created_at']));
    
    // Get sale items
    $stmt = $pdo->prepare("
        SELECT si.*, p.product_name, p.product_code
        FROM sale_items si
        JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = ?
    ");
    $stmt->execute([$sale_id]);
    $items = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'sale' => $sale,
        'items' => $items
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
