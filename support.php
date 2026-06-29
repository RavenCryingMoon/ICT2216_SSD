<?php
require_once 'session_manager.php';
require_once 'csrf_helper.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PRISM - Customer Support</title>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/support.css">
</head>
<body>
    <?php include 'inc/nav.php'; ?>

    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        
        <div class="content">
            <section class="support-hero">
                <h1>Customer Support</h1>
                <p>Lost access to your email or 2FA? Have a question about an order?<br>Open a support ticket here, and our team will get back to you.</p>
            </section>
            
            <?php
            if (isset($_SESSION['support_msg'])) {
                echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['support_msg']) . '</div>';
                unset($_SESSION['support_msg']);
            }
            if (isset($_SESSION['support_error'])) {
                echo '<div class="alert alert-error">' . htmlspecialchars($_SESSION['support_error']) . '</div>';
                unset($_SESSION['support_error']);
            }
            ?>

            <div class="support-card">
                <h2>Open a New Ticket</h2>
                <form action="support_process.php" method="POST">
                    <?= getCsrfTokenField() ?>
                    <div class="form-group">
                        <label for="email">Contact Email</label>
                        <input type="email" id="email" name="email" required placeholder="name@example.com">
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" required placeholder="What do you need help with?">
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" required placeholder="Please provide as much detail as possible..."></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Submit Ticket</button>
                </form>
            </div>

            <div class="support-card">
                <h2>Check Ticket Status</h2>
                <form action="support.php" method="GET">
                    <div class="form-group">
                        <label for="ticket_token">Ticket Token</label>
                        <input type="text" id="ticket_token" name="ticket_token" required placeholder="32-character token from your confirmation" maxlength="32">
                    </div>
                    <div class="form-group">
                        <label for="check_email">Email</label>
                        <input type="email" id="check_email" name="check_email" required placeholder="Your contact email">
                    </div>
                    <button type="submit" class="btn-secondary">Check Status</button>
                </form>

                <?php
                if (isset($_GET['ticket_token']) && isset($_GET['check_email'])) {
                    require_once 'db.php';
                    $db = Database::getInstance()->getConnection();
                    $token = preg_replace('/[^a-f0-9]/', '', strtolower(trim($_GET['ticket_token'])));
                    $stmt = $db->prepare("SELECT * FROM support_tickets WHERE public_token = ? AND email = ?");
                    $stmt->bind_param("ss", $token, $_GET['check_email']);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    if ($res->num_rows > 0) {
                        $ticket = $res->fetch_assoc();
                        echo "<div class='ticket-status-box'>";
                        echo "<h3>Status: " . htmlspecialchars($ticket['status']) . "</h3>";
                        echo "<p><strong>Subject:</strong> " . htmlspecialchars($ticket['subject']) . "</p>";
                        echo "<p><strong>Your Message:</strong><br>" . nl2br(htmlspecialchars($ticket['message'])) . "</p>";
                        if (!empty($ticket['admin_reply'])) {
                            echo "<div style='margin-top:1.5rem; padding-top:1.5rem; border-top: 1px dashed #273244;'>";
                            echo "<p><strong>Admin Reply:</strong><br>" . nl2br(htmlspecialchars($ticket['admin_reply'])) . "</p>";
                            echo "</div>";
                        }
                        echo "</div>";
                    } else {
                        echo "<div class='alert alert-error' style='margin-top:2rem;'>Ticket not found or email does not match.</div>";
                    }
                }
                ?>
            </div>
        </div>
    </main>

    <?php include "inc/footer.php"; ?>
</body>
</html>
