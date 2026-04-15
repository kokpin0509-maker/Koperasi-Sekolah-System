<?php
/**
 * Header Component
 * Koperasi Sekolah System
 */

require_once dirname(__DIR__) . '/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Check role access
$current_role = $_SESSION['role'];
$allowed_roles = $allowed_roles ?? [$current_role];

if (!in_array($current_role, $allowed_roles)) {
    header("Location: ../{$current_role}/dashboard.php");
    exit;
}

// Get current page
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Define menu items based on role
$menu_items = [];

if ($current_role === 'admin') {
    $menu_items = [
        ['name' => 'Dashboard', 'icon' => 'bi-speedometer2', 'link' => 'dashboard.php', 'page' => 'dashboard'],
        ['name' => 'User Management', 'icon' => 'bi-people', 'link' => 'users.php', 'page' => 'users'],
        ['name' => 'Sales', 'icon' => 'bi-cart3', 'link' => 'sales.php', 'page' => 'sales'],
        ['name' => 'Financial Reports', 'icon' => 'bi-graph-up', 'link' => 'reports.php', 'page' => 'reports'],
    ];
} elseif ($current_role === 'teacher') {
    $menu_items = [
        ['name' => 'Dashboard', 'icon' => 'bi-speedometer2', 'link' => 'dashboard.php', 'page' => 'dashboard'],
        ['name' => 'Products', 'icon' => 'bi-box-seam', 'link' => 'products.php', 'page' => 'products'],
        ['name' => 'Purchase History', 'icon' => 'bi-clock-history', 'link' => 'history.php', 'page' => 'history'],
        ['name' => 'Financial Reports', 'icon' => 'bi-graph-up', 'link' => 'reports.php', 'page' => 'reports'],
    ];
} else {
    $menu_items = [
        ['name' => 'Dashboard', 'icon' => 'bi-speedometer2', 'link' => 'dashboard.php', 'page' => 'dashboard'],
        ['name' => 'Recent Purchases', 'icon' => 'bi-clock-history', 'link' => 'purchases.php', 'page' => 'purchases'],
        ['name' => 'Available Products', 'icon' => 'bi-box-seam', 'link' => 'products.php', 'page' => 'products'],
        ['name' => 'Sales', 'icon' => 'bi-cart3', 'link' => 'sales.php', 'page' => 'sales'],
    ];
}

