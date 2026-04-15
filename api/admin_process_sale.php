<?php
/**
 * Admin Process Sale API
 * Koperasi Sekolah System
 */

header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if admin or teacher
if (!in_array($_SESSION['role'], ['admin', 'teacher'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items']) || empty($input['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

try {
    $pdo = getPDOConnection();
    $pdo->beginTransaction();
    
    $customer_id = intval($input['customer_id']);
    $items = $input['items'];
    $payment_method = $input['payment_method'] ?? 'cash';
    $payment_amount = floatval($input['payment_amount'] ?? 0);
    $notes = trim($input['notes'] ?? '');
    
    // Calculate total
    $total_amount = 0;
    foreach ($items as $item) {
        $total_amount += floatval($item['price']) * intval($item['quantity']);
    }
    
    // Validate payment amount
    if ($payment_amount < $total_amount) {
        $payment_amount = $total_amount;
    }
    
    $change_amount = $payment_amount - $total_amount;
    
    // Generate invoice number
    $invoice_number = 'INV-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    // Insert sale
    $stmt = $pdo->prepare("
        INSERT INTO sales (invoice_number, user_id, cashier_id, total_amount, payment_method, payment_amount, change_amount, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $invoice_number,
        $customer_id,
        $_SESSION['user_id'],
        $total_amount,
        $payment_method,
        $payment_amount,
        $change_amount,
        $notes
    ]);
    
    $sale_id = $pdo->lastInsertId();
    
    // Insert sale items and update stock
    $stmt_item = $pdo->prepare("
        INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
    $stmt_set_inactive = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ? AND stock = 0");
    
    foreach ($items as $item) {
        $product_id = intval($item['id']);
        $quantity = intval($item['quantity']);
        $unit_price = floatval($item['price']);
        $subtotal = $unit_price * $quantity;
        
        // Insert item
        $stmt_item->execute([$sale_id, $product_id, $quantity, $unit_price, $subtotal]);
        
        // Update stock
        $stmt_stock->execute([$quantity, $product_id, $quantity]);
        
        if ($stmt_stock->rowCount() === 0) {
            throw new Exception("Insufficient stock for product ID: $product_id");
        }
        
        // Auto set to inactive if stock becomes 0
        $stmt_set_inactive->execute([$product_id]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment successful',
        'invoice_number' => $invoice_number,
        'total' => $total_amount,
        'change' => $change_amount
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
