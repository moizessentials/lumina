<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$pdo = getDBConnection();
$selectedCat = trim($_GET['cat'] ?? '');
$feedTab = $_GET['feed'] ?? 'foryou'; // foryou | following | recommended

// Fetch categories for filter bar
$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name ASC")->fetchAll();

// Fetch Featured Articles (only when on main feed without category filter)
$featuredArticles = [];
if (empty($selectedCat) && $feedTab === 'foryou') {
    $featStmt = $pdo->query("
        SELECT a.*, u.full_name, u.username, u.avatar, c.name AS category_name, c.slug AS category_slug
        FROM articles a
        JOIN users u ON a.user_id = u.id
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published' AND a.is_featured = 1
        ORDER BY a.published_at DESC
        LIMIT 2
    ");
    $featuredArticles = $featStmt->fetchAll();
}

// Build Main Article Feed Query
$params = [];
$where = ["a.status = 'published'"];

if (!empty($selectedCat)) {
    $where[] = "c.slug = ?";
    $params[] = $selectedCat;
}

if ($feedTab === 'following' && $currentUser) {
    $where[] = "a.user_id IN (SELECT following_id FROM followers WHERE follower_id = ?)";
    $params[] = $currentUser['id'];
}

$orderBy = ($feedTab === 'recommended')
    ? "like_count DESC, a.views DESC, a.published_at DESC"
    : "a.published_at DESC, a.id DESC";

$sql = "
    SELECT a.*, u.full_name, u.username, u.avatar,
           c.name AS category_name, c.slug AS category_slug,
           (SELECT COUNT(*) FROM likes WHERE article_id = a.id) AS like_count,
           (SELECT COUNT(*) FROM comments WHERE article_id = a.id) AS comment_count
    FROM articles a
    JOIN users u ON a.user_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY {$orderBy}
    LIMIT 20
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

// Current user's liked & bookmarked article IDs
$userLikes = [];
$userBookmarks = [];
if ($currentUser) {
    $lStmt = $pdo->prepare("SELECT article_id FROM likes WHERE user_id = ?");
    $lStmt->execute([$currentUser['id']]);
    $userLikes = array_column($lStmt->fetchAll(), 'article_id');

    $bStmt = $pdo->prepare("SELECT article_id FROM bookmarks WHERE user_id = ?");
    $bStmt->execute([$currentUser['id']]);
    $userBookmarks = array_column($bStmt->fetchAll(), 'article_id');
}
?>

<?php if (!$currentUser && empty($selectedCat)): ?>
<section class="hero-banner">
    <div class="hero-inner">
        <div>
            <h1 class="hero-title">Human stories &amp; ideas worth reading.</h1>
            <p class="hero-subtitle">A calm, distraction-free publishing space to read deep essays, share expertise, and connect with thoughtful writers.</p>
            <div class="hero-actions">
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-dark btn-lg">Start reading</a>
                <a href="<?= BASE_URL ?>/editor.php" class="btn btn-outline btn-lg">Write a story</a>
            </div>
        </div>
        <div class="hero-visual">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#1A8917;margin-bottom:10px;">Editorial Highlight</div>
            <h3 style="font-family:var(--font-serif);font-size:22px;line-height:1.3;margin-bottom:10px;">“Great writing begins when noise disappears.”</h3>
            <p style="font-size:14px;color:var(--text-secondary);">Publish long-form essays with rich typography, instant reader feedback, and real-time analytics.</p>
        </div>
    </div>
</section>
<?php endif; ?>

<main class="main-container">
    <div class="feed-layout">
        <!-- Left Main Feed Column -->
        <div>
            <!-- Feed & Category Filter Tabs -->
            <div class="category-bar">
                <a href="<?= BASE_URL ?>/index.php" class="cat-tab <?= empty($selectedCat) && $feedTab === 'foryou' ? 'active' : '' ?>">For you</a>
                <?php if ($currentUser): ?>
                    <a href="<?= BASE_URL ?>/index.php?feed=following" class="cat-tab <?= $feedTab === 'following' ? 'active' : '' ?>">Following</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/index.php?feed=recommended" class="cat-tab <?= $feedTab === 'recommended' ? 'active' : '' ?>">Recommended</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= BASE_URL ?>/index.php?cat=<?= e($cat['slug']) ?>"
                       class="cat-tab <?= $selectedCat === $cat['slug'] ? 'active' : '' ?>">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Featured Articles Grid -->
            <?php if (!empty($featuredArticles)): ?>
            <section class="featured-section">
                <div class="section-label">★ Featured Stories</div>
                <div class="featured-grid">
                    <?php foreach ($featuredArticles as $feat): ?>
                        <?php $fCover = getCoverUrl($feat['cover_image']); ?>
                        <article class="featured-card">
                            <?php if ($fCover): ?>
                                <a href="<?= BASE_URL ?>/article.php?slug=<?= e($feat['slug']) ?>">
                                    <img src="<?= e($fCover) ?>" alt="<?= e($feat['title']) ?>" class="featured-card-cover">
                                </a>
                            <?php endif; ?>
                            <div class="featured-card-body">
                                <div class="article-author-row">
                                    <img src="<?= getAvatarUrl($feat['avatar']) ?>" alt="">
                                    <a href="<?= BASE_URL ?>/profile.php?u=<?= e($feat['username']) ?>" class="author-name"><?= e($feat['full_name']) ?></a>
                                </div>
                                <h2 class="featured-card-title">
                                    <a href="<?= BASE_URL ?>/article.php?slug=<?= e($feat['slug']) ?>"><?= e($feat['title']) ?></a>
                                </h2>
                                <div class="meta-subtle"><?= formatDate($feat['published_at']) ?> · <?= (int)$feat['reading_time'] ?> min read</div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Main Chronological / Filtered Feed -->
            <section class="article-feed">
                <?php if (empty($articles)): ?>
                    <div style="padding:48px 0;text-align:center;color:var(--text-secondary);">
                        <h3>No stories found in this feed yet.</h3>
                        <p style="margin:8px 0 20px;">Explore other topics or publish the very first story.</p>
                        <a href="<?= BASE_URL ?>/editor.php" class="btn btn-dark">Write a story</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($articles as $art): ?>
                        <?php
                        $coverUrl = getCoverUrl($art['cover_image']);
                        $isLiked = in_array($art['id'], $userLikes);
                        $isSaved = in_array($art['id'], $userBookmarks);
                        ?>
                        <article class="article-card">
                            <div class="article-card-main">
                                <div class="article-author-row">
                                    <img src="<?= getAvatarUrl($art['avatar']) ?>" alt="<?= e($art['full_name']) ?>">
                                    <a href="<?= BASE_URL ?>/profile.php?u=<?= e($art['username']) ?>" class="author-name"><?= e($art['full_name']) ?></a>
                                    <span class="meta-subtle">· <?= formatDate($art['published_at'] ?? $art['created_at']) ?></span>
                                </div>

                                <h2 class="article-card-title">
                                    <a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a>
                                </h2>

                                <p class="article-card-excerpt"><?= e($art['subtitle'] ?: $art['excerpt']) ?></p>

                                <div class="article-card-footer">
                                    <div class="article-card-meta">
                                        <?php if (!empty($art['category_name'])): ?>
                                            <a href="<?= BASE_URL ?>/category.php?slug=<?= e($art['category_slug']) ?>" class="category-badge"><?= e($art['category_name']) ?></a>
                                        <?php endif; ?>
                                        <span><?= (int)$art['reading_time'] ?> min read</span>
                                        <span>· <?= number_format((int)$art['views']) ?> views</span>
                                    </div>

                                    <div class="article-card-actions">
                                        <button type="button"
                                                class="action-icon-btn js-like-btn <?= $isLiked ? 'active' : '' ?>"
                                                data-article-id="<?= (int)$art['id'] ?>"
                                                title="Like">
                                            ♥ <span class="js-like-count"><?= (int)$art['like_count'] ?></span>
                                        </button>

                                        <a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>#comments" class="action-icon-btn" title="Comments">
                                            💬 <?= (int)$art['comment_count'] ?>
                                        </a>

                                        <button type="button"
                                                class="action-icon-btn js-bookmark-btn <?= $isSaved ? 'active' : '' ?>"
                                                data-article-id="<?= (int)$art['id'] ?>"
                                                title="Bookmark">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isSaved ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                                                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <?php if ($coverUrl): ?>
                                <a href="<?= BASE_URL ?>/article.php?slug=<?= e($art['slug']) ?>">
                                    <img src="<?= e($coverUrl) ?>" alt="<?= e($art['title']) ?>" class="article-card-thumb">
                                </a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- Right Discovery Sidebar -->
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
