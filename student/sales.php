<?php
/**
 * Student Sales (POS)
 * Koperasi Sekolah System
 */

$page_title = 'Sales';
$allowed_roles = ['student'];
require_once '../includes/header.php';

$pdo = getPDOConnection();

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get all active products
$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' AND p.stock > 0 
    ORDER BY p.product_code ASC
")->fetchAll();

// Category icons
$category_icons = [
    'Food' => 'bi-egg-fried',
    'Beverages' => 'bi-cup-straw',
    'Stationery' => 'bi-pencil',
    'Clothing' => 'bi-bag',
    'Books' => 'bi-book'
];
?>

<style>
    /* Toast Notification */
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
    }
    .toast-success {
        background: #059669;
        color: #ffffff;
    }
    .toast-error {
        background: #dc2626;
        color: #ffffff;
    }
    .toast-warning {
        background: #d97706;
        color: #ffffff;
    }

    /* Modern POS Design */
    .pos-container {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 20px;
        height: calc(100vh - 140px);
    }
    
    @media (max-width: 1200px) {
        .pos-container {
            grid-template-columns: 1fr;
            height: auto;
        }
    }
    
    /* Scanner Card */
    .scanner-card {
        background: linear-gradient(135deg, #0891b2 0%, #0e7490 100%);
        border-radius: 12px;
        padding: 18px;
        color: #ffffff;
        margin-bottom: 18px;
    }
    
    .scanner-card h5 {
        color: #ffffff;
        margin-bottom: 12px;
        font-size: 16px;
    }
    
    .scanner-input-group {
        display: flex;
        gap: 8px;
    }
    
    .scanner-input-group input {
        flex: 1;
        border: none;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 14px;
        background: rgba(255,255,255,0.95);
    }
    
    .scanner-input-group input:focus {
        outline: none;
        box-shadow: none;
    }
    
    .scanner-input-group button {
        border: none;
        border-radius: 8px;
        padding: 10px 16px;
        background: rgba(255,255,255,0.2);
        color: #ffffff;
        cursor: pointer;
    }
    
    .scanner-input-group button:hover {
        background: rgba(255,255,255,0.3);
    }
    
    /* Category Tabs */
    .category-tabs {
        display: flex;
        gap: 8px;
        padding: 8px 0;
        overflow-x: auto;
        margin-bottom: 12px;
    }
    
    .category-tab {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 50px;
        cursor: pointer;
        white-space: nowrap;
        font-weight: 500;
        font-size: 13px;
    }
    
    .category-tab:hover {
        border-color: #0891b2;
        color: #0891b2;
    }
    
    .category-tab.active {
        background: #0891b2;
        border-color: #0891b2;
        color: #ffffff;
    }
    
    .category-tab i {
        font-size: 15px;
    }
    
    /* Product Grid */
    .products-section {
        background: #ffffff;
        border-radius: 12px;
        padding: 18px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    
    .products-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }
    
    .products-header h5 {
        margin: 0;
        font-weight: 600;
        font-size: 16px;
    }
    
    .products-count {
        background: #f1f5f9;
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 12px;
        color: #64748b;
    }
    
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 12px;
        overflow-y: auto;
        flex: 1;
        padding-right: 5px;
    }
    
    .product-card {
        background: #f8fafc;
        border: 2px solid transparent;
        border-radius: 12px;
        padding: 14px;
        text-align: center;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .product-card:hover {
        border-color: #0891b2;
        box-shadow: 0 4px 15px rgba(8, 145, 178, 0.15);
    }
    
    .product-card .product-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
    }
    
    .product-card .product-icon i {
        font-size: 22px;
        color: #ffffff;
    }
    
    .product-card .product-name {
        font-size: 12px;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 5px;
        line-height: 1.3;
        height: 32px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    .product-card .product-price {
        font-size: 14px;
        font-weight: 700;
        color: #0891b2;
        margin-bottom: 4px;
    }
    
    .product-card .product-stock {
        font-size: 10px;
        color: #059669;
        background: #ecfdf5;
        padding: 2px 8px;
        border-radius: 15px;
        display: inline-block;
    }
    
    .product-card .product-stock.low {
        color: #d97706;
        background: #fffbeb;
    }
    
    .product-card .add-indicator {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 22px;
        height: 22px;
        background: #0891b2;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
    }
    
    .product-card:hover .add-indicator {
        opacity: 1;
    }
    
    .product-card .add-indicator i {
        color: #ffffff;
        font-size: 12px;
    }
    
    /* Cart Section */
    .cart-section {
        background: #ffffff;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }
    
    .cart-header {
        padding: 16px 18px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .cart-header h5 {
        margin: 0;
        font-weight: 600;
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .cart-header .cart-count {
        background: #0891b2;
        color: #ffffff;
        font-size: 11px;
        padding: 2px 8px;
        border-radius: 15px;
    }
    
    .cart-items {
        flex: 1;
        overflow-y: auto;
        padding: 8px 0;
    }
    
    .cart-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 35px 18px;
        color: #94a3b8;
    }
    
    .cart-empty i {
        font-size: 50px;
        margin-bottom: 12px;
        opacity: 0.5;
    }
    
    .cart-item {
        display: flex;
        align-items: center;
        padding: 10px 18px;
        gap: 10px;
    }
    
    .cart-item:hover {
        background: #f8fafc;
    }
    
    .cart-item-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .cart-item-icon i {
        font-size: 16px;
        color: #0891b2;
    }
    
    .cart-item-details {
        flex: 1;
        min-width: 0;
    }
    
    .cart-item-name {
        font-weight: 600;
        font-size: 13px;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .cart-item-price {
        font-size: 11px;
        color: #64748b;
    }
    
    .cart-item-qty {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        border-radius: 8px;
        padding: 3px;
    }
    
    .cart-item-qty button {
        width: 26px;
        height: 26px;
        border: none;
        background: #ffffff;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        color: #0891b2;
    }
    
    .cart-item-qty button:hover {
        background: #0891b2;
        color: #ffffff;
    }
    
    .cart-item-qty span {
        font-weight: 600;
        min-width: 24px;
        text-align: center;
        font-size: 13px;
    }
    
    .cart-item-subtotal {
        font-weight: 700;
        color: #0f172a;
        font-size: 13px;
        min-width: 65px;
        text-align: right;
    }
    
    .cart-item-remove {
        width: 26px;
        height: 26px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #dc2626;
        cursor: pointer;
        border-radius: 6px;
    }
    
    .cart-item-remove:hover {
        background: #fef2f2;
    }
    
    /* Cart Summary */
    .cart-summary {
        padding: 18px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 6px;
        font-size: 13px;
        color: #64748b;
    }
    
    .summary-row.total {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 12px;
        padding-top: 8px;
        border-top: 2px dashed #e2e8f0;
    }
    
    .summary-row.total span:last-child {
        color: #0891b2;
    }
    
    /* Payment Methods */
    .payment-methods {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 12px;
    }
    
    .payment-option {
        padding: 10px;
        text-align: center;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
    }
    
    .payment-option:hover {
        border-color: #0891b2;
    }
    
    .payment-option.active {
        border-color: #0891b2;
        background: rgba(8, 145, 178, 0.1);
    }
    
    .payment-option i {
        font-size: 20px;
        color: #0891b2;
        display: block;
        margin-bottom: 3px;
    }
    
    .payment-option span {
        font-size: 10px;
        font-weight: 600;
        color: #475569;
    }
    
    /* Payment Input */
    .payment-input-group {
        margin-bottom: 12px;
    }
    
    .payment-input-group label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 5px;
        display: block;
    }
    
    .payment-input {
        display: flex;
        align-items: center;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }
    
    .payment-input span {
        padding: 10px 12px;
        background: #f1f5f9;
        font-weight: 600;
        color: #64748b;
        font-size: 14px;
    }
    
    .payment-input input {
        flex: 1;
        border: none;
        padding: 10px 12px;
        font-size: 15px;
        font-weight: 600;
    }
    
    .payment-input input:focus {
        outline: none;
    }
    
    /* Change Display */
    .change-display {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: #ffffff;
        padding: 10px 12px;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
        font-size: 14px;
    }
    
    .change-display.hidden {
        display: none;
    }
    
    /* Pay Button */
    .pay-button {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border: none;
        border-radius: 10px;
        color: #ffffff;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .pay-button:hover:not(:disabled) {
        box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
    }
    
    .pay-button:disabled {
        background: #cbd5e1;
        cursor: not-allowed;
    }
    
    /* Success Modal */
    .success-modal .modal-content {
        border: none;
        border-radius: 16px;
        overflow: hidden;
    }
    
    .success-modal .modal-body {
        padding: 35px;
        text-align: center;
    }
    
    .success-animation {
        width: 90px;
        height: 90px;
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }
    
    .success-animation i {
        font-size: 45px;
        color: #ffffff;
    }
    
    .success-modal h4 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    
    .success-modal .invoice-number {
        background: #f1f5f9;
        padding: 12px 20px;
        border-radius: 10px;
        margin: 18px 0;
    }
    
    .success-modal .invoice-number label {
        font-size: 11px;
        color: #64748b;
        display: block;
        margin-bottom: 4px;
    }
    
    .success-modal .invoice-number span {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
    }
    
    .success-modal .change-info {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: #ffffff;
        padding: 12px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    
    /* Camera Container */
    .camera-container {
        margin-top: 12px;
        border-radius: 10px;
        overflow: hidden;
        position: relative;
        display: none;
    }
    
    .camera-container video {
        width: 100%;
        max-height: 220px;
        background: #000000;
    }
    
    .camera-close {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 30px;
        height: 30px;
        background: rgba(220, 38, 38, 0.9);
        border: none;
        border-radius: 6px;
        color: #ffffff;
        cursor: pointer;
    }
</style>

<div id="toastContainer"></div>

<div class="pos-container">
    <!-- Left Column - Products -->
    <div class="products-column">
        <!-- Scanner -->
        <div class="scanner-card">
            <h5><i class="bi bi-upc-scan me-2"></i>Product Scanner</h5>
            <div class="scanner-input-group">
                <input type="text" id="productCode" placeholder="Scan barcode or enter product code..." autofocus>
                <button type="button" onclick="searchProduct()">
                    <i class="bi bi-search"></i>
                </button>
                <button type="button" onclick="openCamera()">
                    <i class="bi bi-camera"></i>
                </button>
            </div>
            <div class="camera-container" id="cameraContainer">
                <video id="cameraPreview"></video>
                <button class="camera-close" onclick="closeCamera()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
        
        <!-- Category Tabs -->
        <div class="category-tabs">
            <div class="category-tab active" data-category="" onclick="filterProducts('')">
                <i class="bi bi-grid-3x3-gap"></i>
                <span>All</span>
            </div>
            <?php foreach ($categories as $cat): 
                $icon = $category_icons[$cat['name']] ?? 'bi-tag';
            ?>
                <div class="category-tab" data-category="<?php echo $cat['id']; ?>" onclick="filterProducts('<?php echo $cat['id']; ?>')">
                    <i class="bi <?php echo $icon; ?>"></i>
                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Products Grid -->
        <div class="products-section">
            <div class="products-header">
                <h5><i class="bi bi-box-seam me-2"></i>Products</h5>
                <span class="products-count" id="productsCount"><?php echo count($products); ?> items</span>
            </div>
            <div class="product-grid" id="productGrid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card" 
                         data-id="<?php echo $product['id']; ?>"
                         data-code="<?php echo htmlspecialchars($product['product_code']); ?>"
                         data-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                         data-price="<?php echo $product['price']; ?>"
                         data-stock="<?php echo $product['stock']; ?>"
                         data-category="<?php echo $product['category_id']; ?>"
                         onclick="addToCart(this)">
                        <div class="add-indicator">
                            <i class="bi bi-plus"></i>
                        </div>
                        <div class="product-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                        <div class="product-price"><?php echo formatRM($product['price']); ?></div>
                        <div class="product-stock <?php echo $product['stock'] <= 10 ? 'low' : ''; ?>">
                            <?php echo $product['stock']; ?> in stock
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Cart -->
    <div class="cart-section">
        <div class="cart-header">
            <h5>
                <i class="bi bi-cart3"></i>
                Shopping Cart
                <span class="cart-count" id="cartCount">0</span>
            </h5>
            <button class="btn btn-sm btn-outline-danger" onclick="clearCart()">
                <i class="bi bi-trash3"></i>
            </button>
        </div>
        
        <div class="cart-items" id="cartItems">
            <div class="cart-empty" id="cartEmpty">
                <i class="bi bi-cart-x"></i>
                <p>Your cart is empty</p>
                <small>Click on products to add them</small>
            </div>
        </div>
        
        <div class="cart-summary">
            <div class="summary-row">
                <span>Subtotal</span>
                <span id="subtotalAmount">RM 0.00</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span id="totalAmount">RM 0.00</span>
            </div>
            
            <div class="payment-methods">
                <div class="payment-option active" data-method="cash" onclick="selectPayment('cash')">
                    <i class="bi bi-cash-stack"></i>
                    <span>Cash</span>
                </div>
                <div class="payment-option" data-method="card" onclick="selectPayment('card')">
                    <i class="bi bi-credit-card"></i>
                    <span>Card</span>
                </div>
                <div class="payment-option" data-method="ewallet" onclick="selectPayment('ewallet')">
                    <i class="bi bi-phone"></i>
                    <span>E-Wallet</span>
                </div>
            </div>
            
            <div class="payment-input-group" id="paymentInputGroup">
                <label>Payment Amount</label>
                <div class="payment-input">
                    <span>RM</span>
                    <input type="number" id="paymentAmount" step="0.01" min="0" placeholder="0.00" oninput="calculateChange()">
                </div>
            </div>
            
            <div class="change-display hidden" id="changeDisplay">
                <span>Change</span>
                <strong id="changeAmount">RM 0.00</strong>
            </div>
            
            <button class="pay-button" id="payButton" onclick="processPayment()" disabled>
                <i class="bi bi-check-circle"></i>
                <span>Complete Payment</span>
            </button>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade success-modal" id="successModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body">
                <div class="success-animation">
                    <i class="bi bi-check-lg"></i>
                </div>
                <h4>Payment Successful!</h4>
                <p class="text-muted">Your transaction has been completed</p>
                
                <div class="invoice-number">
                    <label>Invoice Number</label>
                    <span id="invoiceNumber"></span>
                </div>
                
                <div class="change-info" id="modalChangeInfo">
                    <div>Change: <strong id="modalChangeAmount">RM 0.00</strong></div>
                </div>
                
                <button class="btn btn-primary btn-lg w-100" onclick="newTransaction()">
                    <i class="bi bi-plus-circle me-2"></i>New Transaction
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$products_json = json_encode($products);

$extra_js = <<<JS
<script src="https://unpkg.com/@zxing/library@latest"></script>
<script>
let cart = [];
let selectedPayment = 'cash';
let codeReader = null;
const products = {$products_json};

// Toast notification
function showToast(message, type) {
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:9999;';
        document.body.appendChild(container);
    }
    
    var bgColor = type === 'success' ? '#059669' : (type === 'warning' ? '#d97706' : '#dc2626');
    var icon = type === 'success' ? 'bi-check-circle' : (type === 'warning' ? 'bi-exclamation-triangle' : 'bi-exclamation-circle');
    
    var toast = document.createElement('div');
    toast.style.cssText = 'padding:12px 24px;border-radius:8px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px;box-shadow:0 4px 20px rgba(0,0,0,0.15);background:' + bgColor + ';color:#fff;';
    toast.innerHTML = '<i class="bi ' + icon + '"></i><span>' + message + '</span>';
    container.appendChild(toast);
    
    setTimeout(function() {
        toast.remove();
    }, 3000);
}

// Search product by code
function searchProduct() {
    const code = document.getElementById('productCode').value.trim();
    if (!code) return;
    
    const product = products.find(p => p.product_code.toLowerCase() === code.toLowerCase());
    if (product) {
        addProductToCart(product);
        document.getElementById('productCode').value = '';
    } else {
        showToast('Product not found!', 'error');
    }
}

// Add product from grid click
function addToCart(element) {
    const product = {
        id: element.getAttribute('data-id'),
        product_code: element.getAttribute('data-code'),
        product_name: element.getAttribute('data-name'),
        price: parseFloat(element.getAttribute('data-price')),
        stock: parseInt(element.getAttribute('data-stock'))
    };
    addProductToCart(product);
}

function addProductToCart(product) {
    const existingItem = cart.find(item => item.id == product.id);
    
    if (existingItem) {
        if (existingItem.quantity < product.stock) {
            existingItem.quantity++;
        } else {
            showToast('Insufficient stock!', 'warning');
            return;
        }
    } else {
        cart.push({ ...product, quantity: 1 });
    }
    
    updateCartDisplay();
}

function updateCartDisplay() {
    const cartContainer = document.getElementById('cartItems');
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<div class="cart-empty" id="cartEmpty"><i class="bi bi-cart-x"></i><p>Your cart is empty</p><small>Click on products to add them</small></div>';
        document.getElementById('cartCount').textContent = '0';
        document.getElementById('subtotalAmount').textContent = 'RM 0.00';
        document.getElementById('totalAmount').textContent = 'RM 0.00';
        document.getElementById('payButton').disabled = true;
        return;
    }
    
    let html = '';
    let totalItems = 0;
    let totalAmount = 0;
    
    cart.forEach((item, index) => {
        const subtotal = item.price * item.quantity;
        totalItems += item.quantity;
        totalAmount += subtotal;
        
        html += '<div class="cart-item">' +
            '<div class="cart-item-icon"><i class="bi bi-box-seam"></i></div>' +
            '<div class="cart-item-details">' +
                '<div class="cart-item-name">' + item.product_name + '</div>' +
                '<div class="cart-item-price">RM ' + item.price.toFixed(2) + '</div>' +
            '</div>' +
            '<div class="cart-item-qty">' +
                '<button onclick="updateQuantity(' + index + ', -1)">-</button>' +
                '<span>' + item.quantity + '</span>' +
                '<button onclick="updateQuantity(' + index + ', 1)">+</button>' +
            '</div>' +
            '<div class="cart-item-subtotal">RM ' + subtotal.toFixed(2) + '</div>' +
            '<div class="cart-item-remove" onclick="removeFromCart(' + index + ')"><i class="bi bi-trash3"></i></div>' +
        '</div>';
    });
    
    cartContainer.innerHTML = html;
    document.getElementById('cartCount').textContent = totalItems;
    document.getElementById('subtotalAmount').textContent = 'RM ' + totalAmount.toFixed(2);
    document.getElementById('totalAmount').textContent = 'RM ' + totalAmount.toFixed(2);
    document.getElementById('payButton').disabled = false;
    
    calculateChange();
}

function updateQuantity(index, change) {
    const item = cart[index];
    const newQty = item.quantity + change;
    
    if (newQty <= 0) {
        removeFromCart(index);
    } else if (newQty <= item.stock) {
        item.quantity = newQty;
        updateCartDisplay();
    } else {
        showToast('Insufficient stock!', 'warning');
    }
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

function clearCart() {
    if (cart.length > 0 && confirm('Clear all items from cart?')) {
        cart = [];
        updateCartDisplay();
    }
}

function selectPayment(method) {
    selectedPayment = method;
    document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('active'));
    document.querySelector('[data-method="' + method + '"]').classList.add('active');
    
    document.getElementById('paymentInputGroup').style.display = method === 'cash' ? 'block' : 'none';
    if (method !== 'cash') {
        document.getElementById('changeDisplay').classList.add('hidden');
    }
}

function calculateChange() {
    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const payment = parseFloat(document.getElementById('paymentAmount').value) || 0;
    const change = payment - total;
    
    const changeDisplay = document.getElementById('changeDisplay');
    if (payment > 0 && change >= 0) {
        changeDisplay.classList.remove('hidden');
        document.getElementById('changeAmount').textContent = 'RM ' + change.toFixed(2);
    } else {
        changeDisplay.classList.add('hidden');
    }
}

function processPayment() {
    if (cart.length === 0) {
        showToast('Cart is empty!', 'error');
        return;
    }
    
    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    let paymentAmount = total;
    
    if (selectedPayment === 'cash') {
        paymentAmount = parseFloat(document.getElementById('paymentAmount').value) || 0;
        if (paymentAmount < total) {
            showToast('Insufficient payment amount!', 'error');
            return;
        }
    }
    
    fetch('../api/process_sale.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            items: cart,
            payment_method: selectedPayment,
            payment_amount: paymentAmount,
            notes: ''
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            document.getElementById('invoiceNumber').textContent = result.invoice_number;
            document.getElementById('modalChangeAmount').textContent = 'RM ' + result.change.toFixed(2);
            new bootstrap.Modal(document.getElementById('successModal')).show();
        } else {
            showToast('Error: ' + result.message, 'error');
        }
    })
    .catch(error => {
        showToast('An error occurred. Please try again.', 'error');
        console.error(error);
    });
}

