<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();

$username = strtolower(trim($_GET['u'] ?? ''));
if (empty($username) && isLoggedIn()) {
    $u = currentUser();
    $username = $u['username'];
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active' LIMIT 1");
$stmt->execute([$username]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    http_response_code(404);
    $pageTitle = 'Author Not Found';
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    echo '<main class="main-container" style="text-align:center;"><h1>User not found</h1></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$viewer = currentUser();
$isOwnProfile = $viewer && ((int)$viewer['id'] === (int)$profileUser['id']);

$fCount = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE following_id = ?");
$fCount->execute([$profileUser['id']]);
$followerCount = (int) $fCount->fetchColumn();

$fgCount = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE follower_id = ?");
$fgCount->execute([$profileUser['id']]);
$followingCount = (int) $fgCount->fetchColumn();

$isFollowing = false;
if ($viewer && !$isOwnProfile) {
    $chk = $pdo->prepare("SELECT 1 FROM followers WHERE follower_id = ? AND following_id = ?");
    $chk->execute([$viewer['id'], $profileUser['id']]);
    $isFollowing = (bool) $chk->fetchColumn();
}

$artStmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug,
           (SELECT COUNT(*) FROM likes WHERE article_id = a.id) AS like_count
    FROM articles a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.user_id = ? AND a.status = 'published'
    ORDER BY a.published_at DESC
");
$artStmt->execute([$profileUser['id']]);
$articles = $artStmt->fetchAll();

$pageTitle = $profileUser['full_name'] . ' (@' . $profileUser['username'] . ')';
$extraCss = ['dashboard.css'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="profile-banner">
    <div class="profile-banner-inner">
        <div class="profile-identity">
            <img src="<?= getAvatarUrl($profileUser['avatar']) ?>" alt="<?= e($profileUser['full_name']) ?>" class="profile-avatar-lg">
            <div>
                <h1 style="font-size:28px;font-weight:700;"><?= e($profileUser['full_name']) ?></h1>
                <div class="meta-subtle" style="margin-bottom:8px;">
                    @<?= e($profileUser['username']) ?> ·
                    <strong id="profileFollowerCount" style="color:var(--text-primary);"><?= $followerCount ?> Followers</strong> ·
                    <span><?= $followingCount ?> Following</span>
                </div>
                <?php if (!empty($profileUser['bio'])): ?>
                    <p style="max-width:560px;font-size:15px;color:var(--text-secondary);"><?= e($profileUser['bio']) ?></p>
                <?php endif; ?>
                <div class="profile-social-links">
                    <?php if (!empty($profileUser['website'])): ?>
                        <a href="<?= e($profileUser['website']) ?>" target="_blank" rel="noopener">Website ↗</a>
                    <?php endif; ?>
                    <?php if (!empty($profileUser['twitter'])): ?>
                        <a href="https://twitter.com/<?= e($profileUser['twitter']) ?>" target="_blank" rel="noopener">X / Twitter ↗</a>
                    <?php endif; ?>
                    <?php if (!empty($profileUser['github'])): ?>
                        <a href="https://github.com/<?= e($profileUser['github']) ?>" target="_blank" rel="noopener">GitHub ↗</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div>
            <?php if ($isOwnProfile): ?>
                <a href="<?= BASE_URL ?>/dashboard.php?tab=settings" class="btn btn-outline">Edit Profile</a>
            <?php elseif ($viewer): ?>
                <button type="button"
                        class="btn <?= $isFollowing ? 'btn-outline-active' : 'btn-accent' ?> js-follow-btn"
                        data-user-id="<?= (int)$profileUser['id'] ?>">
                    <?= $isFollowing ? 'Following' : 'Follow' ?>
                </button>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-accent">Follow</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<main class="main-container" style="max-width:860px;">
    <h2 style="font-size:18px;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--border);">
        Published Stories (<?= count($articles) ?>)
    </h2>

    <?php if (empty($articles)): ?>
        <p style="color:var(--text-secondary);padding:30px 0;">No published stories yet.</p>
    <?php else: ?>
        <?php foreach ($articles as $art): ?>
            <?php $coverUrl = getCoverUrl($art['cover_image']); ?>
            <article class="article-card">
                <div class="article-card-main">
                    <div class="meta-subtle" style="margin-bottom:6px;"><?= formatDate($art['published_at']) ?></div>
                    <h3 class="article-card-title">
                        <a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a>
                    </h3>
                    <p class="article-card-excerpt"><?= e($art['subtitle'] ?: $art['excerpt']) ?></p>
                    <div class="article-card-meta">
                        <?php if (!empty($art['category_name'])): ?>
                            <a href="<?= BASE_URL ?>/category.php?slug=<?= e($art['category_slug']) ?>" class="category-badge"><?= e($art['category_name']) ?></a>
                        <?php endif; ?>
                        <span><?= (int)$art['reading_time'] ?> min read</span>
                        <span>· ♥ <?= (int)$art['like_count'] ?></span>
                    </div>
                </div>
                <?php if ($coverUrl): ?>
                    <a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>">
                        <img src="<?= e($coverUrl) ?>" alt="" class="article-card-thumb">
                    </a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
