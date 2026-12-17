<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() LIMIT 1");
$stmt->execute([$token]);
$resetRow = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    if (strlen($pass) < 8 || $pass !== $conf) {
        $_SESSION['flash_error'] = 'Passwords must match and be at least 8 characters.';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hash, $resetRow['email']]);
        $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")->execute([$resetRow['id']]);
        $_SESSION['flash_success'] = 'Password updated! Please sign in with your new password.';
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}

$pageTitle = 'Set New Password';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-title">Create new password</h1>
        <?php if (!$resetRow): ?>
            <div class="alert alert-error">This password reset link is invalid or has expired.</div>
            <a href="<?= BASE_URL ?>/forgot-password.php" class="btn btn-dark" style="width:100%;">Request new link</a>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-dark" style="width:100%;">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
