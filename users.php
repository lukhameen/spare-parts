<?php
$page_title = 'Users';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// Check if current user is admin
if ($current_user['role'] !== 'admin') {
    header('Location: /dashboard.php');
    exit();
}

$message = '';
$message_type = 'success';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $full_name = $_POST['full_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $role = $_POST['role'] ?? 'seller';

            if (!empty($username) && !empty($password) && !empty($full_name)) {
                // Check if username already exists
                $check = executeQuery("SELECT id FROM users WHERE username = ?", [$username]);

                if ($check && $check->num_rows > 0) {
                    $message = 'Username already exists!';
                    $message_type = 'danger';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $result = insertData(
                        "INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, ?, ?, ?)",
                        [$username, $hashed_password, $role, $full_name, $email]
                    );

                    if ($result) {
                        $message = 'User added successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to add user.';
                        $message_type = 'danger';
                    }
                }
            } else {
                $message = 'Please fill in all required fields.';
                $message_type = 'danger';
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = $_POST['id'] ?? 0;
            $username = $_POST['username'] ?? '';
            $full_name = $_POST['full_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $role = $_POST['role'] ?? 'seller';
            $password = $_POST['password'] ?? '';

            if ($id && !empty($username) && !empty($full_name)) {
                // Don't allow changing admin user's role
                $user_check = executeQuery("SELECT username FROM users WHERE id = ?", [$id]);
                $user_data = $user_check->fetch_assoc();

                if ($user_data['username'] === 'admin' && $role !== 'admin') {
                    $message = 'Cannot change admin user role!';
                    $message_type = 'danger';
                } else {
                    if (!empty($password)) {
                        // Update with new password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $result = executeUpdate(
                            "UPDATE users SET username = ?, password = ?, role = ?, full_name = ?, email = ? WHERE id = ?",
                            [$username, $hashed_password, $role, $full_name, $email, $id]
                        );
                    } else {
                        // Update without changing password
                        $result = executeUpdate(
                            "UPDATE users SET username = ?, role = ?, full_name = ?, email = ? WHERE id = ?",
                            [$username, $role, $full_name, $email, $id]
                        );
                    }

                    if ($result !== false) {
                        $message = 'User updated successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to update user.';
                        $message_type = 'danger';
                    }
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Don't allow deleting admin user
    $user_check = executeQuery("SELECT username FROM users WHERE id = ?", [$id]);
    $user_data = $user_check->fetch_assoc();

    if ($user_data['username'] === 'admin') {
        $message = 'Cannot delete admin user!';
        $message_type = 'danger';
    } else {
        $result = executeUpdate("DELETE FROM users WHERE id = ?", [$id]);

        if ($result) {
            $message = 'User deleted successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to delete user.';
            $message_type = 'danger';
        }
    }
}

// Get user for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = executeQuery("SELECT * FROM users WHERE id = ?", [$id]);
    if ($result && $result->num_rows > 0) {
        $edit_user = $result->fetch_assoc();
    }
}

// Get all users
$users = executeQuery("SELECT * FROM users ORDER BY created_at DESC");
?>

<div class="page-header">
    <h1>Users Management</h1>
    <p>Manage system users and access levels</p>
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
            <h2><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h2>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="<?php echo $edit_user ? 'edit' : 'add'; ?>">
            <?php if ($edit_user): ?>
                <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>"
                       <?php echo ($edit_user && $edit_user['username'] === 'admin') ? 'readonly' : ''; ?>
                       required>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       value="<?php echo $edit_user ? htmlspecialchars($edit_user['full_name']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" class="form-control" required
                        <?php echo ($edit_user && $edit_user['username'] === 'admin') ? 'disabled' : ''; ?>>
                    <option value="seller" <?php echo ($edit_user && $edit_user['role'] === 'seller') ? 'selected' : ''; ?>>
                        Seller (Sales Only)
                    </option>
                    <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>
                        Admin (Full Access)
                    </option>
                </select>
                <?php if ($edit_user && $edit_user['username'] === 'admin'): ?>
                    <input type="hidden" name="role" value="admin">
                <?php endif; ?>
                <small style="color: #6b7280;">
                    Seller: Can only access Sales page<br>
                    Admin: Full access to all features
                </small>
            </div>

            <div class="form-group">
                <label for="password">Password <?php echo $edit_user ? '(leave blank to keep current)' : '*'; ?></label>
                <input type="password" id="password" name="password" class="form-control"
                       <?php echo !$edit_user ? 'required' : ''; ?>>
                <?php if (!$edit_user): ?>
                    <small style="color: #6b7280;">Minimum 6 characters</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <?php echo $edit_user ? 'Update' : 'Add'; ?> User
                </button>
                <?php if ($edit_user): ?>
                    <a href="/users.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>All Users</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($user['username']); ?>
                                    <?php if ($user['id'] == $current_user['id']): ?>
                                        <span class="badge badge-success">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <span class="badge badge-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Seller</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <?php if ($user['username'] !== 'admin'): ?>
                                            <a href="?delete=<?php echo $user['id']; ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this user?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #6b7280; font-size: 12px;">Protected</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #6b7280;">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
