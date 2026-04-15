<?php
/**
 * Teacher Products Management
 * Koperasi Sekolah System
 */

$page_title = 'Product Management';
$allowed_roles = ['teacher'];
require_once '../includes/header.php';

$pdo = getPDOConnection();

// Create uploads directory if not exists
$upload_dir = dirname(__DIR__) . '/uploads/products/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to generate next product code
function generateProductCode($pdo) {
    $stmt = $pdo->query("SELECT product_code FROM products WHERE product_code LIKE 'PRD%' ORDER BY product_code DESC LIMIT 1");
    $last = $stmt->fetch();
    
    if ($last) {
        $num = intval(substr($last['product_code'], 3)) + 1;
    } else {
        $num = 1;
    }
    
    return 'PRD' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

// Handle form submissions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $product_code = generateProductCode($pdo);
        $product_name = trim($_POST['product_name']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $status = $_POST['status'] ?? 'active';
        $category_id = intval($_POST['category_id']) ?: null;
        $image = null;
        $upload_failed = false;
        
        // Check if product name already exists
        $stmt = $pdo->prepare("SELECT id FROM products WHERE product_name = ?");
        $stmt->execute([$product_name]);
        if ($stmt->fetch()) {
            $error = 'Product name already exists!';
        } else {
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $file_type = $_FILES['image']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = $product_code . '_' . time() . '.' . $ext;
                    $target = $upload_dir . $image;
                    
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                        $image = null;
                        $upload_failed = true;
                    }
                } else {
                    $upload_failed = true;
                }
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload_failed = true;
            }
            
            if ($upload_failed) {
                $error = 'Upload Image failed!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (product_code, product_name, price, stock, category_id, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$product_code, $product_name, $price, $stock, $category_id, $image, $status]);
                $message = 'Product added successfully. Code: ' . $product_code;
            }
        }
        
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $product_name = trim($_POST['product_name']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $category_id = intval($_POST['category_id']) ?: null;
        $status = $_POST['status'];
        $upload_failed = false;
        
        // Check if product name already exists for other products
        $stmt = $pdo->prepare("SELECT id FROM products WHERE product_name = ? AND id != ?");
        $stmt->execute([$product_name, $id]);
        if ($stmt->fetch()) {
            $error = 'Product name already exists!';
        } else {
            // Get current product info
            $stmt = $pdo->prepare("SELECT product_code, image FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            $image = $current['image'];
            
            // Handle new image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $file_type = $_FILES['image']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    // Delete old image
                    if ($image && file_exists($upload_dir . $image)) {
                        unlink($upload_dir . $image);
                    }
                    
                    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = $current['product_code'] . '_' . time() . '.' . $ext;
                    $target = $upload_dir . $image;
                    
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                        $image = $current['image'];
                        $upload_failed = true;
                    }
                } else {
                    $upload_failed = true;
                }
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload_failed = true;
            }
            
            if ($upload_failed) {
                $error = 'Upload Image failed!';
            } else {
                $stmt = $pdo->prepare("UPDATE products SET product_name = ?, price = ?, stock = ?, category_id = ?, status = ?, image = ? WHERE id = ?");
                $stmt->execute([$product_name, $price, $stock, $category_id, $status, $image, $id]);
                $message = 'Product updated successfully.';
            }
        }
        
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        
        // Check if product is used in sales
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sale_items WHERE product_id = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = 'Cannot delete product because it has been used in sales.';
        } else {
            // Get image to delete
            $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            
            if ($product['image'] && file_exists($upload_dir . $product['image'])) {
                unlink($upload_dir . $product['image']);
            }
            
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Product deleted successfully.';
        }
    } elseif ($action === 'update_stock') {
        $id = intval($_POST['id']);
        $stock_change = intval($_POST['stock_change']);
        $operation = $_POST['operation'];
        
        if ($operation === 'add') {
            $stmt = $pdo->prepare("UPDATE products SET stock = stock + ?, status = 'active' WHERE id = ?");
            $stmt->execute([$stock_change, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");
            $stmt->execute([$stock_change, $id]);
            $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ? AND stock = 0");
            $stmt->execute([$id]);
        }
        $message = 'Stock updated successfully.';
    } elseif ($action === 'delete_image') {
        $id = intval($_POST['id']);
        
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        
        if ($product['image'] && file_exists($upload_dir . $product['image'])) {
            unlink($upload_dir . $product['image']);
        }
        
        $stmt = $pdo->prepare("UPDATE products SET image = NULL WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Image deleted successfully.';
    }
}

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (p.product_name LIKE ? OR p.product_code LIKE ? OR p.price LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $where .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

// Get products
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where 
    ORDER BY p.product_code ASC
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Generate next product code for display
$next_code = generateProductCode($pdo);
?>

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
    }
    .toast-success {
        background: #059669;
        color: #ffffff;
    }
    .toast-error {
        background: #dc2626;
        color: #ffffff;
    }
    .product-image {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    .product-image-placeholder {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
    }
    .image-preview {
        max-width: 150px;
        max-height: 150px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    .current-image-container {
        position: relative;
        display: inline-block;
    }
    .delete-image-btn {
        position: absolute;
        top: -8px;
        right: -8px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #dc2626;
        color: #fff;
        border: none;
        cursor: pointer;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>

<?php if ($message): ?>
<div class="toast-container">
    <div class="toast-message toast-success" id="toastMessage">
        <i class="bi bi-check-circle"></i>
        <span><?php echo $message; ?></span>
    </div>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="toast-container">
    <div class="toast-message toast-error" id="toastMessage">
        <i class="bi bi-exclamation-circle"></i>
        <span><?php echo $error; ?></span>
    </div>
</div>
<?php endif; ?>

<!-- Filter Card -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Search & Filter</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="bi bi-plus-circle me-1"></i>Add Product
        </button>
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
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
                                    <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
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

<!-- Products Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-box-seam me-2"></i>Product List (<?php echo count($products); ?>)</h5>
    </div>
    <div class="card-body p-0">
        <?php if (count($products) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>Image</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($product['product_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td>
                                    <?php if ($product['image'] && file_exists($upload_dir . $product['image'])): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                             class="product-image">
                                    <?php else: ?>
                                        <div class="product-image-placeholder">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo formatRM($product['price']); ?></strong></td>
                                <td>
                                    <?php if ($product['stock'] <= 5): ?>
                                        <span class="badge bg-danger"><?php echo $product['stock']; ?></span>
                                    <?php elseif ($product['stock'] <= 10): ?>
                                        <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?php echo $product['stock']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($product['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-success" 
                                            onclick="manageStock(<?php echo htmlspecialchars(json_encode($product)); ?>)"
                                            title="Manage Stock">
                                        <i class="bi bi-box-arrow-in-down"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['product_name']); ?>')"
                                            title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-box-seam text-muted" style="font-size: 48px;"></i>
                <p class="text-muted mt-3">No products found</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product Code</label>
                        <input type="text" class="form-control" value="<?php echo $next_code; ?>" readonly 
                               style="background: #f1f5f9; font-weight: 600;">
                        <small class="text-muted">Auto-generated</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="product_name" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price (RM) *</label>
                            <input type="number" class="form-control" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock *</label>
                            <input type="number" class="form-control" name="stock" min="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Product Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*" onchange="previewAddImage(this)">
                        <small class="text-muted">Supported: JPG, PNG, GIF, WebP</small>
                        <div id="addImagePreview" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editProductId">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product Code</label>
                        <input type="text" class="form-control" id="editProductCode" readonly 
                               style="background: #f1f5f9; font-weight: 600;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" name="product_name" id="editProductName" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price (RM) *</label>
                            <input type="number" class="form-control" name="price" id="editPrice" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock *</label>
                            <input type="number" class="form-control" name="stock" id="editStock" min="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id" id="editCategoryId">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="editStatus">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Image</label>
                        <div id="currentImageContainer"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload New Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*" onchange="previewEditImage(this)">
                        <small class="text-muted">Leave empty to keep current image</small>
                        <div id="editImagePreview" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Stock Management Modal -->
<div class="modal fade" id="stockModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" name="id" id="stockProductId">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-in-down me-2"></i>Manage Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-center mb-3">
                        <strong id="stockProductName"></strong>
                        <br>Current Stock: <span class="badge bg-primary" id="currentStock"></span>
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Operation</label>
                        <select class="form-select" name="operation" id="stockOperation">
                            <option value="add">Add Stock</option>
                            <option value="subtract">Subtract Stock</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-control" name="stock_change" min="1" value="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Product Form -->
<form id="deleteForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteProductId">
</form>

<!-- Delete Image Form -->
<form id="deleteImageForm" method="POST" action="" style="display: none;">
    <input type="hidden" name="action" value="delete_image">
    <input type="hidden" name="id" id="deleteImageProductId">
</form>

<?php
$extra_js = <<<JS
<script>
// Auto close toast
var toast = document.getElementById('toastMessage');
if (toast) {
    setTimeout(function() {
        toast.style.display = 'none';
    }, 3000);
}

function editProduct(product) {
    document.getElementById('editProductId').value = product.id;
    document.getElementById('editProductCode').value = product.product_code;
    document.getElementById('editProductName').value = product.product_name;
    document.getElementById('editPrice').value = product.price;
    document.getElementById('editStock').value = product.stock;
    document.getElementById('editCategoryId').value = product.category_id || '';
    document.getElementById('editStatus').value = product.status;
    
    // Show current image
    var container = document.getElementById('currentImageContainer');
    if (product.image) {
        container.innerHTML = '<div class="current-image-container">' +
            '<img src="../uploads/products/' + product.image + '" class="image-preview">' +
            '<button type="button" class="delete-image-btn" onclick="deleteImage(' + product.id + ')" title="Delete Image">' +
            '<i class="bi bi-x"></i></button></div>';
    } else {
        container.innerHTML = '<p class="text-muted mb-0">No image uploaded</p>';
    }
    
    document.getElementById('editImagePreview').innerHTML = '';
    
    const modal = new bootstrap.Modal(document.getElementById('editProductModal'));
    modal.show();
}

function deleteProduct(id, name) {
    if (confirm('Are you sure you want to delete product "' + name + '"?')) {
        document.getElementById('deleteProductId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function deleteImage(id) {
    if (confirm('Are you sure you want to delete this image?')) {
        document.getElementById('deleteImageProductId').value = id;
        document.getElementById('deleteImageForm').submit();
    }
}

function manageStock(product) {
    document.getElementById('stockProductId').value = product.id;
    document.getElementById('stockProductName').textContent = product.product_name;
    document.getElementById('currentStock').textContent = product.stock;
    
    const modal = new bootstrap.Modal(document.getElementById('stockModal'));
    modal.show();
}

function previewAddImage(input) {
    var preview = document.getElementById('addImagePreview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" class="image-preview">';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.innerHTML = '';
    }
}

function previewEditImage(input) {
    var preview = document.getElementById('editImagePreview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" class="image-preview">';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.innerHTML = '';
    }
}
</script>
JS;

require_once '../includes/footer.php';
?>
