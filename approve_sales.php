<?php
$page_title = 'Approve Sales';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Admin only
if ($current_user['role'] !== 'admin') {
    header('Location: /sales.php');
    exit();
}

$message = '';
$message_type = 'success';

// Handle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $sale_id = $_POST['sale_id'] ?? 0;

    if ($_POST['action'] === 'approve' && $sale_id) {
        $approved_by = $current_user['id'];
        $approved_at = date('Y-m-d H:i:s');

        $result = executeUpdate(
            "UPDATE sales SET is_approved = 1, approved_by = ?, approved_at = ? WHERE id = ?",
            [$approved_by, $approved_at, $sale_id]
        );

        if ($result !== false && $result >= 0) {
            $message = 'Sale approved successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to approve sale.';
            $message_type = 'danger';
        }
    } elseif ($_POST['action'] === 'reject' && $sale_id) {
        // Get sale details before deleting
        $sale_result = executeQuery("SELECT * FROM sales WHERE id = ?", [$sale_id]);
        $sale_data = $sale_result->fetch_assoc();

        if ($sale_data) {
            $conn = getDBConnection();
            $conn->begin_transaction();

            try {
                // Return stock
                $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
                $stmt->bind_param("ii", $sale_data['quantity'], $sale_data['product_id']);
                $stmt->execute();
                $stmt->close();

                // Delete sale
                $stmt = $conn->prepare("DELETE FROM sales WHERE id = ?");
                $stmt->bind_param("i", $sale_id);
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                $message = 'Sale rejected and stock returned.';
                $message_type = 'success';
            } catch (Exception $e) {
                $conn->rollback();
                $message = 'Failed to reject sale: ' . $e->getMessage();
                $message_type = 'danger';
            }

            $conn->close();
        }
    }
}

// Get pending sales
$pending_sales = executeQuery(
    "SELECT s.*, p.name as product_name, u.full_name as seller_name
     FROM sales s
     LEFT JOIN products p ON s.product_id = p.id
     LEFT JOIN users u ON s.user_id = u.id
     WHERE s.is_approved = 0
     ORDER BY s.created_at DESC"
);

$pending_count = $pending_sales ? $pending_sales->num_rows : 0;
?>

<div class="page-header">
    <h1>Approve Pending Sales</h1>
    <p>Review and approve sales made by sellers</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card warning">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $pending_count; ?></div>
            <div class="stat-label">Pending Sales</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Pending Sales</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Seller</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <th>Profit</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pending_sales && $pending_sales->num_rows > 0): ?>
                    <?php while ($sale = $pending_sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $sale['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['seller_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $sale['quantity']; ?></td>
                            <td>TZS <?php echo number_format($sale['actual_sale_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td>
                                <span class="badge badge-success">
                                    TZS <?php echo number_format($sale['profit'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="sale_id" value="<?php echo $sale['id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-success"
                                            onclick="return confirm('Approve this sale?')">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Reject this sale? Stock will be returned.')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: #6b7280;">No pending sales</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
