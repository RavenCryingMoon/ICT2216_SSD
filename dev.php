<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

error_log('REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
// Never log raw POST data here: create_user/edit_user submissions include
// plaintext passwords, which must not end up in any log file.
$postForLog = $_POST;
if (isset($postForLog['password'])) {
    $postForLog['password'] = '[redacted]';
}
error_log('POST data: ' . print_r($postForLog, true));
// session_start();
require_once "devFunctions.php";
require_once "session_manager.php";
require_once "csrf_helper.php";
require_once "error_helper.php";

// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("Location: index.php");
//     exit();
// }
checkAdminAccess();

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    error_log('Delete user request received'); // Debug log

    // Set content type for proper JSON response
    header('Content-Type: application/json');

    requireCsrf();

    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    error_log('User ID to delete: ' . $userId); // nosemgrep: php.lang.security.injection.tainted-sql-string.tainted-sql-string

    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit();
    }

    try {
        $result = deleteUser($userId);
        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
    } catch (Exception $e) {
        error_log('Error deleting user: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => safeErrorMessage($e)]);
    }
    exit();
}

// Fetch users and orders from the database
$users = getUsers();
$orders = getOrders();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    requireCsrf();
    $orderId = $_POST['order_id'];
    $newStatus = $_POST['new_status'];
    updateOrderStatus($orderId, $newStatus);
    header("Location: dev.php"); // Prevent form resubmission
    exit();
}

//create func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    header('Content-Type: application/json');

    requireCsrf();

    try {
        // Log the incoming request data (password redacted: never log credentials)
        $createLogData = $_POST;
        if (isset($createLogData['password'])) {
            $createLogData['password'] = '[redacted]';
        }
        error_log('Received create user request: ' . print_r($createLogData, true)); // nosemgrep: php.lang.security.injection.tainted-sql-string.tainted-sql-string

        // Validate required fields
        $required = ['first_name', 'last_name', 'email', 'password', 'role'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $userData = [
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'email' => $_POST['email'],
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'phone' => $_POST['phone'] ?? '',
            'role' => $_POST['role'],
            'default_shipping_address_id' => $_POST['shipping_address'] ?? '',
            'default_billing_address_id' => $_POST['billing_address'] ?? ''
        ];

        createUser($userData);

        echo json_encode([
            'success' => true,
            'message' => 'User created successfully'
        ]);

    } catch (Exception $e) {
        error_log('Error creating user: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => safeErrorMessage($e)
        ]);
    }
    exit();
}

//edit func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    header('Content-Type: application/json');

    requireCsrf();

    try {
        $userId = $_POST['user_id'];

        $userData = [
            'first_name' => $_POST['first_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'role' => $_POST['role'] ?? '',
            'default_shipping_address_id' => $_POST['shipping_address'] ?? '',
            'default_billing_address_id' => $_POST['billing_address'] ?? ''
        ];

        // Add password only if it's provided
        if (!empty($_POST['password'])) {
            $userData['password'] = $_POST['password'];
        }

        updateUser($userId, $userData);

        echo json_encode([
            'success' => true,
            'message' => 'User updated successfully'
        ]);
    } catch (Exception $e) {
        error_log('Error updating user: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => safeErrorMessage($e)
        ]);
    }
    exit();
}

//search func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_users'])) {
    header('Content-Type: application/json');

    requireCsrf();

    try {
        $searchTerm = $_POST['search_term'] ?? '';
        $users = searchUsersByEmail($searchTerm);

        echo json_encode([ // nosemgrep: php.lang.security.injection.echoed-request.echoed-request
            'success' => true,
            'users' => $users
        ]);
    } catch (Exception $e) {
        error_log('Error searching users: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => safeErrorMessage($e)
        ]);
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_all_users') {
    header('Content-Type: application/json');

    try {
        $users = getUsers(); // Fetch all users
        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
    } catch (Exception $e) {
        error_log('Error fetching all users: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => safeErrorMessage($e)
        ]);
    }
    exit();
}

// Fetch products for the dashboard
try {
    $products = getProducts(); // Fetch products from the database
} catch (Exception $e) { // Error handling
    error_log("Error fetching products: " . $e->getMessage());
    $products = []; // Set to an empty array to avoid errors in the loop
}

// Handle orders search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_orders'])) {
    $searchTerm = $_POST['search_term'] ?? '';
    $orders = getOrders($searchTerm);
}

// Fetch orders - either all or filtered
$searchTerm = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_orders'])) {
    $searchTerm = $_POST['search_term'] ?? '';
}
$orders = getOrders($searchTerm);

