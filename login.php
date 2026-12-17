<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}
$pageTitle = 'Sign in';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-title">Welcome back.</h1>
        <p class="auth-subtitle">Sign in to access your personalized reading feed and stories.</p>

        <form action="<?= BASE_URL ?>/actions/login_action.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="identifier">Email or Username</label>
                <input type="text" id="identifier" name="identifier" class="form-control" placeholder="elena@lumina.local" required>
            </div>

            <div class="form-group">
                <div style="display:flex;justify-content:space-between;">
                    <label for="password">Password</label>
                    <a href="<?= BASE_URL ?>/forgot-password.php" style="font-size:12px;color:var(--accent);">Forgot password?</a>
                </div>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-dark" style="width:100%;margin-top:6px;">Sign in</button>
        </form>

        <p style="text-align:center;font-size:14px;color:var(--text-secondary);margin-top:22px;">
            No account? <a href="<?= BASE_URL ?>/register.php" style="color:var(--accent);font-weight:600;">Create one</a>
        </p>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
