<?php
$page_title = 'Sales';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';
$sale_id = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $product_id = $_POST['product_id'] ?? 0;
    $product_name = $_POST['product_name'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $original_sale_price = $_POST['original_sale_price'] ?? 0;
    $actual_sale_price = $_POST['actual_sale_price'] ?? 0;
    $purchase_price = $_POST['purchase_price'] ?? 0;
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');

    if ($product_id && $quantity > 0 && $actual_sale_price >= 0) {
        // Check stock availability
        $stock_check = executeQuery("SELECT stock_quantity FROM products WHERE id = ?", [$product_id]);
        $stock_data = $stock_check->fetch_assoc();

        if ($stock_data && $stock_data['stock_quantity'] >= $quantity) {
            $total_amount = $quantity * $actual_sale_price;
            $profit = ($actual_sale_price - $purchase_price) * $quantity;

            // Start transaction
            $conn = getDBConnection();
            $conn->begin_transaction();

            try {
                // Determine if sale needs approval
                $user_id = $current_user['id'];
                $is_approved = ($current_user['role'] === 'admin') ? 1 : 0;
                $approved_by = ($current_user['role'] === 'admin') ? $user_id : null;
                $approved_at = ($current_user['role'] === 'admin') ? date('Y-m-d H:i:s') : null;

                // Insert sale record
                $stmt = $conn->prepare(
                    "INSERT INTO sales (product_id, product_name, user_id, quantity, original_sale_price, actual_sale_price, purchase_price, total_amount, profit, sale_date, is_approved, approved_by, approved_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("isiidddddsiis", $product_id, $product_name, $user_id, $quantity, $original_sale_price, $actual_sale_price, $purchase_price, $total_amount, $profit, $sale_date, $is_approved, $approved_by, $approved_at);
                $stmt->execute();
                $sale_id = $stmt->insert_id;
                $stmt->close();

                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stmt->bind_param("ii", $quantity, $product_id);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                if ($current_user['role'] === 'seller') {
                    $message = 'Sale recorded and pending admin approval!';
                    $message_type = 'warning';
                } else {
                    $message = 'Sale recorded successfully!';
                    $message_type = 'success';
                    // Redirect to receipt page for admin
                    header("Location: /receipt.php?id=" . $sale_id);
                    exit();
                }
            } catch (Exception $e) {
                $conn->rollback();
                $message = 'Failed to record sale: ' . $e->getMessage();
                $message_type = 'danger';
            }

            $conn->close();
        } else {
            $message = 'Insufficient stock! Available: ' . ($stock_data['stock_quantity'] ?? 0);
            $message_type = 'danger';
        }
    } else {
        $message = 'Please fill in all required fields correctly.';
        $message_type = 'danger';
    }
}

// Get recent sales (show all for admin, only own for seller)
if ($current_user['role'] === 'admin') {
    $sales = executeQuery(
        "SELECT s.*, p.name as product_name, u.full_name as seller_name
         FROM sales s
         LEFT JOIN products p ON s.product_id = p.id
         LEFT JOIN users u ON s.user_id = u.id
         ORDER BY s.created_at DESC
         LIMIT 50"
    );
} else {
    $sales = executeQuery(
        "SELECT s.*, p.name as product_name, u.full_name as seller_name
         FROM sales s
         LEFT JOIN products p ON s.product_id = p.id
         LEFT JOIN users u ON s.user_id = u.id
         WHERE s.user_id = ?
         ORDER BY s.created_at DESC
         LIMIT 50",
        [$current_user['id']]
    );
}
?>

<div class="page-header">
    <h1>Sales</h1>
    <p>Record product sales</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>New Sale</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" id="product_id" name="product_id">
        <input type="hidden" id="product_name" name="product_name">
        <input type="hidden" id="original_sale_price" name="original_sale_price">
        <input type="hidden" id="purchase_price" name="purchase_price">

        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
            <div class="form-group product-search">
                <label for="product_search">Search Product *</label>
                <input type="text" id="product_search" name="product_search"
                       class="form-control product-search-input"
                       placeholder="Type to search products..."
                       autocomplete="off"
                       oninput="searchProduct(this, document.querySelector('.search-results'))">
                <div class="search-results" style="display: none;"></div>
                <small id="stock_info" style="color: #6b7280;">Stock: <span id="stock_quantity">-</span></small>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" class="form-control"
                       min="1" required oninput="calculateSaleTotal()">
            </div>

            <div class="form-group">
                <label for="actual_sale_price">Selling Price (per unit) *</label>
                <input type="number" id="actual_sale_price" name="actual_sale_price"
                       class="form-control" step="0.01" min="0" required oninput="calculateSaleTotal()">
                <small style="color: #6b7280;">Default price will be set automatically. Adjust if needed.</small>
            </div>

            <div class="form-group">
                <label for="sale_date">Sale Date *</label>
                <input type="date" id="sale_date" name="sale_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <div style="padding: 16px; background: #f3f4f6; border-radius: 8px; margin-bottom: 16px;">
                <strong>Total: TZS <span id="total_display">0.00</span></strong>
            </div>
            <button type="submit" class="btn btn-success">
                <i class="fas fa-cash-register"></i> Complete Sale
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Sales History</h2>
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
                    <?php if ($current_user['role'] === 'admin'): ?>
                        <th>Sold By</th>
                        <th>Status</th>
                    <?php else: ?>
                        <th>Status</th>
                    <?php endif; ?>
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
                            <?php if ($current_user['role'] === 'admin'): ?>
                                <td><?php echo htmlspecialchars($sale['seller_name'] ?? 'N/A'); ?></td>
                            <?php endif; ?>
                            <td>
                                <?php if ($sale['is_approved']): ?>
                                    <span class="badge badge-success">Approved</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($sale['is_approved']): ?>
                                    <a href="/receipt.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                        <i class="fas fa-receipt"></i> Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo $current_user['role'] === 'admin' ? '10' : '9'; ?>" style="text-align: center; color: #6b7280;">No sales recorded</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
