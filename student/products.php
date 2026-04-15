<?php
/**
 * Student Available Products
 * Koperasi Sekolah System
 */

$page_title = 'Available Products';
$allowed_roles = ['student'];
require_once '../includes/header.php';

$pdo = getPDOConnection();

// Get filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Build query
$where = "WHERE p.status = 'active' AND p.stock > 0";
$params = [];

if (!empty($search)) {
    $where .= " AND (p.product_name LIKE ? OR p.product_code LIKE ? OR p.price LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category)) {
    $where .= " AND p.category_id = ?";
    $params[] = $category;
}

// Get products
$sql = "
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where 
    ORDER BY p.product_name
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<!-- Filter Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Search & Filter</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search Products</label>
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search product name, code, or price..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Products Count -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0">
        <i class="bi bi-box-seam me-2"></i>
        <?php echo count($products); ?> Products Found
    </h5>
</div>

<!-- Products Grid -->
<?php if (count($products) > 0): ?>
    <div class="row g-4">
        <?php foreach ($products as $product): ?>
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 product-card">
                    <div class="card-body">
                        <div class="product-image mb-3">
                            <div class="product-placeholder">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <span class="badge bg-secondary mb-2">
                            <?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?>
                        </span>
                        <h6 class="product-name mb-2">
                            <?php echo htmlspecialchars($product['product_name']); ?>
                        </h6>
                        <p class="product-code text-muted small mb-3">
                            <i class="bi bi-upc me-1"></i><?php echo htmlspecialchars($product['product_code']); ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="product-price">
                                <strong class="text-primary" style="font-size: 1.25rem;">
                                    <?php echo formatRM($product['price']); ?>
                                </strong>
                            </div>
                            <div class="product-stock">
                                <?php if ($product['stock'] > 10): ?>
                                    <span class="badge bg-success">Stock: <?php echo $product['stock']; ?></span>
                                <?php elseif ($product['stock'] > 0): ?>
                                    <span class="badge bg-warning">Stock: <?php echo $product['stock']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-inbox text-muted" style="font-size: 48px;"></i>
            <p class="text-muted mt-3">No products found</p>
        </div>
    </div>
<?php endif; ?>

<?php
$extra_css = <<<CSS
<style>
    .product-card {
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        border-color: var(--primary-color);
    }
    
    .product-image {
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .product-placeholder {
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .product-placeholder i {
        font-size: 48px;
        color: #9ca3af;
    }
    
    .product-name {
        font-weight: 600;
        color: var(--text-dark);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
CSS;

require_once '../includes/footer.php';
?>
