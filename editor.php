<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$user = currentUser();
$pdo = getDBConnection();

$article = [
    'id' => 0,
    'title' => '',
    'subtitle' => '',
    'category_id' => '',
    'cover_image' => '',
    'content' => '',
    'status' => 'draft'
];

if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $found = $stmt->fetch();
    if (!$found || ((int)$found['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
        $_SESSION['flash_error'] = 'You cannot edit this article.';
        header("Location: " . BASE_URL . "/dashboard.php");
        exit;
    }
    $article = $found;
}

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$pageTitle = $article['id'] ? 'Edit Story' : 'New Story';
$extraCss = ['editor.css'];
$extraJs = ['editor.js'];
require_once __DIR__ . '/includes/header.php';
$existingCoverUrl = getCoverUrl($article['cover_image']);
?>

<!-- Distraction-Free Editor Topbar -->
<header class="editor-topbar">
    <div class="editor-topbar-inner">
        <div style="display:flex;align-items:center;">
            <a href="<?= BASE_URL ?>/index.php" class="brand-logo">
                <svg width="26" height="26" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15" fill="#191919"/>
                    <path d="M16 6L18.4 13.6L26 16L18.4 18.4L16 26L13.6 18.4L6 16L13.6 13.6L16 6Z" fill="#FFFFFF"/>
                </svg>
                <span class="brand-wordmark" style="font-size:20px;">Lumina</span>
            </a>
            <span class="editor-status-text" id="autosaveStatus">Draft in <?= e($user['full_name']) ?></span>
        </div>

        <div class="editor-topbar-actions">
            <button type="button" id="previewArticleBtn" class="btn btn-sm btn-outline">Preview</button>
            <button type="submit" form="articleEditorForm" name="status" value="draft" class="btn btn-sm btn-outline-active">Save Draft</button>
            <button type="submit" form="articleEditorForm" name="status" value="published" class="btn btn-sm btn-accent">Publish</button>
        </div>
    </div>
</header>

<main class="editor-workspace">
    <form id="articleEditorForm" action="<?= BASE_URL ?>/actions/article_action.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="article_id" id="articleIdInput" value="<?= (int)$article['id'] ?>">
        <input type="hidden" name="cover_image" id="coverImagePath" value="<?= e($article['cover_image']) ?>">
        <input type="hidden" name="content" id="hiddenContentInput">

        <div class="editor-meta-bar">
            <label for="articleCategory" style="font-size:13px;font-weight:600;color:var(--text-secondary);">Topic:</label>
            <select name="category_id" id="articleCategory" class="editor-select">
                <option value="">Select a topic...</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (int)$article['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="<?= BASE_URL ?>/dashboard.php" class="meta-subtle" style="margin-left:auto;">← Back to Dashboard</a>
        </div>

        <!-- Cover Image Upload -->
        <div class="cover-upload-box" id="coverUploadBox">
            <img id="coverPreviewImg"
                 src="<?= e($existingCoverUrl) ?>"
                 alt="Cover preview"
                 class="cover-preview-img <?= $existingCoverUrl ? '' : 'hidden' ?>">
            <p id="coverUploadPrompt" style="font-size:14px;color:var(--text-secondary);">
                <?= $existingCoverUrl ? 'Click to replace cover image' : '📷 Add a high-resolution cover image (JPG, PNG, WEBP up to 5MB)' ?>
            </p>
            <input type="file" id="coverFileInput" accept="image/*" class="hidden">
        </div>

        <!-- Title & Subtitle -->
        <input type="text"
               name="title"
               id="articleTitle"
               class="editor-title-input"
               placeholder="Title"
               value="<?= e($article['title']) ?>"
               required>

        <input type="text"
               name="subtitle"
               id="articleSubtitle"
               class="editor-subtitle-input"
               placeholder="Write a compelling subtitle..."
               value="<?= e($article['subtitle']) ?>">

        <!-- Rich Text Toolbar -->
        <div class="rich-toolbar" role="toolbar" aria-label="Formatting options">
            <button type="button" class="toolbar-btn" data-cmd="bold" title="Bold"><b>B</b></button>
            <button type="button" class="toolbar-btn" data-cmd="italic" title="Italic"><i>I</i></button>
            <button type="button" class="toolbar-btn" data-cmd="underline" title="Underline"><u>U</u></button>
            <span class="toolbar-divider"></span>
            <button type="button" class="toolbar-btn" data-cmd="formatBlock" data-val="H1" title="Heading 1">H1</button>
            <button type="button" class="toolbar-btn" data-cmd="formatBlock" data-val="H2" title="Heading 2">H2</button>
            <button type="button" class="toolbar-btn" data-cmd="formatBlock" data-val="H3" title="Heading 3">H3</button>
            <button type="button" class="toolbar-btn" data-cmd="formatBlock" data-val="BLOCKQUOTE" title="Quote">“ ”</button>
            <span class="toolbar-divider"></span>
            <button type="button" class="toolbar-btn" data-cmd="insertUnorderedList" title="Bullet List">• List</button>
            <button type="button" class="toolbar-btn" data-cmd="insertOrderedList" title="Numbered List">1. List</button>
            <span class="toolbar-divider"></span>
            <button type="button" class="toolbar-btn" id="insertLinkBtn" title="Insert Link">🔗 Link</button>
            <button type="button" class="toolbar-btn" id="insertInlineImgBtn" title="Insert Image">🖼 Image</button>
            <input type="file" id="inlineImageFileInput" accept="image/*" class="hidden">
        </div>

        <!-- Editable Story Canvas -->
        <div id="editorCanvas"
             class="rich-editor-canvas"
             contenteditable="true"
             data-placeholder="Tell your story..."><?= $article['content'] ?></div>
    </form>
</main>

<!-- Live Preview Modal -->
<div class="modal-backdrop" id="previewModal">
    <div class="modal-dialog">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--border);">
            <span class="section-label" style="margin:0;">Story Preview</span>
            <button type="button" id="closePreviewBtn" class="btn btn-sm btn-outline">Close Preview</button>
        </div>
        <h1 id="previewTitle" class="article-main-title"></h1>
        <p id="previewSubtitle" class="article-main-subtitle"></p>
        <img id="previewCover" src="" alt="" class="article-hero-image hidden">
        <div id="previewBody" class="article-prose"></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