// Fetch new modules
$dashboardMetrics = getDashboardMetrics();
$auditLogs = getAuditLogs();
$reviews = getReviews();
$forumPosts = getForumPosts();
$surveys = getSurveyResponses();
$loginAttempts = getLoginAttempts();
$supportTickets = getSupportTickets();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_2fa'])) {
    requireCsrf();
    $userId = $_POST['user_id'];
    removeUser2FA($userId);
    header("Location: dev.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    requireCsrf();
    replyTicket($_POST['ticket_id'], $_POST['admin_reply'], $_POST['status']);
    header("Location: dev.php#support");
    exit;
}

// Handle moderations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    requireCsrf();
    deleteReview($_POST['review_id']);
    header("Location: dev.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_forum_post'])) {
    requireCsrf();
    deleteForumPost($_POST['post_id']);
    header("Location: dev.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/dev.css">
    <script defer src="js/dev.js"></script>
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <?php include "inc/dev_modals.php"; ?>
        
        <div class="content">
            <div class="dashboard-container">
                <aside class="sidebar">
                    <ul>
                        <li><a href="#" data-tab="dashboard-tab">Dashboard Overview</a></li>
                        <li><a href="#" data-tab="products-tab">Products</a></li>
                        <li><a href="#" data-tab="orders-tab">Orders</a></li>
                        <li><a href="#" data-tab="users-tab">Users</a></li>
                        <li><a href="#" data-tab="reviews-tab">Reviews</a></li>
                        <li><a href="#" data-tab="forums-tab">Forum Posts</a></li>
                        <li><a href="#" data-tab="surveys-tab">Surveys</a></li>
                        <li><a href="#" data-tab="logins-tab">Login Attempts</a></li>
                        <li><a href="#" data-tab="audit-tab">Audit Logs</a></li>
                        <li><a href="#" data-tab="support-tab">Support Tickets</a></li>
                    </ul>
                </aside>

                <div class="main-content">
                    
                    <!-- Dashboard Tab -->
                    <div class="tab-content" id="dashboard-tab">
                        <header class="page-header">
                            <h1>Dashboard Overview</h1>
                        </header>
                        <section class="products-grid">
                            <div class="product-card">
                                <h3>Total Users</h3>
                                <p class="price"><?= htmlspecialchars($dashboardMetrics['total_users']) ?></p>
                            </div>
                            <div class="product-card">
                                <h3>Active 2FA Users</h3>
                                <p class="price"><?= htmlspecialchars($dashboardMetrics['active_2fa']) ?></p>
                            </div>
                            <div class="product-card">
                                <h3>Total Orders</h3>
                                <p class="price"><?= htmlspecialchars($dashboardMetrics['total_orders']) ?></p>
                            </div>
                            <div class="product-card">
                                <h3>Security Events Logged</h3>
                                <p class="price"><?= htmlspecialchars($dashboardMetrics['failed_2fa']) ?></p>
                            </div>
                        </section>
                    </div>

                    <!-- Products Section -->
                    <div class="tab-content" id="products-tab">
                        <header class="page-header">
                            <h1>Products</h1>
                            <button class="create-btn" id="product-create-btn">Create New</button>
                        </header>
                        <section class="products-grid">
                            <?php foreach ($products as $product): ?>
                                <div class="product-card">
                                    <img src="<?= htmlspecialchars($product['image_url']) ?>"
                                        alt="<?= htmlspecialchars($product['model']) ?>">
                                    <h3><?= htmlspecialchars($product['brand'] . ' ' . $product['model']) ?></h3>
                                    <p class="price">S$<?= number_format($product['price'], 2) ?></p>
                                    <div class="actions">
                                        <button class="edit-btn"
                                            data-product-id="<?= $product['product_id'] ?>">Edit</button>
                                        <button class="delete-btn"
                                            data-product-id="<?= $product['product_id'] ?>">Delete</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    </div>

                    <!-- Orders Section -->
                    <div class="tab-content" id="orders-tab">
                        <header class="page-header">
                            <h1>Orders</h1>
                        </header>
                        <section class="orders-section">
                            <div class="orders-search">
                                <form method="POST" action="">
                                    <input type="text" name="search_term" placeholder="Search orders number..." id="orders-search-input" value="<?= htmlspecialchars($searchTerm ?? '') ?>">
                                    <button type="submit" name="search_orders" class="create-btn" id="orders-search-btn">Search</button>
                                </form>
                            </div>
                            <div class="table-responsive">
                                <table class="orders-table">
                                    <thead>
                                        <tr>
                                            <th>Order Number</th>
                                            <th>Order Date</th>
                                            <th>Order Status</th>
                                            <th>Customer Name</th>
                                            <th>Total Amount</th>
                                            <th>Updated At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><?= htmlspecialchars(str_pad($order['order_num'], 10, '0', STR_PAD_LEFT)) ?></td>
                                                <td><?= htmlspecialchars($order['orderdate']) ?></td>
                                                <td><?= htmlspecialchars($order['order_status']) ?></td>
                                                <td><?= htmlspecialchars($order['CustomerName']) ?></td>
                                                <td><?= htmlspecialchars($order['total_amount']) ?></td>
                                                <td><?= htmlspecialchars($order['updated_at']) ?></td>
                                                <td>
                                                    <form method="POST" class="status-form">
                                                        <?php echo getCsrfTokenField(); ?>
                                                        <input type="hidden" name="order_id"
                                                            value="<?= htmlspecialchars($order['orderid']) ?>">
                                                        <select name="new_status" class="status-select">
                                                            <?php foreach (['On Delivery', 'Pending', 'Completed', 'Cancelled', 'Refunded'] as $status): ?>
                                                                <option value="<?= $status ?>"
                                                                    <?= $status === $order['order_status'] ? 'selected' : '' ?>>
                                                                    <?= $status ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" name="update_status"
                                                            class="update-btn">Update</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Users Section -->
                    <div class="tab-content" id="users-tab">
                        <header class="page-header">
                            <h1>Users</h1>
                            <button class="create-btn" id="user-create-btn">New User</button>
                        </header>
                        <section class="users-section">
                            <div class="users-search">
                                <input type="text" placeholder="Search user by email" id="users-search-input">
                                <button class="create-btn" id="users-search-btn">Search</button>
                                <button class="create-btn" id="users-reset-btn">Show All</button>
                            </div>
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>User ID</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>First Name</th>
                                            <th>Last Name</th>
                                            <th>Role</th>
                                            <th>Default Shipping Address ID</th>
                                            <th>Default Billing Address ID</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td>#<?= htmlspecialchars($user['user_id']) ?></td>
                                                <td><?= htmlspecialchars($user['email']) ?></td>
                                                <td><?= htmlspecialchars($user['phone']) ?></td>
                                                <td><?= htmlspecialchars($user['first_name']) ?></td>
                                                <td><?= htmlspecialchars($user['last_name']) ?></td>
                                                <td><?= htmlspecialchars($user['role']) ?></td>
                                                <td><?= htmlspecialchars($user['default_shipping_address_id']) ?></td>
                                                <td><?= htmlspecialchars($user['default_billing_address_id']) ?></td>
                                                <td>
                                                    <button class="edit-btn"
                                                        onclick='openEditUserModal(<?= json_encode($user, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) // nosemgrep: php.lang.security.injection.echoed-request.echoed-request ?>)'>Edit</button>
                                                    <button class="delete-btn" 
                                                    onclick="openDeleteUserModal('<?= htmlspecialchars($user['user_id']) ?>')">Delete</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Reviews Section -->
                    <div class="tab-content" id="reviews-tab">
                        <header class="page-header">
                            <h1>Moderation: Reviews</h1>
                        </header>
                        <section class="users-section">
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User Email</th>
                                            <th>Product</th>
                                            <th>Rating</th>
                                            <th>Review</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reviews as $rev): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($rev['review_id']) ?></td>
                                                <td><?= htmlspecialchars($rev['email']) ?></td>
                                                <td><?= htmlspecialchars($rev['brand'] . ' ' . $rev['model']) ?></td>
                                                <td><?= htmlspecialchars($rev['rating']) ?> / 5</td>
                                                <td><?= htmlspecialchars($rev['title']) ?><br><small><?= htmlspecialchars($rev['body']) ?></small></td>
                                                <td><?= htmlspecialchars($rev['created_at']) ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('Delete this review?');" style="display:inline;">
                                                        <?php echo getCsrfTokenField(); ?>
                                                        <input type="hidden" name="review_id" value="<?= htmlspecialchars($rev['review_id']) ?>">
                                                        <button type="submit" name="delete_review" class="delete-btn">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Forums Section -->
                    <div class="tab-content" id="forums-tab">
                        <header class="page-header">
                            <h1>Moderation: Forum Posts</h1>
                        </header>
                        <section class="users-section">
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User Email</th>
                                            <th>Category</th>
                                            <th>Title</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($forumPosts as $post): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($post['post_id']) ?></td>
                                                <td><?= htmlspecialchars($post['email']) ?></td>
                                                <td><?= htmlspecialchars($post['category']) ?></td>
                                                <td><?= htmlspecialchars($post['title']) ?></td>
                                                <td><?= htmlspecialchars($post['created_at']) ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('Delete this post?');" style="display:inline;">
                                                        <?php echo getCsrfTokenField(); ?>
                                                        <input type="hidden" name="post_id" value="<?= htmlspecialchars($post['post_id']) ?>">
                                                        <button type="submit" name="delete_forum_post" class="delete-btn">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Surveys Section -->
                    <div class="tab-content" id="surveys-tab">
                        <header class="page-header">
                            <h1>Survey Responses</h1>
                        </header>
                        <section class="users-section">
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User Email</th>
                                            <th>Usage</th>
                                            <th>Budget</th>
                                            <th>Priority</th>
                                            <th>Suggestion</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($surveys as $surv): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($surv['survey_id']) ?></td>
                                                <td><?= htmlspecialchars($surv['email'] ?? 'Guest') ?></td>
                                                <td><?= htmlspecialchars($surv['usage_type']) ?></td>
                                                <td><?= htmlspecialchars($surv['budget']) ?></td>
                                                <td><?= htmlspecialchars($surv['priority']) ?></td>
                                                <td><?= htmlspecialchars($surv['suggestions']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Audit Logs Section -->
                    <div class="tab-content" id="audit-tab">
                        <header class="page-header">
                            <h1>Audit Logs (AAA Accounting)</h1>
                        </header>
                        <section class="users-section">
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>Log ID</th>
                                            <th>Admin Email</th>
                                            <th>Action</th>
                                            <th>Target</th>
                                            <th>IP Address</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($auditLogs as $log): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($log['log_id']) ?></td>
                                                <td><?= htmlspecialchars($log['admin_email'] ?? 'System/Deleted') ?></td>
                                                <td><?= htmlspecialchars($log['action']) ?></td>
                                                <td><?= htmlspecialchars($log['target_table']) ?> ID: <?= htmlspecialchars($log['target_id'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                                <td><?= htmlspecialchars($log['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Login Attempts Section -->
                    <div class="tab-content" id="logins-tab">
                        <header class="page-header">
                            <h1>Login Attempts</h1>
                        </header>
                        <section class="users-section">
                            <div class="table-responsive">
                                <table class="users-table">
                                    <thead>
                                        <tr>
                                            <th>Log ID</th>
                                            <th>Target User</th>
                                            <th>Action</th>
                                            <th>Details</th>
                                            <th>IP Address</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($loginAttempts as $log): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($log['log_id']) ?></td>
                                                <td><?= htmlspecialchars($log['target_email'] ?? 'Unknown/Not found') ?></td>
                                                <td>
                                                    <span style="color: <?= strpos($log['action'], 'success') !== false ? '#00e68a' : '#d42323' ?>;">
                                                        <?= htmlspecialchars($log['action']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($log['details']) ?></td>
                                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                                <td><?= htmlspecialchars($log['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <!-- Support Tickets Tab -->
                    <div id="support-tab" class="tab-content">
                        <header class="page-header">
                            <h1>Support Tickets</h1>
                        </header>
                        <div class="table-responsive">
                            <table class="users-table">
                                <thead>
                                    <tr>
                                        <th>Ticket ID</th>
                                        <th>Email</th>
                                        <th>Subject</th>
                                        <th>Message</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                        <th>Admin Reply</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($supportTickets as $ticket): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ticket['ticket_id']) ?></td>
                                            <td><?= htmlspecialchars($ticket['email']) ?></td>
                                            <td><?= htmlspecialchars($ticket['subject']) ?></td>
                                            <td><?= nl2br(htmlspecialchars($ticket['message'])) ?></td>
                                            <td><?= htmlspecialchars($ticket['status']) ?></td>
                                            <td><?= htmlspecialchars($ticket['created_at']) ?></td>
                                            <td><?= nl2br(htmlspecialchars($ticket['admin_reply'] ?? '')) ?></td>
                                            <td>
                                                <?php if ($ticket['status'] === 'Open'): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <?php echo getCsrfTokenField(); ?>
                                                        <input type="hidden" name="ticket_id" value="<?= htmlspecialchars($ticket['ticket_id']) ?>">
                                                        <textarea name="admin_reply" placeholder="Write reply..." required style="width:100%; margin-bottom:5px;"></textarea>
                                                        <select name="status" style="width:100%; margin-bottom:5px;">
                                                            <option value="Resolved">Resolved</option>
                                                            <option value="Open">Leave Open</option>
                                                        </select>
                                                        <button type="submit" name="reply_ticket" class="update-btn" style="width:100%;">Reply</button>
                                                    </form>
                                                <?php else: ?>
                                                    <em>Resolved</em>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>

</body>

</html>