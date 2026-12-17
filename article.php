<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name, u.username, u.avatar, u.bio AS author_bio,
           c.name AS category_name, c.slug AS category_slug
    FROM articles a
    JOIN users u ON a.user_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.slug = ?
    LIMIT 1
");
$stmt->execute([$slug]);
$article = $stmt->fetch();

$viewer = currentUser();
if (!$article || ($article['status'] !== 'published' && (!$viewer || ((int)$viewer['id'] !== (int)$article['user_id'] && $viewer['role'] !== 'admin')))) {
    http_response_code(404);
    $pageTitle = 'Story Not Found';
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    echo '<main class="article-reader-container" style="text-align:center;"><h1>Story not found</h1><p style="margin:12px 0 24px;color:var(--text-secondary);">The article may have been unpublished or moved.</p><a href="' . BASE_URL . '/index.php" class="btn btn-dark">Back to Home</a></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Track Unique Daily Views in MySQL
if ($article['status'] === 'published') {
    $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
    $today = date('Y-m-d');
    $viewIns = $pdo->prepare("INSERT IGNORE INTO article_views (article_id, user_id, ip_hash, viewed_date) VALUES (?, ?, ?, ?)");
    $viewIns->execute([$article['id'], $viewer['id'] ?? null, $ipHash, $today]);
    if ($viewIns->rowCount() > 0) {
        $pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = ?")->execute([$article['id']]);
        $article['views']++;
    }
}

// Handle Report Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_article']) && $viewer) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $reason = trim($_POST['reason'] ?? 'Inappropriate content');
        $rep = $pdo->prepare("INSERT INTO reports (reporter_id, article_id, reason) VALUES (?, ?, ?)");
        $rep->execute([$viewer['id'], $article['id'], $reason]);
        $_SESSION['flash_success'] = 'Thank you. Our moderation team has received your report.';
        header("Location: " . BASE_URL . "/article.php?slug=" . urlencode($slug));
        exit;
    }
}

// Counts & User Interaction States
$likeCntStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE article_id = ?");
$likeCntStmt->execute([$article['id']]);
$likeCount = (int) $likeCntStmt->fetchColumn();

$isLiked = false;
$isBookmarked = false;
$isFollowingAuthor = false;

if ($viewer) {
    $s = $pdo->prepare("SELECT 1 FROM likes WHERE article_id = ? AND user_id = ?");
    $s->execute([$article['id'], $viewer['id']]);
    $isLiked = (bool) $s->fetchColumn();

    $s = $pdo->prepare("SELECT 1 FROM bookmarks WHERE article_id = ? AND user_id = ?");
    $s->execute([$article['id'], $viewer['id']]);
    $isBookmarked = (bool) $s->fetchColumn();

    $s = $pdo->prepare("SELECT 1 FROM followers WHERE follower_id = ? AND following_id = ?");
    $s->execute([$viewer['id'], $article['user_id']]);
    $isFollowingAuthor = (bool) $s->fetchColumn();
}

