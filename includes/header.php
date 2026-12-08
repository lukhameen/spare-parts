<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();
$current_user = getCurrentUser();
$business_name = getSetting('business_name', 'SK Spare Parts');
$business_short = substr($business_name, 0, 20); // Short name for sidebar
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <i class="fas fa-car"></i>
            <h2><?php echo htmlspecialchars($business_short); ?></h2>
        </div>
        <nav class="nav-menu">
            <?php if ($current_user['role'] === 'admin'): ?>
            <a href="/dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="/categories.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i>
                <span>Categories</span>
            </a>
            <a href="/products.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i>
                <span>Products</span>
            </a>
            <a href="/suppliers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>">
                <i class="fas fa-truck"></i>
                <span>Suppliers</span>
            </a>
            <div class="nav-section">Transactions</div>
            <a href="/purchases.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'purchases.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Purchases</span>
            </a>
            <?php endif; ?>
            <a href="/sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
                <i class="fas fa-cash-register"></i>
                <span>Sales</span>
            </a>
            <?php if ($current_user['role'] === 'admin'): ?>
            <a href="/approve_sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'approve_sales.php' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i>
                <span>Approve Sales</span>
            </a>
            <a href="/sales_history.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales_history.php' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                <span>Sales History</span>
            </a>
            <?php else: ?>
            <a href="/my_sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'my_sales.php' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                <span>My Sales History</span>
            </a>
            <?php endif; ?>
            <a href="/spendings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'spendings.php' ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Spendings</span>
            </a>
            <div class="nav-section">Returns & Losses</div>
            <a href="/returns.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'returns.php' ? 'active' : ''; ?>">
                <i class="fas fa-undo"></i>
                <span>Returns/Exchange</span>
            </a>
            <a href="/return_history.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'return_history.php' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                <span>Return History</span>
            </a>
            <?php if ($current_user['role'] === 'admin'): ?>
            <a href="/repairs.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'repairs.php' ? 'active' : ''; ?>">
                <i class="fas fa-tools"></i>
                <span>Repairs</span>
            </a>
            <a href="/losses.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'losses.php' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Losses</span>
            </a>
            <div class="nav-section">Reports</div>
            <a href="/reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i>
                <span>Reports</span>
            </a>
            <a href="/stock_report.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'stock_report.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Stock Report</span>
            </a>
            <div class="nav-section">System</div>
            <a href="/users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="/settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            <?php endif; ?>
        </nav>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($current_user['full_name']); ?></span>
            <a href="/logout.php" class="logout-btn" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="content-wrapper">
