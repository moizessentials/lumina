<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$user = currentUser();
$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user['id']]);
    $_SESSION['flash_success'] = 'All notifications marked as read.';
    header("Location: " . BASE_URL . "/notifications.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT n.*, u.full_name AS actor_name, u.username AS actor_username, u.avatar AS actor_avatar, a.slug AS article_slug
    FROM notifications n
    JOIN users u ON n.actor_id = u.id
    LEFT JOIN articles a ON n.article_id = a.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 50
");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="main-container" style="max-width:740px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
        <h1 style="font-size:28px;">Notifications</h1>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-outline">Mark all as read</button>
        </form>
    </div>

    <?php if (empty($notifications)): ?>
        <p style="color:var(--text-secondary);padding:32px 0;">You have no notifications yet.</p>
    <?php else: ?>
        <div style="border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;">
            <?php foreach ($notifications as $n): ?>
                <?php
                $link = $n['article_slug']
                    ? BASE_URL . '/article.php?slug=' . urlencode($n['article_slug'])
                    : BASE_URL . '/profile.php?u=' . urlencode($n['actor_username']);
                ?>
                <a href="<?= e($link) ?>" class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                    <img src="<?= getAvatarUrl($n['actor_avatar']) ?>" alt="">
                    <div>
                        <div><?= e($n['message']) ?></div>
                        <span class="meta-subtle"><?= timeAgo($n['created_at']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
