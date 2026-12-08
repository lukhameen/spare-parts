<?php
$page_title = 'Categories';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';

            if (!empty($name)) {
                $result = insertData(
                    "INSERT INTO categories (name, description) VALUES (?, ?)",
                    [$name, $description]
                );

                if ($result) {
                    $message = 'Category added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add category.';
                    $message_type = 'danger';
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = $_POST['id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';

            if ($id && !empty($name)) {
                $result = executeUpdate(
                    "UPDATE categories SET name = ?, description = ? WHERE id = ?",
                    [$name, $description, $id]
                );

                if ($result !== false) {
                    $message = 'Category updated successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to update category.';
                    $message_type = 'danger';
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $result = executeUpdate("DELETE FROM categories WHERE id = ?", [$id]);

    if ($result) {
        $message = 'Category deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to delete category.';
        $message_type = 'danger';
    }
}

// Get category for editing
$edit_category = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = executeQuery("SELECT * FROM categories WHERE id = ?", [$id]);
    if ($result && $result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
}

// Get all categories
$categories = executeQuery("SELECT * FROM categories ORDER BY name ASC");
?>

<div class="page-header">
    <h1>Categories</h1>
    <p>Manage product categories</p>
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
            <h2><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h2>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="<?php echo $edit_category ? 'edit' : 'add'; ?>">
            <?php if ($edit_category): ?>
                <input type="hidden" name="id" value="<?php echo $edit_category['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">Category Name *</label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?php echo $edit_category ? htmlspecialchars($edit_category['name']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control"><?php echo $edit_category ? htmlspecialchars($edit_category['description']) : ''; ?></textarea>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $edit_category ? 'Update' : 'Add'; ?> Category
                </button>
                <?php if ($edit_category): ?>
                    <a href="/categories.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>All Categories</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($categories && $categories->num_rows > 0): ?>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td><?php echo htmlspecialchars($category['name']); ?></td>
                                <td><?php echo htmlspecialchars($category['description'] ?? '-'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $category['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=<?php echo $category['id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this category?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #6b7280;">No categories found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
