<?php
$page_title = 'Losses';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission for other losses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $description = $_POST['description'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $loss_date = $_POST['loss_date'] ?? date('Y-m-d');

    if (!empty($description) && $amount > 0) {
        $result = insertData(
            "INSERT INTO losses (source_type, source_id, description, amount, loss_date)
             VALUES ('other', NULL, ?, ?, ?)",
            [$description, $amount, $loss_date]
        );

        if ($result) {
            $message = 'Loss recorded successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to record loss.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $result = executeUpdate("DELETE FROM losses WHERE id = ? AND source_type = 'other'", [$id]);

    if ($result) {
        $message = 'Loss deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to delete loss.';
        $message_type = 'danger';
    }
}

// Get date range filter
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-t'); // Last day of current month

// Get all losses with filter
$losses = executeQuery(
    "SELECT * FROM losses WHERE loss_date BETWEEN ? AND ? ORDER BY loss_date DESC",
    [$date_from, $date_to]
);

// Calculate totals by type
$repair_losses = executeQuery(
    "SELECT SUM(amount) as total FROM losses WHERE source_type = 'repair' AND loss_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$repair_total = $repair_losses->fetch_assoc()['total'] ?? 0;

$other_losses = executeQuery(
    "SELECT SUM(amount) as total FROM losses WHERE source_type = 'other' AND loss_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$other_total = $other_losses->fetch_assoc()['total'] ?? 0;

$total_losses = $repair_total + $other_total;

// Get profit for the period
$profit_result = executeQuery(
    "SELECT SUM(profit) as total_profit FROM sales WHERE sale_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$gross_profit = $profit_result->fetch_assoc()['total_profit'] ?? 0;

// Get spendings for the period
$spendings_result = executeQuery(
    "SELECT SUM(amount) as total_spendings FROM spendings WHERE spend_date BETWEEN ? AND ? AND is_submitted = 1",
    [$date_from, $date_to]
);
$total_spendings = $spendings_result->fetch_assoc()['total_spendings'] ?? 0;

// Calculate net profit
$net_profit = $gross_profit - $total_losses - $total_spendings;
?>

<div class="page-header">
    <h1>Losses</h1>
    <p>Track and manage business losses</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Filter by Date Range</h2>
    </div>
    <form method="GET" class="filter-bar">
        <div class="form-group">
            <label for="date_from">From Date</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
        </div>
        <div class="form-group">
            <label for="date_to">To Date</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
        </div>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($repair_total, 2); ?></div>
            <div class="stat-label">Repair Losses</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($other_total, 2); ?></div>
            <div class="stat-label">Other Losses</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_losses, 2); ?></div>
            <div class="stat-label">Total Losses</div>
        </div>
    </div>

    <div class="stat-card <?php echo $net_profit >= 0 ? 'success' : 'danger'; ?>">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($net_profit, 2); ?></div>
            <div class="stat-label">Net Profit After Losses</div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Add Other Loss</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="add">

        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="description">Description *</label>
                <input type="text" id="description" name="description" class="form-control"
                       placeholder="e.g., Damaged inventory, Theft, etc..." required>
            </div>

            <div class="form-group">
                <label for="amount">Amount *</label>
                <input type="number" id="amount" name="amount" class="form-control"
                       step="0.01" min="0" required>
            </div>

            <div class="form-group">
                <label for="loss_date">Loss Date *</label>
                <input type="date" id="loss_date" name="loss_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Loss
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Loss History</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($losses && $losses->num_rows > 0): ?>
                    <?php while ($loss = $losses->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $loss['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($loss['loss_date'])); ?></td>
                            <td>
                                <?php if ($loss['source_type'] === 'repair'): ?>
                                    <span class="badge badge-warning">Repair</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Other</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($loss['description']); ?></td>
                            <td>
                                <span class="badge badge-danger">
                                    TZS <?php echo number_format($loss['amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($loss['source_type'] === 'other'): ?>
                                    <a href="?delete=<?php echo $loss['id']; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this loss?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                <?php else: ?>
                                    <span style="color: #6b7280; font-size: 12px;">From Repairs</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6b7280;">No losses recorded for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
