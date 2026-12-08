<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Redirect sellers to sales page
if ($current_user['role'] === 'seller') {
    header('Location: /sales.php');
    exit();
}

// Get date range from filter or default to today
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Get total sales
$sales_result = executeQuery(
    "SELECT SUM(total_amount) as total_sales, SUM(profit) as total_profit, COUNT(*) as total_count
     FROM sales WHERE sale_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$sales_data = $sales_result->fetch_assoc();
$total_sales = $sales_data['total_sales'] ?? 0;
$gross_profit = $sales_data['total_profit'] ?? 0;
$sales_count = $sales_data['total_count'] ?? 0;

// Get total purchases
$purchases_result = executeQuery(
    "SELECT SUM(total_cost) as total_purchases, COUNT(*) as total_count
     FROM purchases WHERE purchase_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$purchases_data = $purchases_result->fetch_assoc();
$total_purchases = $purchases_data['total_purchases'] ?? 0;
$purchases_count = $purchases_data['total_count'] ?? 0;

// Get total spendings (submitted only)
$spendings_result = executeQuery(
    "SELECT SUM(amount) as total_spendings FROM spendings
     WHERE spend_date BETWEEN ? AND ? AND is_submitted = 1",
    [$date_from, $date_to]
);
$spendings_data = $spendings_result->fetch_assoc();
$total_spendings = $spendings_data['total_spendings'] ?? 0;

// Get total losses
$losses_result = executeQuery(
    "SELECT SUM(amount) as total_losses FROM losses WHERE loss_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$losses_data = $losses_result->fetch_assoc();
$total_losses = $losses_data['total_losses'] ?? 0;

// Calculate net profit
$net_profit = $gross_profit - $total_spendings - $total_losses;

// Get low stock products
$low_stock = executeQuery("SELECT * FROM products WHERE stock_quantity < 10 ORDER BY stock_quantity ASC LIMIT 10");

// Get recent sales
$recent_sales = executeQuery(
    "SELECT s.*, p.name as product_name
     FROM sales s
     LEFT JOIN products p ON s.product_id = p.id
     ORDER BY s.created_at DESC LIMIT 10"
);

// Get product stock value
$stock_value_result = executeQuery("SELECT SUM(stock_quantity * purchase_price) as total_value FROM products");
$stock_value_data = $stock_value_result->fetch_assoc();
$total_stock_value = $stock_value_data['total_value'] ?? 0;
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Overview of your business performance</p>
</div>

<div class="card">
    <div class="card-header">
        <h2>Filter by Date Range</h2>
    </div>
    <form method="GET" class="filter-bar">
        <div class="form-group">
            <label for="date_from">From Date</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
        </div>
        <div class="form-group">
            <label for="date_to">To Date</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
            <a href="/dashboard.php" class="btn btn-secondary">
                <i class="fas fa-redo"></i> Reset
            </a>
        </div>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_sales, 2); ?></div>
            <div class="stat-label">Total Sales (<?php echo $sales_count; ?> transactions)</div>
        </div>
    </div>

    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($net_profit, 2); ?></div>
            <div class="stat-label">Net Profit</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_purchases, 2); ?></div>
            <div class="stat-label">Total Purchases (<?php echo $purchases_count; ?>)</div>
        </div>
    </div>

    <div class="stat-card warning">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_spendings, 2); ?></div>
            <div class="stat-label">Total Spendings</div>
        </div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($gross_profit, 2); ?></div>
            <div class="stat-label">Gross Profit</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_losses, 2); ?></div>
            <div class="stat-label">Total Losses</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-warehouse"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_stock_value, 2); ?></div>
            <div class="stat-label">Stock Value</div>
        </div>
    </div>

    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-value">
                <?php echo $total_sales > 0 ? number_format(($net_profit / $total_sales) * 100, 1) : '0'; ?>%
            </div>
            <div class="stat-label">Profit Margin</div>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <h2>Low Stock Alert</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Stock</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($low_stock && $low_stock->num_rows > 0): ?>
                        <?php while ($product = $low_stock->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo $product['stock_quantity']; ?></td>
                                <td>
                                    <?php if ($product['stock_quantity'] == 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #6b7280;">All products have sufficient stock</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Recent Sales</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_sales && $recent_sales->num_rows > 0): ?>
                        <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?></td>
                                <td>TZS <?php echo number_format($sale['total_amount'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #6b7280;">No sales recorded</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
