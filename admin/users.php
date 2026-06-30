<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/templates/header.php';

$db = Database::getPDO();
$success = '';
$error = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$roleFilter = $_GET['role'] ?? '';

// Handle Form Submissions (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'cleaner');

    if (empty($name) || empty($email) || empty($role)) {
        $error = 'Please fill out all required fields.';
    } else {
        try {
            if ($action === 'add') {
                if (empty($password)) {
                    $error = 'Password is required for new users.';
                } else {
                    // Check email uniqueness
                    $checkEmail = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                    $checkEmail->execute([$email]);
                    if ($checkEmail->fetchColumn() > 0) {
                        $error = 'Email address already exists.';
                    } else {
                        // Generate API key for customer
                        $apiKey = null;
                        if ($role === 'customer') {
                            $apiKey = 'api_key_' . bin2hex(random_bytes(16));
                        }

                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        // INSERT user (CRUD - Create)
                        $stmt = $db->prepare("INSERT INTO users (name, email, password, role, api_key) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $hashedPassword, $role, $apiKey]);
                        $success = 'User created successfully.';
                        $action = 'list';
                    }
                }
            } elseif ($action === 'edit' && $id) {
                // Check email uniqueness excluding self
                $checkEmail = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
                $checkEmail->execute([$email, $id]);
                if ($checkEmail->fetchColumn() > 0) {
                    $error = 'Email address already exists.';
                } else {
                    // Update user info (CRUD - Update)
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $hashedPassword, $role, $id]);
                    } else {
                        $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $role, $id]);
                    }

                    // If role changed from non-customer to customer and has no API key, generate one
                    if ($role === 'customer') {
                        $keyCheckStmt = $db->prepare("SELECT api_key FROM users WHERE id = ?");
                        $keyCheckStmt->execute([$id]);
                        $currKey = $keyCheckStmt->fetchColumn();
                        if (empty($currKey)) {
                            $apiKey = 'api_key_' . bin2hex(random_bytes(16));
                            $db->prepare("UPDATE users SET api_key = ? WHERE id = ?")->execute([$apiKey, $id]);
                        }
                    } else {
                        // If role changed away from customer, clear API key
                        $db->prepare("UPDATE users SET api_key = NULL WHERE id = ?")->execute([$id]);
                    }

                    $success = 'User updated successfully.';
                    $action = 'list';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle Delete Action (CRUD - Delete)
