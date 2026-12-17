<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = getDBConnection();
$q = trim($_GET['q'] ?? '');

$articles = [];
$authors = [];
$topics = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if (!empty($q)) {
    $like = '%' . $q . '%';
    $aStmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.username, u.avatar, c.name AS category_name, c.slug AS category_slug
        FROM articles a
        JOIN users u ON a.user_id = u.id
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published' AND (a.title LIKE ? OR a.subtitle LIKE ? OR a.content LIKE ?)
        ORDER BY a.views DESC, a.published_at DESC
    ");
    $aStmt->execute([$like, $like, $like]);
    $articles = $aStmt->fetchAll();

    $uStmt = $pdo->prepare("SELECT * FROM users WHERE status = 'active' AND (full_name LIKE ? OR username LIKE ? OR bio LIKE ?) LIMIT 10");
    $uStmt->execute([$like, $like, $like]);
    $authors = $uStmt->fetchAll();
} else {
    $articles = $pdo->query("
        SELECT a.*, u.full_name, u.username, u.avatar, c.name AS category_name, c.slug AS category_slug
        FROM articles a
        JOIN users u ON a.user_id = u.id
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published'
        ORDER BY a.views DESC
        LIMIT 12
    ")->fetchAll();
}

$pageTitle = $q ? 'Search: ' . $q : 'Explore Topics & Stories';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="main-container" style="max-width:920px;">
    <form action="<?= BASE_URL ?>/search.php" method="GET" style="margin-bottom:28px;">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search articles, keywords, or authors..."
               style="width:100%;padding:14px 20px;font-size:18px;border:1px solid var(--border);border-radius:var(--radius-pill);outline:none;">
    </form>

    <div style="margin-bottom:32px;">
        <div class="section-label">Explore Topics</div>
        <div class="topic-pills">
            <?php foreach ($topics as $t): ?>
                <a href="<?= BASE_URL ?>/category.php?slug=<?= e($t['slug']) ?>" class="topic-pill"><?= e($t['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($authors)): ?>
        <section style="margin-bottom:36px;">
            <div class="section-label">Matching Writers</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;">
                <?php foreach ($authors as $au): ?>
                    <a href="<?= BASE_URL ?>/profile.php?u=<?= e($au['username']) ?>" style="display:flex;gap:12px;align-items:center;padding:14px;border:1px solid var(--border);border-radius:var(--radius-lg);">
                        <img src="<?= getAvatarUrl($au['avatar']) ?>" alt="" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">
                        <div>
                            <strong><?= e($au['full_name']) ?></strong>
                            <div class="meta-subtle">@<?= e($au['username']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section>
        <div class="section-label"><?= $q ? 'Stories matching "' . e($q) . '"' : 'Popular on Lumina' ?></div>
        <?php if (empty($articles)): ?>
            <p style="color:var(--text-secondary);padding:24px 0;">No articles matched your search query.</p>
        <?php else: ?>
            <?php foreach ($articles as $art): ?>
                <article class="article-card">
                    <div class="article-card-main">
                        <div class="article-author-row">
                            <img src="<?= getAvatarUrl($art['avatar']) ?>" alt="">
                            <a href="<?= BASE_URL ?>/profile.php?u=<?= e($art['username']) ?>" class="author-name"><?= e($art['full_name']) ?></a>
                            <span class="meta-subtle">· <?= formatDate($art['published_at']) ?></span>
                        </div>
                        <h3 class="article-card-title"><a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></h3>
                        <p class="article-card-excerpt"><?= e($art['subtitle'] ?: $art['excerpt']) ?></p>
                        <span class="meta-subtle"><?= (int)$art['reading_time'] ?> min read · <?= number_format((int)$art['views']) ?> views</span>
                    </div>
                    <?php if ($cUrl = getCoverUrl($art['cover_image'])): ?>
                        <img src="<?= e($cUrl) ?>" alt="" class="article-card-thumb">
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
