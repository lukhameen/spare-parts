<?php
$page_title = 'Return History';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Get date range from filter
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$return_type = $_GET['return_type'] ?? '';

// Build query
$where_clauses = [];
$params = [];
$types = '';

if ($date_from && $date_to) {
    $where_clauses[] = "r.return_date BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= 'ss';
} elseif ($date_from) {
    $where_clauses[] = "r.return_date >= ?";
    $params[] = $date_from;
    $types .= 's';
} elseif ($date_to) {
    $where_clauses[] = "r.return_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($search) {
    $where_clauses[] = "(r.original_product_name LIKE ? OR r.new_product_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if ($return_type) {
    $where_clauses[] = "r.return_type = ?";
    $params[] = $return_type;
    $types .= 's';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$returns = executeQuery(
    "SELECT r.*, s.product_name as original_sale_product, u.full_name as processed_by_name
     FROM returns r
     LEFT JOIN sales s ON r.sale_id = s.id
     LEFT JOIN users u ON r.user_id = u.id
     $where_sql
     ORDER BY r.created_at DESC",
    !empty($params) ? $params : null,
    !empty($types) ? $types : null
);

// Get summary
$summary_result = executeQuery(
    "SELECT
        COUNT(*) as total_count,
        SUM(CASE WHEN return_type = 'exchange_same' THEN 1 ELSE 0 END) as same_exchange_count,
        SUM(CASE WHEN return_type = 'exchange_different' THEN 1 ELSE 0 END) as diff_exchange_count,
        SUM(CASE WHEN return_type = 'cash_refund' THEN 1 ELSE 0 END) as refund_count,
        SUM(CASE WHEN difference_amount > 0 THEN difference_amount ELSE 0 END) as total_collected,
        SUM(CASE WHEN difference_amount < 0 THEN ABS(difference_amount) ELSE 0 END) as total_refunded
     FROM returns r
     $where_sql",
    !empty($params) ? $params : null,
    !empty($types) ? $types : null
);
$summary = $summary_result->fetch_assoc();
?>

<div class="page-header">
    <h1>Return & Exchange History</h1>
    <p>Complete history of all returns and exchanges</p>
</div>

<div class="card">
    <div class="card-header">
        <h2>Search Returns</h2>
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
            <label for="return_type">Return Type</label>
            <select id="return_type" name="return_type" class="form-control">
                <option value="">All Types</option>
                <option value="exchange_same" <?php echo $return_type === 'exchange_same' ? 'selected' : ''; ?>>Same Product Exchange</option>
                <option value="exchange_different" <?php echo $return_type === 'exchange_different' ? 'selected' : ''; ?>>Different Product Exchange</option>
                <option value="cash_refund" <?php echo $return_type === 'cash_refund' ? 'selected' : ''; ?>>Cash Refund</option>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Search
            </button>
            <a href="/return_history.php" class="btn btn-secondary">
                <i class="fas fa-redo"></i> Reset
            </a>
        </div>
    </form>
</div>

<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-undo"></i>
            </div>
            <div class="stat-value"><?php echo $summary['total_count'] ?? 0; ?></div>
            <div class="stat-label">Total Returns</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-exchange-alt"></i>
            </div>
            <div class="stat-value"><?php echo ($summary['same_exchange_count'] + $summary['diff_exchange_count']) ?? 0; ?></div>
            <div class="stat-label">Exchanges</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value"><?php echo $summary['refund_count'] ?? 0; ?></div>
            <div class="stat-label">Cash Refunds</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($summary['total_collected'] ?? 0, 2); ?></div>
            <div class="stat-label">Collected (Upgrades)</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($summary['total_refunded'] ?? 0, 2); ?></div>
            <div class="stat-label">Refunded</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Return Records</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Sale ID</th>
                    <th>Original Product</th>
                    <th>Return Type</th>
                    <th>New Product</th>
                    <th>Difference</th>
                    <th>Processed By</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($returns && $returns->num_rows > 0): ?>
                    <?php while ($return = $returns->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $return['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($return['return_date'])); ?></td>
                            <td>#<?php echo $return['sale_id']; ?></td>
                            <td><?php echo htmlspecialchars($return['original_product_name']); ?></td>
                            <td>
                                <?php
                                $type_labels = [
                                    'exchange_same' => '<span class="badge badge-warning">Same Product</span>',
                                    'exchange_different' => '<span class="badge badge-primary">Different Product</span>',
                                    'cash_refund' => '<span class="badge badge-danger">Cash Refund</span>'
                                ];
                                echo $type_labels[$return['return_type']] ?? $return['return_type'];
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($return['new_product_name'] ?? '-'); ?></td>
                            <td>
                                <?php if ($return['difference_amount'] > 0): ?>
                                    <span class="badge badge-danger">+TZS <?php echo number_format($return['difference_amount'], 2); ?></span>
                                <?php elseif ($return['difference_amount'] < 0): ?>
                                    <span class="badge badge-success">-TZS <?php echo number_format(abs($return['difference_amount']), 2); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">TZS 0.00</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($return['processed_by_name'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #6b7280;">No returns found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
