<?php
ob_start();
header('Content-Type: application/json');

require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';
require_once 'error_helper.php';

$response = ['success' => false, 'message' => ''];

try {
    $db = Database::getInstance()->getConnection();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    // ── GET: fetch posts ────────────────────────────────────────────────────
    if ($action === 'getposts') {
        $category = $_GET['category'] ?? '';
        if ($category !== '') {
            $stmt = $db->prepare("
                SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
                       CONCAT(u.first_name,' ',u.last_name) AS author,
                       (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS replycount
                FROM forum_posts fp
                JOIN users u ON fp.user_id = u.user_id
                WHERE fp.category = ?
                ORDER BY fp.created_at DESC LIMIT 50
            ");
            $stmt->bind_param('s', $category);
        } else {
            $stmt = $db->prepare("
                SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
                       CONCAT(u.first_name,' ',u.last_name) AS author,
                       (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS replycount
                FROM forum_posts fp
                JOIN users u ON fp.user_id = u.user_id
                ORDER BY fp.created_at DESC LIMIT 50
            ");
        }
        $stmt->execute();
        $posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        ob_end_clean();
        echo json_encode(['success' => true, 'posts' => $posts]);
        exit;
    }

    // ── GET: fetch replies ──────────────────────────────────────────────────
    if ($action === 'getreplies') {
        // Accept only the public_id token
        $publicId = strtolower(trim($_GET['public_id'] ?? ''));
        if (!ctype_xdigit($publicId) || strlen($publicId) !== 32) throw new Exception('Invalid post.');

        $postStmt = $db->prepare('SELECT post_id FROM forum_posts WHERE public_id = ?');
        $postStmt->bind_param('s', $publicId);
        $postStmt->execute();
        $postRow = $postStmt->get_result()->fetch_assoc();
        if (!$postRow) throw new Exception('Post not found.');
        $postId = (int)$postRow['post_id'];

        $stmt = $db->prepare("
            SELECT fr.reply_id, fr.body, fr.created_at,
                   CONCAT(u.first_name,' ',u.last_name) AS author
            FROM forum_replies fr
            JOIN users u ON fr.user_id = u.user_id
            WHERE fr.post_id = ?
            ORDER BY fr.created_at ASC
        ");
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $replies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        ob_end_clean();
        echo json_encode(['success' => true, 'replies' => $replies]);
        exit;
    }

    // ── All write actions require authentication ────────────────────────────
    if (!isLoggedIn()) throw new Exception('You must be logged in.');
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) throw new Exception('Invalid CSRF token.');

    $userId = getCurrentUserId();

    // ── CREATE POST ──────────────────────────────────────────────────────────
    if ($action === 'createpost') {
        $title    = trim($_POST['title']    ?? '');
        $body     = trim($_POST['body']     ?? '');
        $category = trim($_POST['category'] ?? 'General');

        if (strlen($title) < 3 || strlen($title) > 255)
            throw new Exception('Title must be 3–255 characters.');
        if (strlen($body) < 5 || strlen($body) > 2000)
            throw new Exception('Post body must be 5–2000 characters.');

        $allowed = ['General Discussion','Recommendations','Troubleshooting','Software/OS','Hardware/Repairs','Apps & Services','Accessories'];
        if (!in_array($category, $allowed)) $category = 'General Discussion';

        $title    = htmlspecialchars(strip_tags($title));
        $body     = htmlspecialchars(strip_tags($body));
        $category = htmlspecialchars(strip_tags($category));

        $publicId = bin2hex(random_bytes(16));

        $stmt = $db->prepare('INSERT INTO forum_posts (public_id, user_id, category, title, body) VALUES (?,?,?,?,?)');
        $stmt->bind_param('sisss', $publicId, $userId, $category, $title, $body);
        $stmt->execute();

        $response = ['success' => true, 'message' => 'Post created.', 'public_id' => $publicId];

    // ── DELETE POST ──────────────────────────────────────────────────────────
    } elseif ($action === 'deletepost') {
        $publicId = strtolower(trim($_POST['public_id'] ?? ''));
        if (!ctype_xdigit($publicId) || strlen($publicId) !== 32) throw new Exception('Invalid post.');

        // Resolve public_id → internal post_id and verify ownership in one query
        $check = $db->prepare('SELECT post_id, user_id FROM forum_posts WHERE public_id = ?');
        $check->bind_param('s', $publicId);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        if (!$row) throw new Exception('Post not found.');
        if ((int)$row['user_id'] !== (int)$userId) throw new Exception('You can only delete your own posts.');
        $postId = (int)$row['post_id'];

        // Delete replies first (FK safety)
        $delReplies = $db->prepare('DELETE FROM forum_replies WHERE post_id = ?');
        $delReplies->bind_param('i', $postId);
        $delReplies->execute();

        $delPost = $db->prepare('DELETE FROM forum_posts WHERE post_id = ? AND user_id = ?');
        $delPost->bind_param('ii', $postId, $userId);
        $delPost->execute();

        $response = ['success' => true, 'message' => 'Post deleted.'];

    // ── CREATE REPLY ─────────────────────────────────────────────────────────
    } elseif ($action === 'createreply') {
        $publicId = strtolower(trim($_POST['public_id'] ?? ''));
        $body     = trim($_POST['body'] ?? '');

        if (!ctype_xdigit($publicId) || strlen($publicId) !== 32) throw new Exception('Invalid post.');
        if (strlen($body) < 2 || strlen($body) > 2000) throw new Exception('Reply must be 2–2000 characters.');

        // Resolve public_id → internal post_id
        $chk = $db->prepare('SELECT post_id FROM forum_posts WHERE public_id = ?');
        $chk->bind_param('s', $publicId);
        $chk->execute();
        $chkRow = $chk->get_result()->fetch_assoc();
        if (!$chkRow) throw new Exception('Post not found.');
        $postId = (int)$chkRow['post_id'];

        $body = htmlspecialchars(strip_tags($body));

        $stmt = $db->prepare('INSERT INTO forum_replies (post_id, user_id, body) VALUES (?,?,?)');
        $stmt->bind_param('iis', $postId, $userId, $body);
        $stmt->execute();
        $replyId = $db->insert_id;

        // Return author name for instant DOM injection
        $authorStmt = $db->prepare('SELECT CONCAT(first_name," ",last_name) AS author FROM users WHERE user_id = ?');
        $authorStmt->bind_param('i', $userId);
        $authorStmt->execute();
        $authorRow = $authorStmt->get_result()->fetch_assoc();

        $response = [
            'success' => true,
            'message' => 'Reply posted.',
            'reply'   => [
                'reply_id'   => $replyId,
                'body'       => $body,
                'author'     => $authorRow['author'] ?? 'You',
                'created_at' => date('Y-m-d H:i:s'),
            ]
        ];

    } else {
        throw new Exception('Unknown action.');
    }

} catch (Exception $e) {
    error_log("forum_process: " . $e->getMessage());
    $response['message'] = safeErrorMessage($e);
}

ob_end_clean();
echo json_encode($response);

?>