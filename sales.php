<?php
$page_title = 'Sales';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission - Multiple products sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_sale') {
    $cart_items = json_decode($_POST['cart_data'], true);
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');

    if (!empty($cart_items)) {
        $conn = getDBConnection();
        $conn->begin_transaction();

        try {
            $sale_ids = [];
            $user_id = $current_user['id'];
            $is_approved = ($current_user['role'] === 'admin') ? 1 : 0;
            $approved_by = ($current_user['role'] === 'admin') ? $user_id : null;
            $approved_at = ($current_user['role'] === 'admin') ? date('Y-m-d H:i:s') : null;

            foreach ($cart_items as $item) {
                $product_id = (int)$item['product_id'];
                $product_name = $item['product_name'];
                $quantity = (int)$item['quantity'];
                $actual_sale_price = $item['price'];
                $purchase_price = $item['purchase_price'];
                $original_sale_price = $item['original_price'];

                // Check stock availability
                $stock_check = $conn->query("SELECT stock_quantity FROM products WHERE id = $product_id");
                $stock_data = $stock_check->fetch_assoc();

                if (!$stock_data || $stock_data['stock_quantity'] < $quantity) {
                    throw new Exception("Insufficient stock for $product_name! Available: " . ($stock_data['stock_quantity'] ?? 0));
                }

                $total_amount = $quantity * $actual_sale_price;
                $profit = ($actual_sale_price - $purchase_price) * $quantity;

                // Insert sale record
                $stmt = $conn->prepare(
                    "INSERT INTO sales (product_id, product_name, user_id, quantity, original_sale_price, actual_sale_price, purchase_price, total_amount, profit, sale_date, is_approved, approved_by, approved_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("isiidddddsiis", $product_id, $product_name, $user_id, $quantity, $original_sale_price, $actual_sale_price, $purchase_price, $total_amount, $profit, $sale_date, $is_approved, $approved_by, $approved_at);
                $stmt->execute();
                $sale_ids[] = $stmt->insert_id;
                $stmt->close();

                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stmt->bind_param("ii", $quantity, $product_id);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();

            if ($current_user['role'] === 'seller') {
                $message = count($cart_items) . ' items recorded and pending admin approval!';
                $message_type = 'warning';
            } else {
                $message = 'Sale completed successfully with ' . count($cart_items) . ' items!';
                $message_type = 'success';
                // Redirect to receipt page for first item
                if (!empty($sale_ids)) {
                    header("Location: /receipt.php?id=" . $sale_ids[0]);
                    exit();
                }
            }
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Failed to complete sale: ' . $e->getMessage();
            $message_type = 'danger';
        }

        $conn->close();
    } else {
        $message = 'Cart is empty! Please add items to cart.';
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
    <p>Record product sales - Add multiple items to cart</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Add Products to Cart</h2>
    </div>
    <div style="padding: 20px;">
        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 120px; gap: 15px; margin-bottom: 15px;">
            <div class="form-group product-search" style="margin: 0;">
                <label for="product_search">Search Product</label>
                <input type="text" id="product_search"
                       class="form-control product-search-input"
                       placeholder="Type to search products..."
                       autocomplete="off"
                       oninput="searchProduct(this, document.querySelector('.search-results'))">
                <div class="search-results" style="display: none;"></div>
                <small id="stock_info" style="color: #6b7280;">Stock: <span id="stock_quantity">-</span></small>
            </div>

            <div class="form-group" style="margin: 0;">
                <label for="cart_quantity">Quantity</label>
                <input type="number" id="cart_quantity" class="form-control" min="1" value="1">
            </div>

            <div class="form-group" style="margin: 0;">
                <label for="cart_price">Unit Price (TZS)</label>
                <input type="number" id="cart_price" class="form-control" step="0.01" min="0">
            </div>

            <div class="form-group" style="margin: 0;">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-primary" onclick="addToCart()" style="width: 100%;">
                    <i class="fas fa-cart-plus"></i> Add
                </button>
            </div>
        </div>

        <input type="hidden" id="selected_product_id">
        <input type="hidden" id="selected_product_name">
        <input type="hidden" id="selected_purchase_price">
        <input type="hidden" id="selected_original_price">
    </div>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Shopping Cart (<span id="cart_count">0</span> items)</h2>
        <button type="button" class="btn btn-sm btn-danger" onclick="clearCart()">
            <i class="fas fa-trash"></i> Clear Cart
        </button>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="cart_items">
                <tr>
                    <td colspan="5" style="text-align: center; color: #6b7280;">Cart is empty</td>
                </tr>
            </tbody>
            <tfoot id="cart_footer" style="display: none;">
                <tr style="background: #f9fafb; font-weight: bold;">
                    <td colspan="3" style="text-align: right;">TOTAL:</td>
                    <td>TZS <span id="cart_total">0.00</span></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <form method="POST" id="checkout_form" style="padding: 20px; border-top: 1px solid #e5e7eb;">
        <input type="hidden" name="action" value="complete_sale">
        <input type="hidden" name="cart_data" id="cart_data">

        <div style="display: flex; gap: 20px; align-items: flex-end;">
            <div class="form-group" style="flex: 1; margin: 0;">
                <label for="sale_date">Sale Date *</label>
                <input type="date" id="sale_date" name="sale_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <button type="submit" class="btn btn-success" id="complete_sale_btn" disabled>
                <i class="fas fa-check-circle"></i> Complete Sale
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
                    <?php if ($current_user['role'] === 'admin'): ?>
                        <th>Profit</th>
                        <th>Sold By</th>
                    <?php endif; ?>
                    <th>Status</th>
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
                            <?php if ($current_user['role'] === 'admin'): ?>
                                <td>
                                    <span class="badge badge-success">
                                        TZS <?php echo number_format($sale['profit'], 2); ?>
                                    </span>
                                </td>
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
                        <td colspan="<?php echo $current_user['role'] === 'admin' ? '10' : '8'; ?>" style="text-align: center; color: #6b7280;">No sales recorded</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Shopping cart array
let cart = [];

// Override selectProduct to add to cart inputs
function selectProduct(id, name, salePrice, purchasePrice, stock) {
    document.getElementById('selected_product_id').value = id;
    document.getElementById('selected_product_name').value = name;
    document.getElementById('selected_purchase_price').value = purchasePrice;
    document.getElementById('selected_original_price').value = salePrice;
    document.getElementById('cart_price').value = salePrice;
    document.getElementById('product_search').value = name;
    document.getElementById('stock_quantity').textContent = stock;
    document.querySelector('.search-results').style.display = 'none';
}

// Add item to cart
function addToCart() {
    const productId = document.getElementById('selected_product_id').value;
    const productName = document.getElementById('selected_product_name').value;
    const quantity = parseInt(document.getElementById('cart_quantity').value);
    const price = parseFloat(document.getElementById('cart_price').value);
    const purchasePrice = parseFloat(document.getElementById('selected_purchase_price').value);
    const originalPrice = parseFloat(document.getElementById('selected_original_price').value);

    if (!productId || !quantity || !price) {
        alert('Please select a product, quantity, and price');
        return;
    }

    // Check if product already in cart
    const existingIndex = cart.findIndex(item => item.product_id == productId && item.price == price);

    if (existingIndex >= 0) {
        // Update quantity
        cart[existingIndex].quantity += quantity;
    } else {
        // Add new item
        cart.push({
            product_id: productId,
            product_name: productName,
            quantity: quantity,
            price: price,
            purchase_price: purchasePrice,
            original_price: originalPrice
        });
    }

    // Clear selection
    document.getElementById('selected_product_id').value = '';
    document.getElementById('selected_product_name').value = '';
    document.getElementById('product_search').value = '';
    document.getElementById('cart_quantity').value = '1';
    document.getElementById('cart_price').value = '';
    document.getElementById('stock_quantity').textContent = '-';

    updateCartDisplay();
}

// Remove item from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

// Clear entire cart
function clearCart() {
    if (cart.length > 0 && confirm('Clear entire cart?')) {
        cart = [];
        updateCartDisplay();
    }
}

// Update cart display
function updateCartDisplay() {
    const cartBody = document.getElementById('cart_items');
    const cartFooter = document.getElementById('cart_footer');
    const cartCount = document.getElementById('cart_count');
    const cartTotal = document.getElementById('cart_total');
    const completeBtn = document.getElementById('complete_sale_btn');

    if (cart.length === 0) {
        cartBody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #6b7280;">Cart is empty</td></tr>';
        cartFooter.style.display = 'none';
        completeBtn.disabled = true;
        cartCount.textContent = '0';
        return;
    }

    let total = 0;
    let html = '';

    cart.forEach((item, index) => {
        const itemTotal = item.quantity * item.price;
        total += itemTotal;

        html += `
            <tr>
                <td>${item.product_name}</td>
                <td>${item.quantity}</td>
                <td>TZS ${item.price.toFixed(2)}</td>
                <td>TZS ${itemTotal.toFixed(2)}</td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    cartBody.innerHTML = html;
    cartTotal.textContent = total.toFixed(2);
    cartFooter.style.display = 'table-footer-group';
    cartCount.textContent = cart.length;
    completeBtn.disabled = false;

    // Update hidden cart data
    document.getElementById('cart_data').value = JSON.stringify(cart);
}

// Submit handler
document.getElementById('checkout_form').addEventListener('submit', function(e) {
    if (cart.length === 0) {
        e.preventDefault();
        alert('Cart is empty!');
        return false;
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
