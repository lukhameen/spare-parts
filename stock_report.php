<?php
$page_title = 'Stock Report';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Redirect sellers to sales page
if ($current_user['role'] === 'seller') {
    header('Location: /sales.php');
    exit();
}

// Get current stock value
$stock_value_result = executeQuery(
    "SELECT
        SUM(stock_quantity * purchase_price) as total_purchase_value,
        SUM(stock_quantity * sale_price) as total_sale_value,
        SUM(stock_quantity) as total_items,
        COUNT(*) as total_products
     FROM products"
);
$stock_data = $stock_value_result->fetch_assoc();
$total_purchase_value = $stock_data['total_purchase_value'] ?? 0;
$total_sale_value = $stock_data['total_sale_value'] ?? 0;
$total_items = $stock_data['total_items'] ?? 0;
$total_products = $stock_data['total_products'] ?? 0;
$potential_profit = $total_sale_value - $total_purchase_value;

// Get all-time totals
$all_time_sales = executeQuery("SELECT SUM(total_amount) as total, SUM(profit) as profit, COUNT(*) as count FROM sales");
$sales_data = $all_time_sales->fetch_assoc();
$total_sales_amount = $sales_data['total'] ?? 0;
$total_profit_generated = $sales_data['profit'] ?? 0;
$total_sales_count = $sales_data['count'] ?? 0;

$all_time_purchases = executeQuery("SELECT SUM(total_cost) as total, COUNT(*) as count FROM purchases");
$purchases_data = $all_time_purchases->fetch_assoc();
$total_purchases_amount = $purchases_data['total'] ?? 0;
$total_purchases_count = $purchases_data['count'] ?? 0;

$all_time_spendings = executeQuery("SELECT SUM(amount) as total FROM spendings WHERE is_submitted = 1");
$spendings_data = $all_time_spendings->fetch_assoc();
$total_spendings = $spendings_data['total'] ?? 0;

$all_time_losses = executeQuery("SELECT SUM(amount) as total FROM losses");
$losses_data = $all_time_losses->fetch_assoc();
$total_losses = $losses_data['total'] ?? 0;

// Calculate net profit
$net_profit = $total_profit_generated - $total_spendings - $total_losses;

// Get inventory breakdown by category
$category_breakdown = executeQuery(
    "SELECT
        c.name as category_name,
        COUNT(p.id) as product_count,
        SUM(p.stock_quantity) as total_stock,
        SUM(p.stock_quantity * p.purchase_price) as purchase_value,
        SUM(p.stock_quantity * p.sale_price) as sale_value
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     GROUP BY p.category_id, c.name
     ORDER BY purchase_value DESC"
);

// Get top products by value
$top_products = executeQuery(
    "SELECT
        p.name,
        c.name as category,
        p.stock_quantity,
        p.purchase_price,
        p.sale_price,
        (p.stock_quantity * p.purchase_price) as total_value
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.stock_quantity > 0
     ORDER BY total_value DESC
     LIMIT 10"
);

// Get system start date (first record)
$start_date_result = executeQuery("SELECT MIN(created_at) as start_date FROM sales");
$start_date_data = $start_date_result->fetch_assoc();
$system_start_date = $start_date_data['start_date'] ?? date('Y-m-d');
?>

<div class="page-header">
    <h1>All-Time Stock Report</h1>
    <p>Complete business overview from <?php echo date('M d, Y', strtotime($system_start_date)); ?> to <?php echo date('M d, Y'); ?></p>
</div>

<!-- Summary Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-warehouse"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_purchase_value, 2); ?></div>
            <div class="stat-label">Current Stock Value (Purchase)</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-value"><?php echo number_format($total_items); ?></div>
            <div class="stat-label">Total Items in Stock</div>
        </div>
    </div>

    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_sale_value, 2); ?></div>
            <div class="stat-label">Potential Sale Value</div>
        </div>
    </div>

    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($potential_profit, 2); ?></div>
            <div class="stat-label">Potential Profit (If All Sold)</div>
        </div>
    </div>
</div>

