<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$user = currentUser();
$pdo = getDBConnection();
$tab = $_GET['tab'] ?? 'published'; // published | drafts | bookmarks | settings

// Aggregate Analytics from MySQL
$statsStmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'published') AS published_count,
        (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'draft') AS draft_count,
        (SELECT COALESCE(SUM(views), 0) FROM articles WHERE user_id = ?) AS total_views,
        (SELECT COUNT(*) FROM likes l JOIN articles a ON l.article_id = a.id WHERE a.user_id = ?) AS total_likes,
        (SELECT COUNT(*) FROM comments c JOIN articles a ON c.article_id = a.id WHERE a.user_id = ?) AS total_comments,
        (SELECT COUNT(*) FROM followers WHERE following_id = ?) AS followers_count,
        (SELECT COUNT(*) FROM followers WHERE follower_id = ?) AS following_count
");
$statsStmt->execute([$user['id'], $user['id'], $user['id'], $user['id'], $user['id'], $user['id'], $user['id']]);
$stats = $statsStmt->fetch();

// Fetch Tab Data
$stories = [];
if ($tab === 'published' || $tab === 'drafts') {
    $statusFilter = ($tab === 'drafts') ? 'draft' : 'published';
    $sStmt = $pdo->prepare("
        SELECT a.*, c.name AS category_name,
               (SELECT COUNT(*) FROM likes WHERE article_id = a.id) AS like_count,
               (SELECT COUNT(*) FROM comments WHERE article_id = a.id) AS comment_count
        FROM articles a
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.user_id = ? AND a.status = ?
        ORDER BY a.updated_at DESC
    ");
    $sStmt->execute([$user['id'], $statusFilter]);
    $stories = $sStmt->fetchAll();
} elseif ($tab === 'bookmarks') {
    $bStmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.username, c.name AS category_name
        FROM bookmarks b
        JOIN articles a ON b.article_id = a.id
        JOIN users u ON a.user_id = u.id
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $bStmt->execute([$user['id']]);
    $stories = $bStmt->fetchAll();
}

$pageTitle = 'Creator Dashboard';
$extraCss = ['dashboard.css'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="main-container" style="max-width:1020px;">
    <div class="page-header">
        <div>
            <h1 class="page-title">Your Stories &amp; Studio</h1>
            <p class="meta-subtle">Manage your publications, track reader engagement, and update your profile.</p>
        </div>
        <a href="<?= BASE_URL ?>/editor.php" class="btn btn-accent">Write a story</a>
    </div>

    <!-- Real-Time MySQL Metrics Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Views</div>
            <div class="stat-value"><?= number_format((int)$stats['total_views']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Likes</div>
            <div class="stat-value"><?= number_format((int)$stats['total_likes']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Responses</div>
            <div class="stat-value"><?= number_format((int)$stats['total_comments']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Followers</div>
            <div class="stat-value"><?= number_format((int)$stats['followers_count']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Following</div>
            <div class="stat-value"><?= number_format((int)$stats['following_count']) ?></div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <nav class="tabs-nav">
        <a href="?tab=published" class="tab-link <?= $tab === 'published' ? 'active' : '' ?>">Published (<?= (int)$stats['published_count'] ?>)</a>
        <a href="?tab=drafts" class="tab-link <?= $tab === 'drafts' ? 'active' : '' ?>">Drafts (<?= (int)$stats['draft_count'] ?>)</a>
        <a href="?tab=bookmarks" class="tab-link <?= $tab === 'bookmarks' ? 'active' : '' ?>">Saved Bookmarks</a>
        <a href="?tab=settings" class="tab-link <?= $tab === 'settings' ? 'active' : '' ?>">Profile Settings</a>
    </nav>

    <?php if ($tab === 'published' || $tab === 'drafts'): ?>
        <?php if (empty($stories)): ?>
            <div style="padding:48px 0;text-align:center;color:var(--text-secondary);">
                <p>You have no <?= e($tab) ?> stories yet.</p>
                <a href="<?= BASE_URL ?>/editor.php" class="btn btn-dark btn-sm" style="margin-top:14px;">Start writing</a>
            </div>
        <?php else: ?>
            <?php foreach ($stories as $st): ?>
                <div class="story-row">
                    <div>
                        <h3 class="story-row-title">
                            <a href="<?= BASE_URL ?>/article.php?slug=<?= e($st['slug']) ?>"><?= e($st['title']) ?></a>
                        </h3>
                        <div class="story-row-meta">
                            <span class="status-badge status-<?= e($st['status']) ?>"><?= e($st['status']) ?></span>
                            <span>Updated <?= timeAgo($st['updated_at']) ?></span>
                            <span>· <?= (int)$st['reading_time'] ?> min read</span>
                            <?php if ($st['status'] === 'published'): ?>
                                <span>· <?= number_format((int)$st['views']) ?> views</span>
                                <span>· <?= (int)$st['like_count'] ?> likes</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <a href="<?= BASE_URL ?>/editor.php?id=<?= (int)$st['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form action="<?= BASE_URL ?>/actions/delete_article.php" method="POST" onsubmit="return confirm('Permanently delete this article?');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="article_id" value="<?= (int)$st['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    <?php elseif ($tab === 'bookmarks'): ?>
        <?php if (empty($stories)): ?>
            <p style="padding:36px 0;color:var(--text-secondary);">Your reading list is empty. Bookmark stories to read later.</p>
        <?php else: ?>
            <?php foreach ($stories as $bm): ?>
                <div class="story-row">
                    <div>
                        <h3 class="story-row-title">
                            <a href="<?= BASE_URL ?>/article.php?slug=<?= e($bm['slug']) ?>"><?= e($bm['title']) ?></a>
                        </h3>
                        <div class="story-row-meta">
                            <span>By <?= e($bm['full_name']) ?></span>
                            <span>· <?= (int)$bm['reading_time'] ?> min read</span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-active js-bookmark-btn active" data-article-id="<?= (int)$bm['id'] ?>">Remove</button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    <?php elseif ($tab === 'settings'): ?>
        <div style="max-width:580px;">
            <form action="<?= BASE_URL ?>/actions/profile_action.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group" style="display:flex;align-items:center;gap:16px;">
                    <img src="<?= getAvatarUrl($user['avatar']) ?>" alt="" style="width:64px;height:64px;border-radius:50%;object-fit:cover;">
                    <div>
                        <label for="avatar">Profile Photo</label>
                        <input type="file" id="avatar" name="avatar" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Short Bio</label>
                    <textarea name="bio" class="form-control" rows="3" maxlength="320"><?= e($user['bio']) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Personal Website URL</label>
                    <input type="url" name="website" class="form-control" placeholder="https://..." value="<?= e($user['website']) ?>">
                </div>

                <div class="form-group">
                    <label>X / Twitter Handle</label>
                    <input type="text" name="twitter" class="form-control" placeholder="username" value="<?= e($user['twitter']) ?>">
                </div>

                <div class="form-group">
                    <label>GitHub Username</label>
                    <input type="text" name="github" class="form-control" placeholder="username" value="<?= e($user['github']) ?>">
                </div>

                <div class="form-group">
                    <label>LinkedIn Profile URL</label>
                    <input type="url" name="linkedin" class="form-control" placeholder="https://linkedin.com/in/..." value="<?= e($user['linkedin']) ?>">
                </div>

                <hr style="border:none;border-top:1px solid var(--border);margin:24px 0;">
                <div class="form-group">
                    <label>Change Password (leave blank to keep current)</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" placeholder="New password (min 8 chars)">
                </div>

                <button type="submit" class="btn btn-dark">Save Profile Changes</button>
            </form>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
