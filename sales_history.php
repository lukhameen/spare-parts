<?php
$page_title = 'Sales History';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Admin only
if ($current_user['role'] !== 'admin') {
    header('Location: /sales.php');
    exit();
}

// Get date range from filter
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$seller_id = $_GET['seller_id'] ?? '';

// Build query
$where_clauses = ["s.is_approved = 1"];
$params = [];
$types = '';

if ($date_from && $date_to) {
    $where_clauses[] = "s.sale_date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= 'ss';
} elseif ($date_from) {
    $where_clauses[] = "s.sale_date >= ?";
    $params[] = $date_from;
    $types .= 's';
} elseif ($date_to) {
    $where_clauses[] = "s.sale_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($search) {
    $where_clauses[] = "(p.name LIKE ? OR s.product_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if ($seller_id) {
    $where_clauses[] = "s.user_id = ?";
    $params[] = $seller_id;
    $types .= 'i';
}

$where_sql = implode(' AND ', $where_clauses);

$sales = executeQuery(
    "SELECT s.*, p.name as product_name, u.full_name as seller_name
     FROM sales s
     LEFT JOIN products p ON s.product_id = p.id
     LEFT JOIN users u ON s.user_id = u.id
     WHERE $where_sql
     ORDER BY s.sale_date DESC, s.created_at DESC",
    !empty($params) ? $params : null,
    !empty($types) ? $types : null
);

// Get summary
$summary_result = executeQuery(
    "SELECT COUNT(*) as count, SUM(total_amount) as total_sales, SUM(profit) as total_profit
     FROM sales s
     WHERE $where_sql",
    !empty($params) ? $params : null,
    !empty($types) ? $types : null
);
$summary = $summary_result->fetch_assoc();

// Get sellers for filter
$sellers = executeQuery("SELECT id, full_name FROM users WHERE role = 'seller' ORDER BY full_name");
?>

<div class="page-header">
    <h1>Sales History</h1>
    <p>Search and view all approved sales</p>
</div>

<div class="card">
    <div class="card-header">
        <h2>Search Sales</h2>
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
            <label for="search">Product Name</label>
            <input type="text" id="search" name="search" class="form-control" placeholder="Search product..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="form-group">
            <label for="seller_id">Seller</label>
            <select id="seller_id" name="seller_id" class="form-control">
                <option value="">All Sellers</option>
                <?php if ($sellers && $sellers->num_rows > 0): ?>
                    <?php while ($seller = $sellers->fetch_assoc()): ?>
                        <option value="<?php echo $seller['id']; ?>" <?php echo $seller_id == $seller['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($seller['full_name']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Search
            </button>
            <a href="/sales_history.php" class="btn btn-secondary">
                <i class="fas fa-redo"></i> Reset
            </a>
        </div>
    </form>
</div>

<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-value"><?php echo $summary['count'] ?? 0; ?></div>
            <div class="stat-label">Total Sales</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($summary['total_sales'] ?? 0, 2); ?></div>
            <div class="stat-label">Total Amount</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($summary['total_profit'] ?? 0, 2); ?></div>
            <div class="stat-label">Total Profit</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Sales Results</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <th>Profit</th>
                    <th>Sold By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($sales && $sales->num_rows > 0): ?>
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $sale['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $sale['quantity']; ?></td>
                            <td>TZS <?php echo number_format($sale['actual_sale_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td>
                                <span class="badge badge-success">
                                    TZS <?php echo number_format($sale['profit'], 2); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($sale['seller_name'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="/receipt.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fas fa-receipt"></i> Receipt
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #6b7280;">No sales found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
