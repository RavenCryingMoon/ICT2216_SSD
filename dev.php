<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log to a custom file to isolate these errors
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/delete_user_errors.log');

error_log('REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
error_log('POST data: ' . print_r($_POST, true));
// session_start();
require_once "devFunctions.php";
require_once "session_manager.php";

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

    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    error_log('User ID to delete: ' . $userId); // Debug log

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
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// Fetch users and orders from the database
$users = getUsers();
$orders = getOrders();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = $_POST['order_id'];
    $newStatus = $_POST['new_status'];
    updateOrderStatus($orderId, $newStatus);
    header("Location: dev.php"); // Prevent form resubmission
    exit();
}

//create func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    header('Content-Type: application/json');

    try {
        // Log the incoming request data
        error_log('Received create user request: ' . print_r($_POST, true));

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
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

//edit func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    header('Content-Type: application/json');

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
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

//search func
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_users'])) {
    header('Content-Type: application/json');

    try {
        $searchTerm = $_POST['search_term'] ?? '';
        $users = searchUsersByEmail($searchTerm);

        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
    } catch (Exception $e) {
        error_log('Error searching users: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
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
            'message' => $e->getMessage()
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
                        <li>
                            <p>Dashboard</p>
                        </li>
                        <li><a href="#" data-tab="products-tab">Products</a></li>
                        <li><a href="#" data-tab="orders-tab">Orders</a></li>
                        <li><a href="#" data-tab="users-tab">Users</a></li>
                    </ul>
                </aside>

                <div class="main-content">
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
                                                <td><?= str_pad($order['order_num'], 10, '0', STR_PAD_LEFT) ?></td>
                                                <td><?= $order['orderdate'] ?></td>
                                                <td><?= $order['order_status'] ?></td>
                                                <td><?= $order['CustomerName'] ?></td>
                                                <td><?= $order['total_amount'] ?></td>
                                                <td><?= $order['updated_at'] ?></td>
                                                <td>
                                                    <form method="POST" class="status-form">
                                                        <input type="hidden" name="order_id"
                                                            value="<?= $order['orderid'] ?>">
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
                                                        onclick='openEditUserModal(<?= json_encode($user) ?>)'>Edit</button>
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
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>

</body>

</html>