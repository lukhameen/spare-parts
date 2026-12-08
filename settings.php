<?php
$page_title = 'Settings';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Admin only
if ($current_user['role'] !== 'admin') {
    header('Location: /dashboard.php');
    exit();
}

$message = '';
$message_type = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    $business_name = trim($_POST['business_name'] ?? '');

    if (!empty($business_name)) {
        $result = updateSetting('business_name', $business_name);

        if ($result) {
            $message = 'Settings updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to update settings.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Business name cannot be empty.';
        $message_type = 'danger';
    }
}

// Get current settings
$business_name = getSetting('business_name', 'SK Spare Parts');
?>

<div class="page-header">
    <h1>System Settings</h1>
    <p>Configure your business settings</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>Business Information</h2>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="update_settings">

        <div class="form-group">
            <label for="business_name">Business Name *</label>
            <input type="text" id="business_name" name="business_name" class="form-control"
                   value="<?php echo htmlspecialchars($business_name); ?>" required>
            <small style="color: #6b7280;">This name will appear in the system header, receipts, and reports.</small>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Settings
            </button>
            <a href="/dashboard.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h2>System Information</h2>
    </div>
    <div style="padding: 20px;">
        <table style="width: 100%;">
            <tr>
                <td style="padding: 8px; font-weight: bold; width: 200px;">Application Name:</td>
                <td style="padding: 8px;">Spare Parts Management System</td>
            </tr>
            <tr style="background: #f9fafb;">
                <td style="padding: 8px; font-weight: bold;">Version:</td>
                <td style="padding: 8px;">1.0.0</td>
            </tr>
            <tr>
                <td style="padding: 8px; font-weight: bold;">Database:</td>
                <td style="padding: 8px;"><?php echo DB_NAME; ?></td>
            </tr>
            <tr style="background: #f9fafb;">
                <td style="padding: 8px; font-weight: bold;">Current User:</td>
                <td style="padding: 8px;"><?php echo htmlspecialchars($current_user['full_name']); ?> (<?php echo ucfirst($current_user['role']); ?>)</td>
            </tr>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
