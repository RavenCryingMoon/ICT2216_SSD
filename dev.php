<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include "inc/head.php";
    ?>
    <link rel="stylesheet" href="css/dev.css">
</head>

<body>
    <?php include "inc/cart.php"; ?>
    <?php include "inc/banner.php"; ?>
    <?php include "inc/nav.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>

    <div class="content">
        <div class="dashboard-container">
            <aside class="sidebar">
                <ul>
                    <li>
                        <p>Dashboard</p>
                    <li><a href="#">Products</a></li>
                    <li><a href="#">Orders</a></li>
                    <li><a href="#">Users</a></li>
                </ul>
            </aside>

            <div class="main-content">

                <!-- THIS IS FOR PRODUCTS -->

                <header class="page-header">
                    <h1>Products grid</h1>
                    <button class="create-btn">Create new</button>
                </header>

                <section class="products-grid">
                    <div class="product-card">
                        <img src="images/iphone16.png" alt="iphone16">
                        <h3>Iphone 16</h3>
                        <p class="price">$90.00</p>
                        <div class="actions">
                            <button class="edit-btn">Edit</button>
                            <button class="delete-btn">Delete</button>
                        </div>
                    </div>
                </section>

                <!-- ----------------------------------------------------------- -->


                <!-- THIS IS FOR ORDERS -->

                <header class="page-header">
                    <h1>Orders</h1>
                </header>

                <section class="orders-section">
                    <div class="orders-search">
                        <input type="text" placeholder="Search orders..." id="orders-search-input">
                        <button class="create-btn" id="orders-search-btn">Search</button>
                    </div>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>#1234</td>
                                <td>2025-03-01</td>
                                <td>John Doe</td>
                                <td>Shipped</td>
                                <td>$150.00</td>
                                <td>
                                    <button class="view-btn">View</button>
                                    <button class="edit-btn">Edit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- ----------------------------------------------------------- -->


                <!-- THIS IS FOR USERS -->

                <header class="page-header">
                    <h1>Users</h1>
                    <button class="create-btn">New User</button>
                </header>

                <section class="users-section">
                    <div class="users-search">
                        <input type="text" placeholder="Search users..." id="users-search-input">
                        <button class="create-btn" id="users-search-btn">Search</button>
                    </div>
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>#1001</td>
                                <td>John Doe</td>
                                <td>john@example.com</td>
                                <td>Admin</td>
                                <td>
                                    <button class="view-btn">View</button>
                                    <button class="edit-btn">Edit</button>
                                </td>
                            </tr>
                            <tr>
                                <td>#1002</td>
                                <td>Jane Smith</td>
                                <td>jane@example.com</td>
                                <td>User</td>
                                <td>
                                    <button class="view-btn">View</button>
                                    <button class="edit-btn">Edit</button>
                                </td>
                            </tr>
                            <tr>
                                <td>#1003</td>
                                <td>Bob Johnson</td>
                                <td>bob@example.com</td>
                                <td>Moderator</td>
                                <td>
                                    <button class="view-btn">View</button>
                                    <button class="edit-btn">Edit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>




            </div>
        </div>
    </div>

    <?php
    include "inc/footer.php";
    ?>
</body>

</html>