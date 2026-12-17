<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();
$slug = trim($_GET['slug'] ?? '');

$cStmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? LIMIT 1");
$cStmt->execute([$slug]);
$category = $cStmt->fetch();

if (!$category) {
    header("Location: " . BASE_URL . "/search.php");
    exit;
}

$aStmt = $pdo->prepare("
    SELECT a.*, u.full_name, u.username, u.avatar
    FROM articles a
    JOIN users u ON a.user_id = u.id
    WHERE a.category_id = ? AND a.status = 'published'
    ORDER BY a.published_at DESC
");
$aStmt->execute([$category['id']]);
$articles = $aStmt->fetchAll();

$pageTitle = $category['name'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="main-container">
    <div style="text-align:center;padding:24px 0 40px;border-bottom:1px solid var(--border);margin-bottom:32px;">
        <span class="section-label" style="justify-content:center;">Topic</span>
        <h1 style="font-family:var(--font-serif);font-size:38px;margin-bottom:8px;"><?= e($category['name']) ?></h1>
        <p style="color:var(--text-secondary);max-width:560px;margin:0 auto;"><?= e($category['description']) ?></p>
    </div>

    <div class="feed-layout">
        <div>
            <?php if (empty($articles)): ?>
                <p style="color:var(--text-secondary);">No published stories in this topic yet.</p>
            <?php else: ?>
                <?php foreach ($articles as $art): ?>
                    <article class="article-card">
                        <div class="article-card-main">
                            <div class="article-author-row">
                                <img src="<?= getAvatarUrl($art['avatar']) ?>" alt="">
                                <a href="<?= BASE_URL ?>/profile.php?u=<?= e($art['username']) ?>" class="author-name"><?= e($art['full_name']) ?></a>
                                <span class="meta-subtle">· <?= formatDate($art['published_at']) ?></span>
                            </div>
                            <h2 class="article-card-title"><a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></h2>
                            <p class="article-card-excerpt"><?= e($art['subtitle'] ?: $art['excerpt']) ?></p>
                            <span class="meta-subtle"><?= (int)$art['reading_time'] ?> min read</span>
                        </div>
                        <?php if ($cUrl = getCoverUrl($art['cover_image'])): ?>
                            <img src="<?= e($cUrl) ?>" alt="" class="article-card-thumb">
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
