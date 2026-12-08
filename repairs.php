<?php
$page_title = 'Repairs';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $return_id = $_POST['return_id'] ?? null;
    $product_id = (int)($_POST['product_id'] ?? 0);
    $product_name = $_POST['product_name'] ?? '';
    $repair_cost = $_POST['repair_cost'] ?? 0;
    $description = $_POST['description'] ?? '';
    $repair_date = $_POST['repair_date'] ?? date('Y-m-d');

    if ($product_id && $repair_cost > 0) {
        $conn = getDBConnection();
        $conn->begin_transaction();

        try {
            // Insert repair record
            $stmt = $conn->prepare(
                "INSERT INTO repairs (return_id, product_id, product_name, repair_cost, description, repair_date)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("iisdss", $return_id, $product_id, $product_name, $repair_cost, $description, $repair_date);
            $stmt->execute();
            $repair_id = $stmt->insert_id;
            $stmt->close();

            // Add to losses table
            $loss_description = "Repair cost for: " . $product_name . " - " . $description;
            $stmt = $conn->prepare(
                "INSERT INTO losses (source_type, source_id, description, amount, loss_date)
                 VALUES ('repair', ?, ?, ?, ?)"
            );
            $stmt->bind_param("isds", $repair_id, $loss_description, $repair_cost, $repair_date);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $message = 'Repair recorded successfully and added to losses!';
            $message_type = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Failed to record repair: ' . $e->getMessage();
            $message_type = 'danger';
        }

        $conn->close();
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $conn = getDBConnection();
    $conn->begin_transaction();

    try {
        // Delete from losses
        $conn->query("DELETE FROM losses WHERE source_type = 'repair' AND source_id = $id");

        // Delete repair
        $conn->query("DELETE FROM repairs WHERE id = $id");

        $conn->commit();
        $message = 'Repair deleted successfully!';
        $message_type = 'success';
    } catch (Exception $e) {
        $conn->rollback();
        $message = 'Failed to delete repair.';
        $message_type = 'danger';
    }

    $conn->close();
}

// Get all returns for dropdown
$returns = executeQuery("SELECT * FROM returns ORDER BY created_at DESC LIMIT 100");

// Get repair history
$repairs = executeQuery(
    "SELECT r.*, ret.original_product_name as return_product
     FROM repairs r
     LEFT JOIN returns ret ON r.return_id = ret.id
     ORDER BY r.created_at DESC
     LIMIT 50"
);

// Calculate total repair costs
$total_result = executeQuery("SELECT SUM(repair_cost) as total FROM repairs");
$total_data = $total_result->fetch_assoc();
$total_repairs = $total_data['total'] ?? 0;
?>

<div class="page-header">
    <h1>Repairs</h1>
    <p>Track repair costs for returned items</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns: 1fr; margin-bottom: 24px;">
    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_repairs, 2); ?></div>
            <div class="stat-label">Total Repair Costs (Losses)</div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Record Repair</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" id="product_id" name="product_id">
        <input type="hidden" id="product_name" name="product_name">

        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
            <div class="form-group">
                <label for="return_id">Related Return (Optional)</label>
                <select id="return_id" name="return_id" class="form-control">
                    <option value="">Select Return</option>
                    <?php
                    $returns_copy = executeQuery("SELECT * FROM returns ORDER BY created_at DESC LIMIT 100");
                    while ($return = $returns_copy->fetch_assoc()):
                    ?>
                        <option value="<?php echo $return['id']; ?>">
                            Return #<?php echo $return['id']; ?> - <?php echo htmlspecialchars($return['original_product_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group product-search">
                <label for="product_search">Search Product *</label>
                <input type="text" id="product_search"
                       class="form-control product-search-input"
                       placeholder="Type to search products..."
                       autocomplete="off"
                       oninput="searchProduct(this, document.querySelector('.search-results'))">
                <div class="search-results" style="display: none;"></div>
            </div>

            <div class="form-group">
                <label for="repair_cost">Repair Cost *</label>
                <input type="number" id="repair_cost" name="repair_cost" class="form-control"
                       step="0.01" min="0" required>
            </div>

            <div class="form-group">
                <label for="repair_date">Repair Date *</label>
                <input type="date" id="repair_date" name="repair_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group" style="grid-column: 1 / -1;">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control"
                          placeholder="Describe the repair work done..."></textarea>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-tools"></i> Record Repair
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Repair History</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Description</th>
                    <th>Repair Cost</th>
                    <th>Return ID</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($repairs && $repairs->num_rows > 0): ?>
                    <?php while ($repair = $repairs->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $repair['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($repair['repair_date'])); ?></td>
                            <td><?php echo htmlspecialchars($repair['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($repair['description'] ?? '-'); ?></td>
                            <td>
                                <span class="badge badge-danger">
                                    TZS <?php echo number_format($repair['repair_cost'], 2); ?>
                                </span>
                            </td>
                            <td><?php echo $repair['return_id'] ? '#' . $repair['return_id'] : '-'; ?></td>
                            <td>
                                <a href="?delete=<?php echo $repair['id']; ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Delete this repair record? This will also remove it from losses.');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No repairs recorded</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function selectProduct(id, name, salePrice, purchasePrice, stock) {
    document.getElementById('product_id').value = id;
    document.getElementById('product_name').value = name;
    document.getElementById('product_search').value = name;
    document.querySelector('.search-results').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