// Role labels and colors
$role_labels = [
    'admin' => ['label' => 'Admin', 'color' => '#dc2626'],
    'teacher' => ['label' => 'Teacher', 'color' => '#059669'],
    'student' => ['label' => 'Student', 'color' => '#2563eb']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'School Cooperative'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0891b2;
            --primary-dark: #0e7490;
            --primary-light: #22d3ee;
            --secondary-color: #8b5cf6;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --info-color: #2563eb;
            --sidebar-width: 250px;
            --header-height: 60px;
            --bg-light: #f1f5f9;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-brand {
            display: flex;
            align-items: center;
            color: #ffffff;
            text-decoration: none;
        }
        
        .sidebar-brand .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }
        
        .sidebar-brand .logo i {
            font-size: 20px;
            color: #ffffff;
        }
        
        .sidebar-brand h4 {
            margin: 0;
            font-weight: 700;
            font-size: 16px;
        }
        
        .sidebar-brand small {
            font-size: 10px;
            color: #94a3b8;
        }
        
        .sidebar-menu {
            padding: 12px 0;
        }
        
        .menu-label {
            padding: 8px 16px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 10px 16px;
            color: #94a3b8;
            text-decoration: none;
            border-left: 3px solid transparent;
            margin: 2px 0;
        }
        
        .menu-item:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
        }
        
        .menu-item.active {
            background: rgba(8, 145, 178, 0.2);
            color: #ffffff;
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            font-size: 18px;
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .menu-item span {
            font-size: 13px;
            font-weight: 500;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        
        /* Top Header */
        .top-header {
            height: var(--header-height);
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .header-left {
            display: flex;
            align-items: center;
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            color: var(--text-dark);
            cursor: pointer;
            padding: 4px;
            margin-right: 10px;
        }
        
        .page-title h5 {
            margin: 0;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 16px;
        }
        
        .page-title p {
            margin: 0;
            font-size: 11px;
            color: var(--text-muted);
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-info-display {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-info .name {
            font-weight: 600;
            font-size: 12px;
            color: var(--text-dark);
        }
        
        .user-info .role-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 600;
            color: #ffffff;
        }
        
        /* Content Area */
        .content-area {
            padding: 20px;
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            background: #ffffff;
        }
        
        .card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            padding: 14px 18px;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .card-body {
            padding: 18px;
        }
        
        /* Stat Cards */
        .stat-card {
            border-radius: 10px;
            padding: 18px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .stat-card.primary { background: linear-gradient(135deg, #0891b2, #06b6d4); }
        .stat-card.success { background: linear-gradient(135deg, #059669, #10b981); }
        .stat-card.warning { background: linear-gradient(135deg, #d97706, #f59e0b); }
        .stat-card.danger { background: linear-gradient(135deg, #dc2626, #ef4444); }
        .stat-card.info { background: linear-gradient(135deg, #2563eb, #3b82f6); }
        
        .stat-card .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .stat-card .stat-value {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        
        .stat-card .stat-label {
            font-size: 12px;
            opacity: 0.9;
        }
        
        /* Buttons */
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 13px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            padding: 8px 14px;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-success {
            background: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-success:hover {
            background: #047857;
            border-color: #047857;
        }
        
        .btn-danger {
            background: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background: #b91c1c;
            border-color: #b91c1c;
        }
        
        .btn-warning {
            background: var(--warning-color);
            border-color: var(--warning-color);
            color: #ffffff;
        }
        
        .btn-warning:hover {
            background: #b45309;
            border-color: #b45309;
            color: #ffffff;
        }
        
        .btn-secondary {
            background: #64748b;
            border-color: #64748b;
        }
        
        .btn-secondary:hover {
            background: #475569;
            border-color: #475569;
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-danger {
            color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-outline-danger:hover {
            background: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        /* Forms */
        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: none;
        }
        
        .form-label {
            font-weight: 500;
            font-size: 12px;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        
        /* Tables */
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background: var(--bg-light);
            border-bottom: 2px solid var(--border-color);
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            padding: 12px 14px;
        }
        
        .table tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
        }
        
        .table tbody tr:hover {
            background: rgba(8, 145, 178, 0.03);
        }
        
        /* Badges */
        .badge {
            padding: 4px 8px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 10px;
        }
        
        /* Modal */
        .modal-content {
            border: none;
            border-radius: 12px;
        }
        
        .modal-header {
            border-bottom: 1px solid var(--border-color);
            padding: 14px 18px;
        }
        
        .modal-body {
            padding: 18px;
        }
        
        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 12px 18px;
        }
        
        /* Quick Links Grid */
        .quick-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 14px;
            background: #ffffff;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-dark);
            border: 2px solid transparent;
        }
        
        .quick-link:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .quick-link .icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 10px;
            color: #ffffff;
        }
        
        .quick-link .icon.primary { background: linear-gradient(135deg, #0891b2, #06b6d4); }
        .quick-link .icon.success { background: linear-gradient(135deg, #059669, #10b981); }
        .quick-link .icon.warning { background: linear-gradient(135deg, #d97706, #f59e0b); }
        .quick-link .icon.danger { background: linear-gradient(135deg, #dc2626, #ef4444); }
        .quick-link .icon.info { background: linear-gradient(135deg, #2563eb, #3b82f6); }
        
        .quick-link span {
            font-weight: 600;
            font-size: 13px;
        }
        
        /* Alerts */
        .alert {
            border: none;
            border-radius: 8px;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }
            
            .overlay.show {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
            .content-area {
                padding: 14px 10px;
            }
            
            .stat-card .stat-value {
                font-size: 20px;
            }
            
            .top-header {
                padding: 0 10px;
            }
            
            .user-info {
                display: none;
            }
        }
    </style>
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>
    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <div class="logo">
                    <i class="bi bi-shop"></i>
                </div>
                <div>
                    <h4>Cooperative</h4>
                    <small>Management System</small>
                </div>
            </a>
        </div>
        
        <nav class="sidebar-menu">
            <div class="menu-label">Main Menu</div>
            <?php foreach ($menu_items as $item): ?>
                <a href="<?php echo $item['link']; ?>" 
                   class="menu-item <?php echo $current_page === $item['page'] ? 'active' : ''; ?>">
                    <i class="bi <?php echo $item['icon']; ?>"></i>
                    <span><?php echo $item['name']; ?></span>
                </a>
            <?php endforeach; ?>
            
        </nav>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>
                <div class="page-title">
                    <h5><?php echo $page_title ?? 'Dashboard'; ?></h5>
                    <p><?php echo date('l, d F Y'); ?></p>
                </div>
            </div>
            
            <div class="header-right">
                <div class="user-info-display">
                    <div class="user-info me-2">
                        <div class="name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                        <span class="role-badge" style="background: <?php echo $role_labels[$current_role]['color']; ?>">
                            <?php echo $role_labels[$current_role]['label']; ?>
                        </span>
                    </div>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Content Area -->
        <div class="content-area">
