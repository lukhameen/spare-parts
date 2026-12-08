<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
requireLogin();

$business_name = getSetting('business_name', 'SK Spare Parts');

$sale_id = $_GET['id'] ?? 0;

if (!$sale_id) {
    header('Location: /sales.php');
    exit();
}

$result = executeQuery("SELECT * FROM sales WHERE id = ?", [$sale_id]);

if (!$result || $result->num_rows === 0) {
    header('Location: /sales.php');
    exit();
}

$sale = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo $sale['id']; ?> - <?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: #f9fafb; padding: 40px;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 20px;">
            <button onclick="window.print()" class="btn btn-primary" style="margin-right: 10px;">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <a href="/sales.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Sales
            </a>
        </div>

        <div class="receipt">
            <div class="receipt-header">
                <h1 style="margin: 0; font-size: 28px; color: #8b5cf6;">
                    <i class="fas fa-car"></i> <?php echo strtoupper(htmlspecialchars($business_name)); ?>
                </h1>
                <p style="margin: 5px 0 0;">Car Spare Parts Specialist</p>
                <p style="margin: 5px 0 0; font-size: 12px;">Thank you for your business!</p>
            </div>

            <div style="margin: 20px 0; padding: 15px; background: #f9fafb; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <strong>Receipt No:</strong>
                    <span>#<?php echo str_pad($sale['id'], 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <strong>Date:</strong>
                    <span><?php echo date('F d, Y', strtotime($sale['sale_date'])); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <strong>Time:</strong>
                    <span><?php echo date('h:i A', strtotime($sale['created_at'])); ?></span>
                </div>
            </div>

            <div class="receipt-items">
                <h3 style="border-bottom: 2px solid #8b5cf6; padding-bottom: 10px; margin-bottom: 15px;">
                    ITEMS PURCHASED
                </h3>

                <div style="margin-bottom: 15px;">
                    <div style="font-weight: bold; font-size: 16px; margin-bottom: 5px;">
                        <?php echo htmlspecialchars($sale['product_name']); ?>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: #666; margin-bottom: 3px;">
                        <span>Quantity:</span>
                        <span><?php echo $sale['quantity']; ?> unit(s)</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: #666;">
                        <span>Unit Price:</span>
                        <span>TZS <?php echo number_format($sale['actual_sale_price'], 2); ?></span>
                    </div>
                </div>

                <div class="receipt-total" style="margin-top: 25px; padding-top: 15px; border-top: 2px solid #8b5cf6;">
                    <div style="display: flex; justify-content: space-between; font-size: 20px;">
                        <strong>TOTAL AMOUNT:</strong>
                        <strong style="color: #8b5cf6;">TZS <?php echo number_format($sale['total_amount'], 2); ?></strong>
                    </div>
                </div>
            </div>

            <div class="receipt-footer">
                <p style="margin: 5px 0;">*** THANK YOU ***</p>
                <p style="margin: 5px 0;">Please keep this receipt for your records</p>
                <p style="margin: 5px 0;">For inquiries, please contact us</p>
                <p style="margin: 10px 0 0; font-size: 11px; color: #999;">
                    Generated on <?php echo date('F d, Y \a\t h:i A'); ?>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Auto print option (commented out by default)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
