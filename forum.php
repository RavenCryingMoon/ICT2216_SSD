<?php
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';

$db = Database::getInstance()->getConnection();

// Fetch all posts with reply count and author
$stmt = $db->prepare("
    SELECT fp.public_id, fp.title, fp.body, fp.category, fp.created_at,
           CONCAT(u.first_name, ' ', u.last_name) AS author,
           u.user_id AS author_id,
           (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS replycount
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.user_id
    ORDER BY fp.created_at DESC
    LIMIT 50
");
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$categories = ['General Discussion', 'Recommendations', 'Troubleshooting', 'Software/OS', 'Hardware/Repairs', 'Apps & Services', 'Accessories'];
$currentUser = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script defer src="js/forum.js"></script>
    <link rel="stylesheet" href="css/forum.css">
    <?php include 'inc/head.php'; ?>
    <title>Forum – PRISM</title>
</head>
<body>
    <?php include 'inc/nav.php'; ?>
    <?php include 'inc/login.php'; ?>
    <?php include 'inc/register.php'; ?>

    <main class="forum-page">
        <div class="forum-header">
            <h1>Community Forum</h1>
            <?php if ($currentUser): ?>
                <button class="btn-new-thread" id="openNewThread">+ New Thread</button>
            <?php endif; ?>
        </div>

        <!-- Category Filter -->
        <div class="forum-filter" id="categoryFilter">
            <button class="filter-btn active" data-cat="">All</button>
            <?php foreach ($categories as $cat): ?>
                <button class="filter-btn" data-cat="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Post List -->
        <div id="postList">
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <p>No posts yet. Be the first to start a conversation!</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="post-card" data-cat="<?= htmlspecialchars($post['category']) ?>">
                        <a href="forum_thread.php?id=<?= htmlspecialchars($post['public_id']) ?>" class="post-card-link">
                            <div class="post-meta">
                                <span class="post-category"><?= htmlspecialchars($post['category']) ?></span>
                                <span class="post-author">by <?= htmlspecialchars($post['author']) ?></span>
                                <span class="post-date"><?= date('d M Y', strtotime($post['created_at'])) ?></span>
                            </div>
                            <div class="post-title"><?= htmlspecialchars($post['title']) ?></div>
                            <div class="post-excerpt"><?= htmlspecialchars($post['body']) ?></div>
                        </a>
                        <div class="post-footer">
                            <span class="post-replies">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                <?= (int)$post['replycount'] ?> repl<?= $post['replycount'] == 1 ? 'y' : 'ies' ?>
                            </span>
                            <?php if ($currentUser && $currentUser == $post['author_id']): ?>
                                <button class="post-delete-btn"
                                        data-publicid="<?= htmlspecialchars($post['public_id']) ?>"
                                        data-csrf="<?= htmlspecialchars(generateCsrfToken()) ?>">
                                    Delete
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <?php if ($currentUser): ?>
    <!-- New Thread Modal -->
    <div class="new-thread-overlay" id="newThreadOverlay" style="display:none;"></div>
    <div class="new-thread-modal" id="newThreadModal" role="dialog" aria-modal="true" aria-labelledby="newThreadTitle" style="display:none;">
        <div class="new-thread-modal-header">
            <h2 id="newThreadTitle">Start a New Thread</h2>
            <button class="new-thread-close-btn" id="closeNewThread" aria-label="Close">&times;</button>
        </div>
        <form class="forum-form" id="newPostForm">
            <?= getCsrfTokenField() ?>
            <select name="category" required>
                <option value="" disabled selected>Select a category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="title" placeholder="Thread title" required maxlength="255">
            <textarea name="body" placeholder="What's on your mind?" required maxlength="2000"></textarea>
            <button type="submit" class="btn-primary-forum">Post Thread</button>
            <div class="form-message" id="postResult"></div>
        </form>
    </div>
    <?php endif; ?>

    <?php include 'inc/footer.php'; ?>

</body>
</html>