<?php
$page_title = 'Returns & Exchange';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

$message = '';
$message_type = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $sale_id = (int)($_POST['sale_id'] ?? 0);
    $original_product_id = (int)($_POST['original_product_id'] ?? 0);
    $original_product_name = $_POST['original_product_name'] ?? '';
    $original_amount = $_POST['original_amount'] ?? 0;
    $return_type = $_POST['return_type'] ?? '';
    $new_product_id = isset($_POST['new_product_id']) && $_POST['new_product_id'] !== '' ? (int)$_POST['new_product_id'] : null;
    $new_product_name = $_POST['new_product_name'] ?? null;
    $new_amount = $_POST['new_amount'] ?? null;
    $return_date = $_POST['return_date'] ?? date('Y-m-d');

    if ($sale_id && $original_product_id && $return_type) {
        $conn = getDBConnection();
        $conn->begin_transaction();

        try {
            // Get original sale details
            $sale_result = $conn->query("SELECT * FROM sales WHERE id = $sale_id");
            $sale = $sale_result->fetch_assoc();

            if (!$sale) {
                throw new Exception('Sale not found');
            }

            $difference_amount = 0;

            if ($return_type === 'exchange_same') {
                // Same product exchange - no price difference
                $difference_amount = 0;
            } elseif ($return_type === 'exchange_different' && $new_product_id) {
                // Different product exchange
                $difference_amount = $new_amount - $original_amount;

                // Get new product details
                $new_product_result = $conn->query("SELECT purchase_price FROM products WHERE id = $new_product_id");
                $new_product = $new_product_result->fetch_assoc();
                $new_purchase_price = $new_product['purchase_price'];

                // Calculate new profit for the exchanged product
                $new_total_amount = $new_amount * $sale['quantity'];
                $new_profit = ($new_amount - $new_purchase_price) * $sale['quantity'];

                // Update the original sale with new product information
                $stmt = $conn->prepare(
                    "UPDATE sales SET
                        product_id = ?,
                        product_name = ?,
                        actual_sale_price = ?,
                        purchase_price = ?,
                        total_amount = ?,
                        profit = ?
                     WHERE id = ?"
                );
                $stmt->bind_param("isidddi", $new_product_id, $new_product_name, $new_amount, $new_purchase_price, $new_total_amount, $new_profit, $sale_id);
                $stmt->execute();
                $stmt->close();

                // Update stock for new product (deduct)
                $conn->query("UPDATE products SET stock_quantity = stock_quantity - {$sale['quantity']} WHERE id = $new_product_id");
            } elseif ($return_type === 'cash_refund') {
                // Cash refund - reverse the sale
                $difference_amount = -$original_amount;

                // Update the original sale to reverse profit and amount
                $stmt = $conn->prepare("UPDATE sales SET total_amount = 0, profit = 0 WHERE id = ?");
                $stmt->bind_param("i", $sale_id);
                $stmt->execute();
                $stmt->close();
            }

            // Return original product to stock
            $conn->query("UPDATE products SET stock_quantity = stock_quantity + {$sale['quantity']} WHERE id = $original_product_id");

            // Insert return record
            $user_id = $current_user['id'];
            $stmt = $conn->prepare(
                "INSERT INTO returns (sale_id, original_product_id, original_product_name, original_amount,
                                     return_type, new_product_id, new_product_name, new_amount, difference_amount, return_date, user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "iisdsissdsi",
                $sale_id, $original_product_id, $original_product_name, $original_amount,
                $return_type, $new_product_id, $new_product_name, $new_amount, $difference_amount, $return_date, $user_id
            );
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $message = 'Return/Exchange processed successfully!';
            $message_type = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Failed to process return: ' . $e->getMessage();
            $message_type = 'danger';
        }

        $conn->close();
    } else {
        $message = 'Please fill in all required fields.';
        $message_type = 'danger';
    }
}

// Get return history
$returns = executeQuery(
    "SELECT r.*, s.product_name as original_sale_product
     FROM returns r
     LEFT JOIN sales s ON r.sale_id = s.id
     ORDER BY r.created_at DESC
     LIMIT 50"
);
?>