<!-- All Time Statistics -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>All-Time Business Statistics</h2>
    </div>
    <div class="stats-grid" style="padding: 20px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: white; border-radius: 8px;">
            <div style="font-size: 32px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($total_sales_amount, 2); ?></div>
            <div style="font-size: 14px; opacity: 0.9;">Total Sales Revenue</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;"><?php echo number_format($total_sales_count); ?> transactions</div>
        </div>

        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border-radius: 8px;">
            <div style="font-size: 32px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($total_profit_generated, 2); ?></div>
            <div style="font-size: 14px; opacity: 0.9;">Total Profit Generated</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;">From all sales</div>
        </div>

        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; border-radius: 8px;">
            <div style="font-size: 32px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($total_purchases_amount, 2); ?></div>
            <div style="font-size: 14px; opacity: 0.9;">Total Purchases</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;"><?php echo number_format($total_purchases_count); ?> purchases</div>
        </div>

        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border-radius: 8px;">
            <div style="font-size: 32px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($total_spendings, 2); ?></div>
            <div style="font-size: 14px; opacity: 0.9;">Total Expenses</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;">Submitted spendings</div>
        </div>

        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); color: white; border-radius: 8px;">
            <div style="font-size: 32px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($total_losses, 2); ?></div>
            <div style="font-size: 14px; opacity: 0.9;">Total Losses</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;">All recorded losses</div>
        </div>

        <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, <?php echo $net_profit >= 0 ? '#10b981, #059669' : '#ef4444, #dc2626'; ?>); color: white; border-radius: 8px; grid-column: span 2;">
            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px;">TZS <?php echo number_format($net_profit, 2); ?></div>
            <div style="font-size: 16px; opacity: 0.9; font-weight: 600;">NET PROFIT (All Time)</div>
            <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;">Profit - Expenses - Losses</div>
        </div>
    </div>
</div>

<!-- Stock Breakdown by Category -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Current Stock Breakdown by Category</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Products</th>
                    <th>Total Stock</th>
                    <th>Purchase Value</th>
                    <th>Sale Value</th>
                    <th>Potential Profit</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($category_breakdown && $category_breakdown->num_rows > 0): ?>
                    <?php
                    $total_cat_purchase = 0;
                    $total_cat_sale = 0;
                    while ($cat = $category_breakdown->fetch_assoc()):
                        $total_cat_purchase += $cat['purchase_value'];
                        $total_cat_sale += $cat['sale_value'];
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cat['category_name'] ?? 'Uncategorized'); ?></td>
                            <td><?php echo $cat['product_count']; ?></td>
                            <td><?php echo number_format($cat['total_stock']); ?> items</td>
                            <td>TZS <?php echo number_format($cat['purchase_value'], 2); ?></td>
                            <td>TZS <?php echo number_format($cat['sale_value'], 2); ?></td>
                            <td>
                                <span class="badge badge-success">
                                    TZS <?php echo number_format($cat['sale_value'] - $cat['purchase_value'], 2); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="3" style="text-align: right;">TOTALS:</td>
                        <td>TZS <?php echo number_format($total_cat_purchase, 2); ?></td>
                        <td>TZS <?php echo number_format($total_cat_sale, 2); ?></td>
                        <td>
                            <span class="badge badge-success">
                                TZS <?php echo number_format($total_cat_sale - $total_cat_purchase, 2); ?>
                            </span>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6b7280;">No stock available</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Top Products by Value -->
<div class="card">
    <div class="card-header">
        <h2>Top 10 Products by Stock Value</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Stock Qty</th>
                    <th>Purchase Price</th>
                    <th>Sale Price</th>
                    <th>Total Value</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($top_products && $top_products->num_rows > 0): ?>
                    <?php $rank = 1; ?>
                    <?php while ($product = $top_products->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['category'] ?? '-'); ?></td>
                            <td><?php echo number_format($product['stock_quantity']); ?></td>
                            <td>TZS <?php echo number_format($product['purchase_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($product['sale_price'], 2); ?></td>
                            <td>
                                <strong>TZS <?php echo number_format($product['total_value'], 2); ?></strong>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No products in stock</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="text-align: center; margin: 40px 0; color: #6b7280; padding: 20px; background: #f9fafb; border-radius: 8px;">
    <p style="font-size: 14px; margin-bottom: 8px;">
        <strong>Report Period:</strong> <?php echo date('F d, Y', strtotime($system_start_date)); ?> to <?php echo date('F d, Y'); ?>
    </p>
    <p style="font-size: 14px; margin-bottom: 8px;">
        <strong>Total Products:</strong> <?php echo $total_products; ?> |
        <strong>Total Items:</strong> <?php echo number_format($total_items); ?>
    </p>
    <p style="font-size: 12px;">SK Spare Parts Management System - All-Time Stock Report</p>
    <button onclick="window.print()" class="btn btn-primary" style="margin-top: 16px;">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
