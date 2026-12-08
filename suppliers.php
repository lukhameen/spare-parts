<?php
$page_title = 'Suppliers';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = $_POST['name'] ?? '';
            $contact = $_POST['contact'] ?? '';
            $location = $_POST['location'] ?? '';

            if (!empty($name)) {
                $result = insertData(
                    "INSERT INTO suppliers (name, contact, location) VALUES (?, ?, ?)",
                    [$name, $contact, $location]
                );

                if ($result) {
                    $message = 'Supplier added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add supplier.';
                    $message_type = 'danger';
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = $_POST['id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $contact = $_POST['contact'] ?? '';
            $location = $_POST['location'] ?? '';

            if ($id && !empty($name)) {
                $result = executeUpdate(
                    "UPDATE suppliers SET name = ?, contact = ?, location = ? WHERE id = ?",
                    [$name, $contact, $location, $id]
                );

                if ($result !== false) {
                    $message = 'Supplier updated successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to update supplier.';
                    $message_type = 'danger';
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $result = executeUpdate("DELETE FROM suppliers WHERE id = ?", [$id]);

    if ($result) {
        $message = 'Supplier deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to delete supplier.';
        $message_type = 'danger';
    }
}

// Get supplier for editing
$edit_supplier = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = executeQuery("SELECT * FROM suppliers WHERE id = ?", [$id]);
    if ($result && $result->num_rows > 0) {
        $edit_supplier = $result->fetch_assoc();
    }
}

// Get all suppliers
$suppliers = executeQuery("SELECT * FROM suppliers ORDER BY name ASC");
?>

<div class="page-header">
    <h1>Suppliers</h1>
    <p>Manage supplier information</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <h2><?php echo $edit_supplier ? 'Edit Supplier' : 'Add New Supplier'; ?></h2>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="<?php echo $edit_supplier ? 'edit' : 'add'; ?>">
            <?php if ($edit_supplier): ?>
                <input type="hidden" name="id" value="<?php echo $edit_supplier['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">Supplier Name *</label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?php echo $edit_supplier ? htmlspecialchars($edit_supplier['name']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="contact">Contact</label>
                <input type="text" id="contact" name="contact" class="form-control"
                       value="<?php echo $edit_supplier ? htmlspecialchars($edit_supplier['contact']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <textarea id="location" name="location" class="form-control"><?php echo $edit_supplier ? htmlspecialchars($edit_supplier['location']) : ''; ?></textarea>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $edit_supplier ? 'Update' : 'Add'; ?> Supplier
                </button>
                <?php if ($edit_supplier): ?>
                    <a href="/suppliers.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>All Suppliers</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($suppliers && $suppliers->num_rows > 0): ?>
                        <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $supplier['id']; ?></td>
                                <td><?php echo htmlspecialchars($supplier['name']); ?></td>
                                <td><?php echo htmlspecialchars($supplier['contact'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($supplier['location'] ?? '-'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=<?php echo $supplier['id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this supplier?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #6b7280;">No suppliers found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
