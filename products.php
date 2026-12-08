<?php
$page_title = 'Products';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = $_POST['name'] ?? '';
            $category_id = $_POST['category_id'] ?? null;
            $purchase_price = $_POST['purchase_price'] ?? 0;
            $sale_price = $_POST['sale_price'] ?? 0;
            $stock_quantity = $_POST['stock_quantity'] ?? 0;

            if (!empty($name)) {
                $result = insertData(
                    "INSERT INTO products (name, category_id, purchase_price, sale_price, stock_quantity)
                     VALUES (?, ?, ?, ?, ?)",
                    [$name, $category_id, $purchase_price, $sale_price, $stock_quantity]
                );

                if ($result) {
                    $message = 'Product added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add product.';
                    $message_type = 'danger';
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = $_POST['id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $category_id = $_POST['category_id'] ?? null;
            $purchase_price = $_POST['purchase_price'] ?? 0;
            $sale_price = $_POST['sale_price'] ?? 0;
            $stock_quantity = $_POST['stock_quantity'] ?? 0;

            if ($id && !empty($name)) {
                $result = executeUpdate(
                    "UPDATE products SET name = ?, category_id = ?, purchase_price = ?,
                     sale_price = ?, stock_quantity = ? WHERE id = ?",
                    [$name, $category_id, $purchase_price, $sale_price, $stock_quantity, $id]
                );

                if ($result !== false) {
                    $message = 'Product updated successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to update product.';
                    $message_type = 'danger';
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $result = executeUpdate("DELETE FROM products WHERE id = ?", [$id]);

    if ($result) {
        $message = 'Product deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to delete product.';
        $message_type = 'danger';
    }
}

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = executeQuery("SELECT * FROM products WHERE id = ?", [$id]);
    if ($result && $result->num_rows > 0) {
        $edit_product = $result->fetch_assoc();
    }
}

// Get all categories for dropdown
$categories = executeQuery("SELECT * FROM categories ORDER BY name ASC");

// Get all products with category names
$products = executeQuery(
    "SELECT p.*, c.name as category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.name ASC"
);
?>

<div class="page-header">
    <h1>Products</h1>
    <p>Manage spare parts inventory</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="<?php echo $edit_product ? 'edit' : 'add'; ?>">
        <?php if ($edit_product): ?>
            <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
            <div class="form-group">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">Select Category</option>
                    <?php
                    $categories_copy = executeQuery("SELECT * FROM categories ORDER BY name ASC");
                    while ($cat = $categories_copy->fetch_assoc()):
                    ?>
                        <option value="<?php echo $cat['id']; ?>"
                            <?php echo ($edit_product && $edit_product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="purchase_price">Purchase Price *</label>
                <input type="number" id="purchase_price" name="purchase_price" class="form-control"
                       step="0.01" min="0"
                       value="<?php echo $edit_product ? $edit_product['purchase_price'] : '0'; ?>" required>
            </div>

            <div class="form-group">
                <label for="sale_price">Sale Price *</label>
                <input type="number" id="sale_price" name="sale_price" class="form-control"
                       step="0.01" min="0"
                       value="<?php echo $edit_product ? $edit_product['sale_price'] : '0'; ?>" required>
            </div>

            <div class="form-group">
                <label for="stock_quantity">Stock Quantity *</label>
                <input type="number" id="stock_quantity" name="stock_quantity" class="form-control"
                       min="0"
                       value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>" required>
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary" style="margin-right: 10px;">
                    <i class="fas fa-save"></i>
                    <?php echo $edit_product ? 'Update' : 'Add'; ?> Product
                </button>
                <?php if ($edit_product): ?>
                    <a href="/products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>All Products</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Purchase Price</th>
                    <th>Sale Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products && $products->num_rows > 0): ?>
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                            <td>TZS <?php echo number_format($product['purchase_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($product['sale_price'], 2); ?></td>
                            <td>
                                <?php if ($product['stock_quantity'] == 0): ?>
                                    <span class="badge badge-danger"><?php echo $product['stock_quantity']; ?></span>
                                <?php elseif ($product['stock_quantity'] < 10): ?>
                                    <span class="badge badge-warning"><?php echo $product['stock_quantity']; ?></span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?php echo $product['stock_quantity']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?php echo $product['id']; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this product?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No products found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
