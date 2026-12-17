<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $ins = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $ins->execute([$email, $token, $expires]);
        $resetLink = BASE_URL . '/reset-password.php?token=' . $token;
    }
    $_SESSION['flash_success'] = 'If that email exists in our system, a password reset link has been generated.';
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-title">Reset password</h1>
        <p class="auth-subtitle">Enter your registered email address to generate a secure recovery token.</p>

        <?php if ($resetLink): ?>
            <div class="alert alert-success">
                <strong>Local XAMPP Recovery Link:</strong><br>
                <a href="<?= e($resetLink) ?>" style="word-break:break-all;text-decoration:underline;"><?= e($resetLink) ?></a>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-group">
                <label for="email">Registered Email</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-dark" style="width:100%;">Generate Reset Link</button>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
