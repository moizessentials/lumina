<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}
$pageTitle = 'Join Lumina';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card">
        <h1 class="auth-title">Join Lumina.</h1>
        <p class="auth-subtitle">Create your account to publish stories, follow thinkers, and curate your reading list.</p>

        <form action="<?= BASE_URL ?>/actions/register_action.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Ada Lovelace" required>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="adalovelace" pattern="[a-z0-9_]{3,30}" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="ada@example.com" required>
            </div>

            <div class="form-group">
                <label for="password">Password (min 8 characters)</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-dark" style="width:100%;margin-top:6px;">Create account</button>
        </form>

        <p style="text-align:center;font-size:14px;color:var(--text-secondary);margin-top:22px;">
            Already have an account? <a href="<?= BASE_URL ?>/login.php" style="color:var(--accent);font-weight:600;">Sign in</a>
        </p>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
