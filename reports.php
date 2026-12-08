<?php
$page_title = 'Reports';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Get date range from filter or default to today
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Get all sales for the period
$sales = executeQuery(
    "SELECT * FROM sales WHERE sale_date BETWEEN ? AND ? ORDER BY sale_date DESC",
    [$date_from, $date_to]
);

// Get sales summary
$sales_summary = executeQuery(
    "SELECT COUNT(*) as count, SUM(total_amount) as total_sales, SUM(profit) as gross_profit
     FROM sales WHERE sale_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$sales_data = $sales_summary->fetch_assoc();
$total_sales = $sales_data['total_sales'] ?? 0;
$gross_profit = $sales_data['gross_profit'] ?? 0;
$sales_count = $sales_data['count'] ?? 0;

// Get purchases for the period
$purchases = executeQuery(
    "SELECT p.*, s.name as supplier_name, pr.name as product_name
     FROM purchases p
     LEFT JOIN suppliers s ON p.supplier_id = s.id
     LEFT JOIN products pr ON p.product_id = pr.id
     WHERE p.purchase_date BETWEEN ? AND ?
     ORDER BY p.purchase_date DESC",
    [$date_from, $date_to]
);

// Get purchases summary
$purchases_summary = executeQuery(
    "SELECT COUNT(*) as count, SUM(total_cost) as total_purchases
     FROM purchases WHERE purchase_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$purchases_data = $purchases_summary->fetch_assoc();
$total_purchases = $purchases_data['total_purchases'] ?? 0;
$purchases_count = $purchases_data['count'] ?? 0;

// Get submitted spendings for the period
$spendings = executeQuery(
    "SELECT * FROM spendings
     WHERE spend_date BETWEEN ? AND ? AND is_submitted = 1
     ORDER BY spend_date DESC",
    [$date_from, $date_to]
);

// Get spendings summary
$spendings_summary = executeQuery(
    "SELECT SUM(amount) as total_spendings FROM spendings
     WHERE spend_date BETWEEN ? AND ? AND is_submitted = 1",
    [$date_from, $date_to]
);
$total_spendings = $spendings_summary->fetch_assoc()['total_spendings'] ?? 0;

// Get losses for the period
$losses = executeQuery(
    "SELECT * FROM losses WHERE loss_date BETWEEN ? AND ? ORDER BY loss_date DESC",
    [$date_from, $date_to]
);

// Get losses summary
$losses_summary = executeQuery(
    "SELECT SUM(amount) as total_losses FROM losses WHERE loss_date BETWEEN ? AND ?",
    [$date_from, $date_to]
);
$total_losses = $losses_summary->fetch_assoc()['total_losses'] ?? 0;

// Calculate net profit
$net_profit = $gross_profit - $total_spendings - $total_losses;
?>

<div class="page-header">
    <h1>Reports</h1>
    <p>Comprehensive business reports and analytics</p>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2>Select Report Period</h2>
    </div>
    <form method="GET" class="filter-bar">
        <div class="form-group">
            <label for="date_from">From Date</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
        </div>
        <div class="form-group">
            <label for="date_to">To Date</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-chart-bar"></i> Generate Report
            </button>
            <button type="button" onclick="window.print()" class="btn btn-secondary">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </form>
</div>

<div style="text-align: center; margin-bottom: 30px;">
    <h2 style="color: #8b5cf6; margin-bottom: 5px;">SK SPARE PARTS</h2>
    <h3 style="margin-bottom: 10px;">Business Report</h3>
    <p style="color: #6b7280;">
        Period: <?php echo date('F d, Y', strtotime($date_from)); ?> to <?php echo date('F d, Y', strtotime($date_to)); ?>
    </p>
</div>

<!-- Financial Summary -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_sales, 2); ?></div>
            <div class="stat-label">Total Sales (<?php echo $sales_count; ?>)</div>
        </div>
    </div>

    <div class="stat-card success">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($gross_profit, 2); ?></div>
            <div class="stat-label">Gross Profit</div>
        </div>
    </div>

    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_purchases, 2); ?></div>
            <div class="stat-label">Total Purchases (<?php echo $purchases_count; ?>)</div>
        </div>
    </div>

    <div class="stat-card warning">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_spendings, 2); ?></div>
            <div class="stat-label">Total Spendings</div>
        </div>
    </div>
</div>

