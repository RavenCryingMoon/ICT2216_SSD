<?php
require_once "session_manager.php";
ini_set("display_errors", 0);
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);

require_once "db.php";
require_once "csrf_helper.php";

$db = Database::getInstance()->getConnection();
$post_id = intval($_GET['id'] ?? 0);

if ($post_id <= 0) {
    header("Location: community.php");
    exit();
}

$stmt = $db->prepare("
    SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
    CONCAT(u.first_name, ' ', u.last_name) AS author
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.user_id
    WHERE fp.post_id = ?
");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) {
    header("Location: community.php");
    exit();
}

// Fetch replies
$reply_stmt = $db->prepare("
    SELECT fr.reply_id, fr.body, fr.created_at,
    CONCAT(u.first_name, ' ', u.last_name) AS author
    FROM forum_replies fr
    JOIN users u ON fr.user_id = u.user_id
    WHERE fr.post_id = ?
    ORDER BY fr.created_at ASC
");
$reply_stmt->bind_param("i", $post_id);
$reply_stmt->execute();
$replies = $reply_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/community.css">
    <style>
        .thread-container {
            background: #0f1722;
            border: 1px solid #1b2636;
            border-radius: 18px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .thread-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #1b2636;
        }
        .thread-header h1 {
            font-family: "Unbounded", sans-serif;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .thread-meta {
            color: #94a3b8;
            font-size: 0.9rem;
        }
        .thread-body {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #f6f5ef;
            white-space: pre-wrap;
        }
        
        .replies-section h2 {
            font-family: "Unbounded", sans-serif;
            margin-bottom: 1.5rem;
        }
        
        .reply-item {
            background: #141f2d;
            border: 1px solid #1b2636;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .reply-author {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #2ee6d6;
        }
        .reply-meta {
            color: #94a3b8;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }
        .reply-body {
            color: #c7cbd3;
            line-height: 1.5;
            white-space: pre-wrap;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 1rem;
            color: #2ee6d6;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .thread-item-link {
            display: block;
            text-decoration: none;
            color: inherit;
            transition: background-color 0.2s ease;
        }
        .thread-item-link:hover .thread-item {
            background: rgba(46, 230, 214, 0.05);
        }
    </style>
</head>
<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <div class="content">
            <a href="community.php" class="back-link">&larr; Back to Community</a>
            
            <div class="thread-container">
                <div class="thread-header">
                    <h1><?php echo htmlspecialchars($post['title']); ?></h1>
                    <div class="thread-meta">
                        Posted by <?php echo htmlspecialchars($post['author']); ?> in <?php echo htmlspecialchars($post['category']); ?> &middot; <?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?>
                    </div>
                </div>
                <div class="thread-body"><?php echo htmlspecialchars($post['body']); ?></div>
            </div>

            <div class="replies-section">
                <h2>Replies (<?php echo count($replies); ?>)</h2>
                
                <?php if (empty($replies)): ?>
                    <p style="color: #94a3b8; margin-bottom: 2rem;">No replies yet. Be the first to join the conversation!</p>
                <?php else: ?>
                    <?php foreach ($replies as $r): ?>
                        <div class="reply-item">
                            <div class="reply-author"><?php echo htmlspecialchars($r['author']); ?></div>
                            <div class="reply-meta"><?php echo date('M j, Y g:i A', strtotime($r['created_at'])); ?></div>
                            <div class="reply-body"><?php echo htmlspecialchars($r['body']); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (isset($_SESSION["user_id"])): ?>
                    <div class="new-post-form" style="margin-top:2rem;">
                        <h3>Post a reply</h3>
                        <form id="reply-form">
                            <?php echo getCsrfTokenField(); ?>
                            <input type="hidden" name="post_id" value="<?php echo (int)$post_id; // nosemgrep: php.lang.security.injection.echoed-request.echoed-request ?>">
                            <textarea name="body" rows="4" placeholder="Write your reply here..." required maxlength="2000" style="width:100%;padding:1rem;margin-bottom:1rem; border-radius:8px; border:1px solid #1b2636; background:#0f1722; color:#f6f5ef;"></textarea>
                            <button type="submit" class="btn-primary">Submit Reply</button>
                            <p id="reply-result" style="margin-top:1rem; color:#2ee6d6;"></p>
                        </form>
                    </div>
                <?php else: ?>
                    <p style="margin-top:2rem; color:#94a3b8;">You must <a href="#" onclick="openModal('loginModal')" style="color:#2ee6d6;">log in</a> to reply to this thread.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
    <script>
    const replyForm = document.getElementById('reply-form');
    if (replyForm) {
        replyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(replyForm);
            fd.append('action', 'create_reply');
            fetch('community_process.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('reply-result').textContent = 'Reply posted! Refreshing...';
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        document.getElementById('reply-result').textContent = data.message;
                        document.getElementById('reply-result').style.color = '#ff6b6b';
                    }
                })
                .catch(() => { 
                    document.getElementById('reply-result').textContent = 'Error posting reply.'; 
                    document.getElementById('reply-result').style.color = '#ff6b6b';
                });
        });
    }
    </script>
</body>
</html>