if ($action === 'delete' && $id) {
    if ($id == $_SESSION['admin_id']) {
        $error = 'You cannot delete your own admin account while logged in.';
    } else {
        try {
            // Check if there are active bookings associated with this user
            $bookingCheck = $db->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
            $bookingCheck->execute([$id]);
            $bookingsCount = $bookingCheck->fetchColumn();

            if ($bookingsCount > 0) {
                $error = 'Cannot delete user: this user has active bookings. Delete bookings first.';
            } else {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'User account deleted successfully.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
    $action = 'list';
}

// Prepare Edit Data
$userToEdit = null;
if ($action === 'edit' && $id) {
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $userToEdit = $stmt->fetch();
        if (!$userToEdit) {
            $error = 'User not found.';
            $action = 'list';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Read Users List with Filter (CRUD - Select)
$users = [];
try {
    $query = "SELECT * FROM users";
    $params = [];
    if (!empty($roleFilter)) {
        $query .= " WHERE role = ?";
        $params[] = $roleFilter;
    }
    $query .= " ORDER BY role ASC, name ASC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load users: ' . $e->getMessage();
}
?>

<div class="page-header">
    <div class="page-title">
        <h1>Staff & Users Management</h1>
        <p>Manage Admin accounts, Customer profiles, and Cleaning Specialist staff</p>
    </div>
    <div>
        <?php if ($action === 'list'): ?>
            <a href="users.php?action=add" class="btn btn-primary">
                <i class="ri-user-add-line"></i> Add User / Staff
            </a>
        <?php else: ?>
            <a href="users.php" class="btn btn-secondary">
                <i class="ri-arrow-left-line"></i> Back to List
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <i class="ri-checkbox-circle-line" style="font-size: 1.2rem;"></i>
        <span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="ri-error-warning-line" style="font-size: 1.2rem;"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<!-- ADD / EDIT USER FORM -->
<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <h3 style="font-family: 'Outfit'; font-size: 1.4rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
            <?= $action === 'add' ? 'Create New Account' : 'Edit User: ' . htmlspecialchars($userToEdit['name']) ?>
        </h3>
        
        <form method="POST" action="users.php?action=<?= $action ?><?= $id ? '&id='.$id : '' ?>">
            <div class="form-group">
                <label class="form-label" for="name">Full Name *</label>
                <input type="text" name="name" id="name" class="form-control" required placeholder="e.g. Jane Doe" value="<?= htmlspecialchars($userToEdit['name'] ?? $_POST['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address *</label>
                <input type="email" name="email" id="email" class="form-control" required placeholder="name@domain.com" value="<?= htmlspecialchars($userToEdit['email'] ?? $_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password <?= $action === 'edit' ? '(Leave blank to keep current)' : '*' ?></label>
                <input type="password" name="password" id="password" class="form-control" placeholder="<?= $action === 'edit' ? '••••••••' : 'Password for new user' ?>" <?= $action === 'add' ? 'required' : '' ?>>
            </div>

            <div class="form-group">
                <label class="form-label" for="role">System Role *</label>
                <select name="role" id="role" class="form-control" required>
                    <option value="admin" <?= (isset($userToEdit) && $userToEdit['role'] === 'admin') || (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin (Full PHP Admin Panel)</option>
                    <option value="cleaner" <?= (isset($userToEdit) && $userToEdit['role'] === 'cleaner') || (($_POST['role'] ?? '') === 'cleaner') || !isset($userToEdit) ? 'selected' : '' ?>>Cleaner (Specialist Staff)</option>
                    <option value="customer" <?= (isset($userToEdit) && $userToEdit['role'] === 'customer') || (($_POST['role'] ?? '') === 'customer') ? 'selected' : '' ?>>Customer (Frontend / API User)</option>
                </select>
            </div>

            <?php if ($action === 'edit' && $userToEdit && $userToEdit['role'] === 'customer'): ?>
                <div style="background: rgba(13, 148, 136, 0.1); border: 1px solid rgba(13, 148, 136, 0.2); border-radius: 8px; padding: 0.75rem 1rem; margin: 1rem 0;">
                    <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600;">API Key for Customer:</div>
                    <code style="word-break: break-all; color: #2dd4bf; font-size: 0.9rem;"><?= htmlspecialchars($userToEdit['api_key'] ?? 'No key assigned') ?></code>
                </div>
            <?php endif; ?>

            <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
                <a href="users.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-line"></i> <?= $action === 'add' ? 'Create User' : 'Save Changes' ?>
                </button>
            </div>
        </form>
    </div>

<!-- USERS LISTINGS -->
<?php else: ?>
    <!-- Filter tabs -->
    <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.75rem; margin-bottom: 1.5rem;">
        <a href="users.php" class="btn <?= empty($roleFilter) ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All Roles</a>
        <a href="users.php?role=admin" class="btn <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Admins</a>
        <a href="users.php?role=cleaner" class="btn <?= $roleFilter === 'cleaner' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Cleaners</a>
        <a href="users.php?role=customer" class="btn <?= $roleFilter === 'customer' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Customers</a>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>API Key / Auth Mode</th>
                        <th>Created At</th>
                        <th style="text-align: right; width: 185px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>#<?= $user['id'] ?></td>
                            <td style="font-weight: 600;"><?= htmlspecialchars($user['name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge badge-<?= htmlspecialchars($user['role']) ?>">
                                    <?= htmlspecialchars($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['role'] === 'customer'): ?>
                                    <code style="background: rgba(0,0,0,0.2); padding: 0.15rem 0.4rem; border-radius: 4px; font-size: 0.8rem; color: #2dd4bf; border: 1px solid var(--border-color);" title="<?= htmlspecialchars($user['api_key'] ?? '') ?>">
                                        <?= htmlspecialchars(substr($user['api_key'] ?? '', 0, 15)) ?>...
                                    </code>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.8rem;">Session Web Auth</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.85rem; color: var(--text-muted);">
                                <?= date('d M Y H:i', strtotime($user['created_at'])) ?>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                                    <a href="users.php?action=edit&id=<?= $user['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Profile">
                                        <i class="ri-edit-line"></i> Edit
                                    </a>
                                    <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                                        <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user account permanently?')" title="Delete Account">
                                            <i class="ri-delete-bin-line"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled style="opacity: 0.4;" title="Cannot delete logged-in account">
                                            <i class="ri-delete-bin-line"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/templates/footer.php';
?>