<div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
    <div class="stat-card danger">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($total_losses, 2); ?></div>
            <div class="stat-label">Total Losses</div>
        </div>
    </div>

    <div class="stat-card <?php echo $net_profit >= 0 ? 'success' : 'danger'; ?>">
        <div class="stat-card-content">
            <div class="stat-icon">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-value">TZS <?php echo number_format($net_profit, 2); ?></div>
            <div class="stat-label">NET PROFIT</div>
        </div>
    </div>
</div>

<!-- Sales Details -->
<div class="card">
    <div class="card-header">
        <h2>Sales Details</h2>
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
                </tr>
            </thead>
            <tbody>
                <?php if ($sales && $sales->num_rows > 0): ?>
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $sale['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                            <td><?php echo $sale['quantity']; ?></td>
                            <td>TZS <?php echo number_format($sale['actual_sale_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td>TZS <?php echo number_format($sale['profit'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="5" style="text-align: right;">TOTALS:</td>
                        <td>TZS <?php echo number_format($total_sales, 2); ?></td>
                        <td>TZS <?php echo number_format($gross_profit, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No sales for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Purchases Details -->
<div class="card">
    <div class="card-header">
        <h2>Purchases Details</h2>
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
                    <th>Unit Price</th>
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
                            <td><?php echo htmlspecialchars($purchase['product_name']); ?></td>
                            <td><?php echo $purchase['quantity']; ?></td>
                            <td>TZS <?php echo number_format($purchase['buying_price'], 2); ?></td>
                            <td>TZS <?php echo number_format($purchase['total_cost'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="6" style="text-align: right;">TOTAL PURCHASES:</td>
                        <td>TZS <?php echo number_format($total_purchases, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6b7280;">No purchases for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Spendings Details -->
<div class="card">
    <div class="card-header">
        <h2>Spendings Details (Submitted)</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($spendings && $spendings->num_rows > 0): ?>
                    <?php while ($spending = $spendings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $spending['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($spending['spend_date'])); ?></td>
                            <td><?php echo htmlspecialchars($spending['description']); ?></td>
                            <td>TZS <?php echo number_format($spending['amount'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="3" style="text-align: right;">TOTAL SPENDINGS:</td>
                        <td>TZS <?php echo number_format($total_spendings, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6b7280;">No spendings for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Losses Details -->
<div class="card">
    <div class="card-header">
        <h2>Losses Details</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($losses && $losses->num_rows > 0): ?>
                    <?php while ($loss = $losses->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $loss['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($loss['loss_date'])); ?></td>
                            <td><?php echo ucfirst($loss['source_type']); ?></td>
                            <td><?php echo htmlspecialchars($loss['description']); ?></td>
                            <td>TZS <?php echo number_format($loss['amount'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="4" style="text-align: right;">TOTAL LOSSES:</td>
                        <td>TZS <?php echo number_format($total_losses, 2); ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #6b7280;">No losses for this period</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Profit Calculation -->
<div class="card">
    <div class="card-header">
        <h2>Profit Calculation</h2>
    </div>
    <div style="padding: 20px;">
        <table style="width: 100%; max-width: 600px; margin: 0 auto;">
            <tr style="border-bottom: 1px solid #e5e7eb;">
                <td style="padding: 12px; font-weight: 600;">Gross Profit (from sales):</td>
                <td style="padding: 12px; text-align: right; color: #10b981;">TZS <?php echo number_format($gross_profit, 2); ?></td>
            </tr>
            <tr style="border-bottom: 1px solid #e5e7eb;">
                <td style="padding: 12px;">Less: Spendings:</td>
                <td style="padding: 12px; text-align: right; color: #f59e0b;">-TZS <?php echo number_format($total_spendings, 2); ?></td>
            </tr>
            <tr style="border-bottom: 1px solid #e5e7eb;">
                <td style="padding: 12px;">Less: Losses:</td>
                <td style="padding: 12px; text-align: right; color: #ef4444;">-TZS <?php echo number_format($total_losses, 2); ?></td>
            </tr>
            <tr style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: white;">
                <td style="padding: 16px; font-weight: 700; font-size: 18px;">NET PROFIT:</td>
                <td style="padding: 16px; text-align: right; font-weight: 700; font-size: 18px;">
                    TZS <?php echo number_format($net_profit, 2); ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<div style="text-align: center; margin: 40px 0; color: #6b7280; font-size: 14px;">
    <p>Report generated on <?php echo date('F d, Y \a\t h:i A'); ?></p>
    <p>SK Spare Parts Management System</p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