function newTransaction() {
    cart = [];
    updateCartDisplay();
    document.getElementById('paymentAmount').value = '';
    document.getElementById('changeDisplay').classList.add('hidden');
    bootstrap.Modal.getInstance(document.getElementById('successModal')).hide();
}

// Filter products by category
function filterProducts(categoryId) {
    document.querySelectorAll('.category-tab').forEach(tab => tab.classList.remove('active'));
    document.querySelector('[data-category="' + categoryId + '"]').classList.add('active');
    
    const items = document.querySelectorAll('.product-card');
    let visibleCount = 0;
    
    items.forEach(item => {
        if (!categoryId || item.getAttribute('data-category') === categoryId) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    
    document.getElementById('productsCount').textContent = visibleCount + ' items';
}

// Camera functions
function openCamera() {
    const container = document.getElementById('cameraContainer');
    container.style.display = 'block';
    
    codeReader = new ZXing.BrowserMultiFormatReader();
    codeReader.decodeFromVideoDevice(null, 'cameraPreview', (result, err) => {
        if (result) {
            document.getElementById('productCode').value = result.text;
            searchProduct();
            closeCamera();
        }
    });
}

function closeCamera() {
    document.getElementById('cameraContainer').style.display = 'none';
    if (codeReader) codeReader.reset();
}

// Enter key for search
document.getElementById('productCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchProduct();
});
</script>
JS;

require_once '../includes/footer.php';
?>
