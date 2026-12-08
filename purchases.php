<?php
$page_title = 'Purchases';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $supplier_id = $_POST['supplier_id'] ?? null;
    $product_id = $_POST['product_id'] ?? 0;
    $quantity = $_POST['quantity'] ?? 0;
    $buying_price = $_POST['buying_price'] ?? 0;
    $selling_price = $_POST['selling_price'] ?? 0;
    $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');

    if ($product_id && $quantity > 0 && $buying_price >= 0) {
        $total_cost = $quantity * $buying_price;

        // Start transaction
        $conn = getDBConnection();
        $conn->begin_transaction();

        try {
            // Insert purchase record
            $stmt = $conn->prepare(
                "INSERT INTO purchases (supplier_id, product_id, quantity, buying_price, selling_price, total_cost, purchase_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("iiiddds", $supplier_id, $product_id, $quantity, $buying_price, $selling_price, $total_cost, $purchase_date);
            $stmt->execute();
            $stmt->close();

            // Update product stock and prices
            $stmt = $conn->prepare(
                "UPDATE products SET stock_quantity = stock_quantity + ?, purchase_price = ?, sale_price = ? WHERE id = ?"
            );
            $stmt->bind_param("iddi", $quantity, $buying_price, $selling_price, $product_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $message = 'Purchase recorded successfully!';
            $message_type = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Failed to record purchase: ' . $e->getMessage();
            $message_type = 'danger';
        }

        $conn->close();
    } else {
        $message = 'Please fill in all required fields correctly.';
        $message_type = 'danger';
    }
}

// Get all suppliers
$suppliers = executeQuery("SELECT * FROM suppliers ORDER BY name ASC");

// Get all products
$products = executeQuery("SELECT * FROM products ORDER BY name ASC");

// Get purchase history
$purchases = executeQuery(
    "SELECT p.*, s.name as supplier_name, pr.name as product_name
     FROM purchases p
     LEFT JOIN suppliers s ON p.supplier_id = s.id
     LEFT JOIN products pr ON p.product_id = pr.id
     ORDER BY p.created_at DESC
     LIMIT 50"
);
?>

<div class="page-header">
    <h1>Purchases</h1>
    <p>Record product purchases from suppliers</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>New Purchase</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="add">

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
            <div class="form-group">
                <label for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id" class="form-control">
                    <option value="">Select Supplier (Optional)</option>
                    <?php
                    $suppliers_copy = executeQuery("SELECT * FROM suppliers ORDER BY name ASC");
                    while ($supplier = $suppliers_copy->fetch_assoc()):
                    ?>
                        <option value="<?php echo $supplier['id']; ?>">
                            <?php echo htmlspecialchars($supplier['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="product_id">Product *</label>
                <select id="product_id" name="product_id" class="form-control" required>
                    <option value="">Select Product</option>
                    <?php
                    $products_copy = executeQuery("SELECT * FROM products ORDER BY name ASC");
                    while ($product = $products_copy->fetch_assoc()):
                    ?>
                        <option value="<?php echo $product['id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['stock_quantity']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" class="form-control" min="1" required>
            </div>

            <div class="form-group">
                <label for="buying_price">Buying Price (per unit) *</label>
                <input type="number" id="buying_price" name="buying_price" class="form-control"
                       step="0.01" min="0" required>
            </div>

            <div class="form-group">
                <label for="selling_price">Selling Price (per unit) *</label>
                <input type="number" id="selling_price" name="selling_price" class="form-control"
                       step="0.01" min="0" required>
            </div>

            <div class="form-group">
                <label for="purchase_date">Purchase Date *</label>
                <input type="date" id="purchase_date" name="purchase_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-shopping-cart"></i> Record Purchase
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Purchase History</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Buying Price</th>
                    <th>Selling Price</th>
                    <th>Total Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($purchases && $purchases->num_rows > 0): ?>
                    <?php while ($purchase = $purchases->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $purchase['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($purchase['purchase_date'])); ?></td>
                            <td><?php echo htmlspecialchars($purchase['supplier_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($purchase['product_name'] ?? 'N/A'); ?></td>
                            <td><?php echo $purchase['quantity']; ?></td>
                            <td>TZS <?php echo number_format($purchase['buying_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($purchase['selling_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($purchase['total_cost'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #6b7280;">No purchases recorded</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
