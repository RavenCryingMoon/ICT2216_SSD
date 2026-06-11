<?php
ob_start();
header('Content-Type: application/json');
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';

$response = ['success' => false, 'message' => ''];

try {
    $db = Database::getInstance()->getConnection();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if ($action === 'get_posts') {
        $category = $_GET['category'] ?? '';
        if ($category !== '') {
            $stmt = $db->prepare("SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
                CONCAT(u.first_name, ' ', u.last_name) AS author,
                (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS reply_count
                FROM forum_posts fp JOIN users u ON fp.user_id = u.user_id
                WHERE fp.category = ? ORDER BY fp.created_at DESC LIMIT 50");
            $stmt->bind_param('s', $category);
        } else {
            $stmt = $db->prepare("SELECT fp.post_id, fp.title, fp.body, fp.category, fp.created_at,
                CONCAT(u.first_name, ' ', u.last_name) AS author,
                (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS reply_count
                FROM forum_posts fp JOIN users u ON fp.user_id = u.user_id
                ORDER BY fp.created_at DESC LIMIT 50");
        }
        $stmt->execute();
        $posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        ob_end_clean();
        echo json_encode(['success' => true, 'posts' => $posts]);
        exit();
    }

    if ($action === 'get_replies') {
        $post_id = intval($_GET['post_id'] ?? 0);
        if ($post_id <= 0) throw new Exception('Invalid post ID.');
        $stmt = $db->prepare("SELECT fr.reply_id, fr.body, fr.created_at,
            CONCAT(u.first_name, ' ', u.last_name) AS author
            FROM forum_replies fr JOIN users u ON fr.user_id = u.user_id
            WHERE fr.post_id = ? ORDER BY fr.created_at ASC");
        $stmt->bind_param('i', $post_id);
        $stmt->execute();
        $replies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        ob_end_clean();
        echo json_encode(['success' => true, 'replies' => $replies]);
        exit();
    }

    // All write actions require login
    if (!isLoggedIn()) throw new Exception('You must be logged in.');
    
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        throw new Exception('Invalid CSRF token.');
    }
    
    $user_id = getCurrentUserId();

    if ($action === 'create_post') {
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        $category = trim($_POST['category'] ?? 'General');
        if (strlen($title) < 3 || strlen($title) > 255) throw new Exception('Title must be 3–255 characters.');
        if (strlen($body) < 5) throw new Exception('Post body is too short.');
        $allowed = ['Camera Labs','Battery and Performance','Creators and Productivity','Everyday Essentials','General'];
        if (!in_array($category, $allowed)) $category = 'General';
        $title    = htmlspecialchars(strip_tags($title));
        $body     = htmlspecialchars(strip_tags($body));
        $category = htmlspecialchars(strip_tags($category));
        $stmt = $db->prepare("INSERT INTO forum_posts (user_id, category, title, body) VALUES (?,?,?,?)");
        $stmt->bind_param('isss', $user_id, $category, $title, $body);
        $stmt->execute();
        $response = ['success' => true, 'message' => 'Post created.', 'post_id' => $db->insert_id];
    } elseif ($action === 'create_reply') {
        $post_id = intval($_POST['post_id'] ?? 0);
        $body    = trim($_POST['body'] ?? '');
        if ($post_id <= 0) throw new Exception('Invalid post.');
        if (strlen($body) < 2) throw new Exception('Reply is too short.');
        $body = htmlspecialchars(strip_tags($body));
        $stmt = $db->prepare("INSERT INTO forum_replies (post_id, user_id, body) VALUES (?,?,?)");
        $stmt->bind_param('iis', $post_id, $user_id, $body);
        $stmt->execute();
        $response = ['success' => true, 'message' => 'Reply posted.'];
    } else {
        throw new Exception('Unknown action.');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

ob_end_clean();
echo json_encode($response);
