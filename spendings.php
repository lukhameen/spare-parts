<?php
$page_title = 'Spendings';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $description = $_POST['description'] ?? '';
            $amount = $_POST['amount'] ?? 0;
            $spend_date = $_POST['spend_date'] ?? date('Y-m-d');

            if (!empty($description) && $amount > 0) {
                $user_id = $current_user['id'];
                $result = insertData(
                    "INSERT INTO spendings (description, user_id, amount, spend_date, is_submitted)
                     VALUES (?, ?, ?, ?, 0)",
                    [$description, $user_id, $amount, $spend_date]
                );

                if ($result) {
                    $message = 'Spending added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add spending.';
                    $message_type = 'danger';
                }
            }
        }
    }
}

// Handle submit
if (isset($_GET['submit'])) {
    $id = $_GET['submit'];
    $result = executeUpdate(
        "UPDATE spendings SET is_submitted = 1, submitted_at = NOW() WHERE id = ?",
        [$id]
    );

    if ($result) {
        $message = 'Spending submitted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to submit spending.';
        $message_type = 'danger';
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $result = executeUpdate("DELETE FROM spendings WHERE id = ?", [$id]);

    if ($result) {
        $message = 'Spending deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to delete spending.';
        $message_type = 'danger';
    }
}

// Get pending spendings
$pending_spendings = executeQuery(
    "SELECT s.*, u.full_name as added_by_name FROM spendings s
     LEFT JOIN users u ON s.user_id = u.id
     WHERE s.is_submitted = 0 ORDER BY s.spend_date DESC"
);

// Get submitted spendings
$submitted_spendings = executeQuery(
    "SELECT s.*, u.full_name as added_by_name FROM spendings s
     LEFT JOIN users u ON s.user_id = u.id
     WHERE s.is_submitted = 1 ORDER BY s.submitted_at DESC LIMIT 50"
);

// Calculate totals
$pending_total_result = executeQuery("SELECT SUM(amount) as total FROM spendings WHERE is_submitted = 0");
$pending_total_data = $pending_total_result->fetch_assoc();
$pending_total = $pending_total_data['total'] ?? 0;

$submitted_total_result = executeQuery("SELECT SUM(amount) as total FROM spendings WHERE is_submitted = 1");
$submitted_total_data = $submitted_total_result->fetch_assoc();
$submitted_total = $submitted_total_data['total'] ?? 0;
?>

<div class="page-header">
    <h1>Spendings</h1>
    <p>Track shop expenses and operational costs</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom: 24px;">
    <div class="stat-card warning">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($pending_total, 2); ?></div>
            <div class="stat-label">Pending Spendings</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($submitted_total, 2); ?></div>
            <div class="stat-label">Submitted Spendings</div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Add New Spending</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="add">

        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="description">Description *</label>
                <input type="text" id="description" name="description" class="form-control"
                       placeholder="e.g., Electricity bill, Rent, Supplies..." required>
            </div>

            <div class="form-group">
                <label for="amount">Amount *</label>
                <input type="number" id="amount" name="amount" class="form-control"
                       step="0.01" min="0" required>
            </div>

            <div class="form-group">
                <label for="spend_date">Date *</label>
                <input type="date" id="spend_date" name="spend_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Spending
            </button>
        </div>
    </form>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Pending Spendings</h2>
        <span class="badge badge-warning">Not yet submitted for reports</span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Added By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pending_spendings && $pending_spendings->num_rows > 0): ?>
                    <?php while ($spending = $pending_spendings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $spending['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($spending['spend_date'])); ?></td>
                            <td><?php echo htmlspecialchars($spending['description']); ?></td>
                            <td>TZS <?php echo number_format($spending['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($spending['added_by_name'] ?? 'N/A'); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?submit=<?php echo $spending['id']; ?>" class="btn btn-sm btn-success"
                                       onclick="return confirm('Submit this spending? It will be included in reports.');">
                                        <i class="fas fa-check"></i> Submit
                                    </a>
                                    <a href="?delete=<?php echo $spending['id']; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this spending?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #6b7280;">No pending spendings</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Submitted Spendings</h2>
        <span class="badge badge-success">Included in reports</span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Spend Date</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Added By</th>
                    <th>Submitted At</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($submitted_spendings && $submitted_spendings->num_rows > 0): ?>
                    <?php while ($spending = $submitted_spendings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $spending['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($spending['spend_date'])); ?></td>
                            <td><?php echo htmlspecialchars($spending['description']); ?></td>
                            <td>TZS <?php echo number_format($spending['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($spending['added_by_name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($spending['submitted_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #6b7280;">No submitted spendings</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