<div class="page-header">
    <h1>Returns & Exchange</h1>
    <p>Process product returns and exchanges</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Process Return/Exchange</h2>
    </div>
    <form method="POST" id="returnForm">
        <input type="hidden" name="action" value="add">
        <input type="hidden" id="original_product_id" name="original_product_id">
        <input type="hidden" id="original_product_name" name="original_product_name">
        <input type="hidden" id="original_amount" name="original_amount">
        <input type="hidden" id="new_product_id" name="new_product_id">
        <input type="hidden" id="new_product_name" name="new_product_name">
        <input type="hidden" id="new_amount" name="new_amount">

        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
            <div class="form-group">
                <label for="sale_id">Sale ID *</label>
                <div style="display: flex; gap: 10px;">
                    <input type="number" id="sale_id" name="sale_id" class="form-control" required>
                    <button type="button" class="btn btn-primary" onclick="searchSale()">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="return_date">Return Date *</label>
                <input type="date" id="return_date" name="return_date" class="form-control"
                       value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div id="sale_info" style="display: none; padding: 20px; background: #f9fafb; border-radius: 8px; margin-bottom: 20px;">
            <h3 style="margin-top: 0;">Original Sale Information</h3>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                <div>
                    <strong>Product:</strong>
                    <span id="display_product_name"></span>
                </div>
                <div>
                    <strong>Amount:</strong>
                    <span id="display_amount"></span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="return_type">Return Type *</label>
            <select id="return_type" name="return_type" class="form-control" required
                    onchange="toggleExchangeFields()">
                <option value="">Select Return Type</option>
                <option value="exchange_same">Exchange Same Product</option>
                <option value="exchange_different">Exchange Different Product</option>
                <option value="cash_refund">Cash Refund</option>
            </select>
        </div>

        <div id="exchange_fields" style="display: none;">
            <div class="form-group product-search">
                <label for="new_product_search">Search New Product *</label>
                <input type="text" id="new_product_search"
                       class="form-control product-search-input"
                       placeholder="Type to search products..."
                       autocomplete="off"
                       oninput="searchProduct(this, document.getElementById('new_search_results'))">
                <div id="new_search_results" class="search-results" style="display: none;"></div>
            </div>

            <div id="difference_display" class="badge" style="display: inline-block; margin-top: 10px;"></div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-exchange-alt"></i> Process Return/Exchange
            </button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Return History</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Sale ID</th>
                    <th>Original Product</th>
                    <th>Return Type</th>
                    <th>New Product</th>
                    <th>Difference</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($returns && $returns->num_rows > 0): ?>
                    <?php while ($return = $returns->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $return['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($return['return_date'])); ?></td>
                            <td><?php echo $return['sale_id']; ?></td>
                            <td><?php echo htmlspecialchars($return['original_product_name']); ?></td>
                            <td>
                                <?php
                                $type_labels = [
                                    'exchange_same' => 'Same Product',
                                    'exchange_different' => 'Different Product',
                                    'cash_refund' => 'Cash Refund'
                                ];
                                echo $type_labels[$return['return_type']] ?? $return['return_type'];
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($return['new_product_name'] ?? '-'); ?></td>
                            <td>
                                <?php if ($return['difference_amount'] > 0): ?>
                                    <span class="badge badge-danger">+TZS <?php echo number_format($return['difference_amount'], 2); ?></span>
                                <?php elseif ($return['difference_amount'] < 0): ?>
                                    <span class="badge badge-success">-TZS <?php echo number_format(abs($return['difference_amount']), 2); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">TZS 0.00</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No returns recorded</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function searchSale() {
    const saleId = document.getElementById('sale_id').value;

    if (!saleId) {
        alert('Please enter a sale ID');
        return;
    }

    fetch(`/api/get_sale.php?id=${saleId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('original_product_id').value = data.sale.product_id;
                document.getElementById('original_product_name').value = data.sale.product_name;
                document.getElementById('original_amount').value = data.sale.total_amount;

                document.getElementById('display_product_name').textContent = data.sale.product_name;
                document.getElementById('display_amount').textContent = '$' + parseFloat(data.sale.total_amount).toFixed(2);

                document.getElementById('sale_info').style.display = 'block';
            } else {
                alert('Sale not found');
                document.getElementById('sale_info').style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching sale information');
        });
}

function toggleExchangeFields() {
    const returnType = document.getElementById('return_type').value;
    const exchangeFields = document.getElementById('exchange_fields');

    if (returnType === 'exchange_different') {
        exchangeFields.style.display = 'block';
    } else {
        exchangeFields.style.display = 'none';
    }
}

function selectProduct(id, name, salePrice, purchasePrice, stock) {
    document.getElementById('new_product_id').value = id;
    document.getElementById('new_product_name').value = name;
    document.getElementById('new_amount').value = salePrice;
    document.getElementById('new_product_search').value = name;

    document.getElementById('new_search_results').style.display = 'none';

    calculateExchangeDifference();
}

function calculateExchangeDifference() {
    const originalAmount = parseFloat(document.getElementById('original_amount').value) || 0;
    const newAmount = parseFloat(document.getElementById('new_amount').value) || 0;
    const difference = newAmount - originalAmount;

    const diffDisplay = document.getElementById('difference_display');

    if (difference > 0) {
        diffDisplay.className = 'badge badge-danger';
        diffDisplay.textContent = 'Customer pays: $' + difference.toFixed(2);
    } else if (difference < 0) {
        diffDisplay.className = 'badge badge-success';
        diffDisplay.textContent = 'Refund: $' + Math.abs(difference).toFixed(2);
    } else {
        diffDisplay.className = 'badge badge-warning';
        diffDisplay.textContent = 'Equal exchange';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
