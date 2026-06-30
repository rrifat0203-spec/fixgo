<?php
require_once __DIR__ . '/../config/database.php';

$error = '';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        try {
            $db = Database::getPDO();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password / access denied.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/templates/header.php';
?>

<div style="display: flex; justify-content: center; align-items: center; min-height: 70vh; padding: 1rem;">
    <div class="card" style="width: 100%; max-width: 420px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.4);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="background: linear-gradient(135deg, var(--primary), #06b6d4); width: 60px; height: 60px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 2.2rem; box-shadow: 0 0 25px rgba(13, 148, 136, 0.4); margin-bottom: 1rem;">
                <i class="ri-sparkling-fill"></i>
            </div>
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; font-weight: 700;">Admin Fix & Go</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.25rem;">Sign in to access your administration board</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="ri-error-warning-line" style="font-size: 1.2rem;"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label" for="email">Admin Email</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="admin@fixandgo.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group" style="margin-bottom: 1.75rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <label class="form-label" for="password" style="margin-bottom: 0;">Password</label>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">Default: admin123</span>
                </div>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 0.9rem; font-size: 1rem; border-radius: 12px;">
                <i class="ri-login-box-line"></i> Sign In
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="../public/index.html" style="color: var(--text-muted); text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                <i class="ri-arrow-left-line"></i> Go to Customer Site
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/templates/footer.php';
?>