// Comments
$commStmt = $pdo->prepare("
    SELECT c.*, u.full_name, u.username, u.avatar
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.article_id = ?
    ORDER BY c.created_at DESC
");
$commStmt->execute([$article['id']]);
$comments = $commStmt->fetchAll();

// Related Articles
$relStmt = $pdo->prepare("
    SELECT a.title, a.slug, a.reading_time, a.published_at, a.cover_image, u.full_name
    FROM articles a
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'published' AND a.id != ? AND (a.category_id = ? OR a.user_id = ?)
    ORDER BY a.published_at DESC
    LIMIT 3
");
$relStmt->execute([$article['id'], $article['category_id'], $article['user_id']]);
$relatedArticles = $relStmt->fetchAll();

$pageTitle = $article['title'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
$coverUrl = getCoverUrl($article['cover_image']);
$shareUrl = BASE_URL . '/article.php?slug=' . urlencode($article['slug']);
?>

<main class="article-reader-container">
    <article>
        <header class="article-header">
            <?php if ($article['status'] === 'draft'): ?>
                <div class="alert alert-error">Draft Preview — Only you can see this story until published.</div>
            <?php endif; ?>

            <h1 class="article-main-title"><?= e($article['title']) ?></h1>
            <?php if (!empty($article['subtitle'])): ?>
                <p class="article-main-subtitle"><?= e($article['subtitle']) ?></p>
            <?php endif; ?>

            <div class="article-byline-bar">
                <div class="byline-left">
                    <a href="<?= BASE_URL ?>/profile.php?u=<?= e($article['username']) ?>">
                        <img src="<?= getAvatarUrl($article['avatar']) ?>" alt="<?= e($article['full_name']) ?>" class="byline-avatar">
                    </a>
                    <div>
                        <div class="byline-name-row">
                            <a href="<?= BASE_URL ?>/profile.php?u=<?= e($article['username']) ?>"><?= e($article['full_name']) ?></a>
                            <?php if (!$viewer || (int)$viewer['id'] !== (int)$article['user_id']): ?>
                                <button type="button"
                                        class="btn btn-sm <?= $isFollowingAuthor ? 'btn-outline-active' : 'btn-outline' ?> js-follow-btn"
                                        data-user-id="<?= (int)$article['user_id'] ?>">
                                    <?= $isFollowingAuthor ? 'Following' : 'Follow' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="byline-meta">
                            Published in
                            <?php if (!empty($article['category_name'])): ?>
                                <a href="<?= BASE_URL ?>/category.php?slug=<?= e($article['category_slug']) ?>" style="color:var(--text-primary);font-weight:500;"><?= e($article['category_name']) ?></a>
                            <?php else: ?>
                                <span>Lumina</span>
                            <?php endif; ?>
                            · <?= (int)$article['reading_time'] ?> min read
                            · <?= formatDate($article['published_at'] ?? $article['created_at']) ?>
                            · <?= number_format((int)$article['views']) ?> views
                        </div>
                    </div>
                </div>

                <?php if ($viewer && ((int)$viewer['id'] === (int)$article['user_id'] || $viewer['role'] === 'admin')): ?>
                    <a href="<?= BASE_URL ?>/editor.php?id=<?= (int)$article['id'] ?>" class="btn btn-sm btn-outline">Edit Story</a>
                <?php endif; ?>
            </div>

            <!-- Engagement Action Bar -->
            <div class="article-engagement-bar">
                <div class="engagement-left">
                    <button type="button"
                            class="action-icon-btn js-like-btn <?= $isLiked ? 'active' : '' ?>"
                            data-article-id="<?= (int)$article['id'] ?>">
                        ♥ <span class="js-like-count"><?= $likeCount ?></span> Likes
                    </button>
                    <a href="#comments" class="action-icon-btn">
                        💬 <span id="commentCountHeading"><?= count($comments) ?></span> Responses
                    </a>
                </div>
                <div class="engagement-right">
                    <button type="button"
                            class="action-icon-btn js-bookmark-btn <?= $isBookmarked ? 'active' : '' ?>"
                            data-article-id="<?= (int)$article['id'] ?>">
                        🔖 <span class="js-bookmark-label"><?= $isBookmarked ? 'Saved' : 'Save' ?></span>
                    </button>
                    <button type="button"
                            class="action-icon-btn js-share-btn"
                            data-url="<?= e($shareUrl) ?>">
                        🔗 Share
                    </button>
                </div>
            </div>
        </header>

        <?php if ($coverUrl): ?>
            <img src="<?= e($coverUrl) ?>" alt="<?= e($article['title']) ?>" class="article-hero-image">
        <?php endif; ?>

        <!-- Full Article Body -->
        <div class="article-prose">
            <?= $article['content'] ?>
        </div>

        <!-- Author Bio Footer Card -->
        <div style="margin-top:48px;padding:24px;background:var(--bg-secondary);border-radius:var(--radius-lg);display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
            <div style="display:flex;gap:16px;align-items:center;">
                <img src="<?= getAvatarUrl($article['avatar']) ?>" alt="" style="width:56px;height:56px;border-radius:50%;object-fit:cover;">
                <div>
                    <div class="meta-subtle">Written by</div>
                    <strong style="font-size:18px;"><a href="<?= BASE_URL ?>/profile.php?u=<?= e($article['username']) ?>"><?= e($article['full_name']) ?></a></strong>
                    <p style="font-size:14px;color:var(--text-secondary);margin-top:4px;"><?= e($article['author_bio'] ?: 'Contributing writer at Lumina.') ?></p>
                </div>
            </div>
            <?php if ($viewer && (int)$viewer['id'] !== (int)$article['user_id']): ?>
                <form method="POST" style="margin-left:auto;">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="report_article" value="1">
                    <input type="hidden" name="reason" value="Reported by reader for review">
                    <button type="submit" class="link-btn" style="color:var(--text-muted);" onclick="return confirm('Report this article to moderators?')">Report story</button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <!-- Comments Section -->
    <section class="comments-section" id="comments">
        <h3 class="comments-title">Responses (<?= count($comments) ?>)</h3>

        <?php if ($viewer): ?>
            <form id="ajaxCommentForm" class="comment-form-card">
                <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                <textarea name="content" placeholder="What are your thoughts on this story?" required></textarea>
                <div class="comment-form-footer">
                    <button type="submit" class="btn btn-accent btn-sm">Respond</button>
                </div>
            </form>
        <?php else: ?>
            <div class="comment-form-card" style="text-align:center;">
                <p style="margin-bottom:10px;color:var(--text-secondary);">Sign in to join the discussion and leave a response.</p>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-dark btn-sm">Sign in to comment</a>
            </div>
        <?php endif; ?>

        <div id="commentsList">
            <?php if (empty($comments)): ?>
                <p id="noCommentsMsg" style="color:var(--text-muted);font-size:14px;">No responses yet. Start the conversation above.</p>
            <?php else: ?>
                <?php foreach ($comments as $comm): ?>
                    <div class="comment-item" id="comment-<?= (int)$comm['id'] ?>">
                        <div class="comment-header">
                            <div class="comment-author">
                                <img src="<?= getAvatarUrl($comm['avatar']) ?>" alt="">
                                <div>
                                    <strong><a href="<?= BASE_URL ?>/profile.php?u=<?= e($comm['username']) ?>"><?= e($comm['full_name']) ?></a></strong>
                                    <div class="meta-subtle"><?= timeAgo($comm['created_at']) ?></div>
                                </div>
                            </div>
                            <?php if ($viewer && ((int)$viewer['id'] === (int)$comm['user_id'] || $viewer['role'] === 'admin')): ?>
                                <button type="button" class="link-btn js-delete-comment" data-comment-id="<?= (int)$comm['id'] ?>" style="color:#C94A4A;">Delete</button>
                            <?php endif; ?>
                        </div>
                        <div class="comment-body"><?= nl2br(e($comm['content'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Related Stories -->
    <?php if (!empty($relatedArticles)): ?>
    <section style="margin-top:52px;padding-top:32px;border-top:1px solid var(--border);">
        <h3 style="font-size:18px;margin-bottom:20px;">More from Lumina</h3>
        <div class="featured-grid">
            <?php foreach ($relatedArticles as $rel): ?>
                <div class="featured-card" style="padding:18px;">
                    <div class="meta-subtle" style="margin-bottom:6px;"><?= e($rel['full_name']) ?></div>
                    <h4 style="font-family:var(--font-serif);font-size:17px;margin-bottom:8px;">
                        <a href="<?= BASE_URL ?>/article.php?slug=<?= e($rel['slug']) ?>"><?= e($rel['title']) ?></a>
                    </h4>
                    <span class="meta-subtle"><?= (int)$rel['reading_time'] ?> min read</span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
