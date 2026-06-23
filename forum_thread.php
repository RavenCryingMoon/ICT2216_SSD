<?php
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';

$db = Database::getInstance()->getConnection();

// Accept only a 32-char lowercase hex public_id — never expose the internal post_id
$publicId = strtolower(trim($_GET['id'] ?? ''));
if (!ctype_xdigit($publicId) || strlen($publicId) !== 32) {
    header('Location: forum.php'); exit;
}

// Fetch the post using the public identifier
$stmt = $db->prepare("
    SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
           CONCAT(u.first_name, ' ', u.last_name) AS author,
           u.user_id AS author_id
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.user_id
    WHERE fp.public_id = ?
");
$stmt->bind_param('s', $publicId);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$post) { header('Location: forum.php'); exit; }

// Resolve internal post_id for replies query — never sent to the client
$internalPostId = (int)$post['post_id'];

// Fetch replies
$rstmt = $db->prepare("
    SELECT fr.reply_id, fr.body, fr.created_at,
           CONCAT(u.first_name, ' ', u.last_name) AS author,
           u.user_id AS author_id
    FROM forum_replies fr
    JOIN users u ON fr.user_id = u.user_id
    WHERE fr.post_id = ?
    ORDER BY fr.created_at ASC
");
$rstmt->bind_param('i', $internalPostId);
$rstmt->execute();
$replies = $rstmt->get_result()->fetch_all(MYSQLI_ASSOC);
$rstmt->close();

$currentUser = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script defer src="js/forum_thread.js"></script>
    <link rel="stylesheet" href="css/forum_thread.css">
    <?php include 'inc/head.php'; ?>
    <title><?= htmlspecialchars($post['title']) ?> – PRISM Forum</title>
</head>
<body>
    <?php include 'inc/nav.php'; ?>
    <?php include 'inc/login.php'; ?>
    <?php include 'inc/register.php'; ?>

    <main class="thread-page">
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="forum.php">Forum</a> › <?= htmlspecialchars($post['category']) ?> › <?= htmlspecialchars(mb_strimwidth($post['title'], 0, 50, '…')) ?>
        </nav>

        <!-- Original Post -->
        <article class="op-card">
            <div class="op-meta">
                <span class="post-category"><?= htmlspecialchars($post['category']) ?></span>
                <span class="op-author">by <?= htmlspecialchars($post['author']) ?></span>
                <span class="op-date"><?= date('d M Y, H:i', strtotime($post['created_at'])) ?></span>
            </div>
            <h1 class="op-title"><?= htmlspecialchars($post['title']) ?></h1>
            <div class="op-body"><?= htmlspecialchars($post['body']) ?></div>
            <?php if ($currentUser && $currentUser == $post['author_id']): ?>
                <button class="op-delete-btn"
                        data-csrf="<?= htmlspecialchars(generateCsrfToken()) ?>">
                    Delete Thread
                </button>
            <?php endif; ?>
        </article>

        <!-- Replies -->
        <section class="replies-section">
            <h2 id="replyCount"><?= count($replies) ?> Repl<?= count($replies) == 1 ? 'y' : 'ies' ?></h2>
            <div id="replyList">
                <?php if (empty($replies)): ?>
                    <p class="empty-replies">No replies yet — be the first to respond!</p>
                <?php else: ?>
                    <?php foreach ($replies as $reply): ?>
                        <div class="reply-card" id="reply-<?= (int)$reply['reply_id'] ?>">
                            <div class="reply-avatar"><?= mb_strtoupper(mb_substr($reply['author'], 0, 1)) ?></div>
                            <div class="reply-content">
                                <div class="reply-meta">
                                    <span class="reply-author"><?= htmlspecialchars($reply['author']) ?></span>
                                    <span class="reply-date"><?= date('d M Y, H:i', strtotime($reply['created_at'])) ?></span>
                                </div>
                                <div class="reply-body"><?= htmlspecialchars($reply['body']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Comment Form -->
        <section class="reply-form-section">
            <h3>Leave a Comment</h3>
            <?php if ($currentUser): ?>
                <form class="forum-form" id="replyForm">
                    <?= getCsrfTokenField() ?>
                    <textarea name="body" placeholder="Write your reply…" required maxlength="2000"></textarea>
                    <button type="submit" class="btn-primary-forum">Post Reply</button>
                    <div class="form-message" id="replyResult"></div>
                </form>
            <?php else: ?>
                <div class="auth-prompt">
                    <p>
                        <button class="login-btn auth-inline-btn">Log in</button>
                        or
                        <button class="register-btn auth-inline-btn">Register</button>
                        to leave a reply.
                    </p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'inc/footer.php'; ?>
</body>
</html>