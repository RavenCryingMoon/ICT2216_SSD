<?php
require_once 'session_manager.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PRISM - Customer Support</title>
    <?php include "inc/head.php"; ?>
    <style>
        body {
            background-color: #081018; /* Standard site background */
            color: #f6f5ef;
        }
        .content {
            max-width: 800px;
            margin: 0 auto;
            padding: 3rem 2rem 5rem;
        }
        .support-container {
            background: #0f1722;
            border: 1px solid #1b2636;
            border-radius: 18px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .support-container h1 {
            font-family: "Unbounded", sans-serif;
            text-align: center;
            margin-bottom: 1rem;
            color: #f6f5ef;
        }
        .support-desc {
            text-align: center;
            margin-bottom: 2rem;
            color: #c7cbd3;
            line-height: 1.6;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #94a3b8;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 1rem;
            background: #141f2d;
            border: 1px solid #1b2636;
            border-radius: 8px;
            color: #f6f5ef;
            font-family: inherit;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #2ee6d6;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }
        .btn-primary {
            display: inline-block;
            width: 100%;
            padding: 1rem;
            background: #2ee6d6;
            color: #081018;
            border: none;
            border-radius: 999px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-primary:hover {
            box-shadow: 0 10px 24px rgba(46, 230, 214, 0.25);
            transform: translateY(-2px);
        }
        .btn-secondary {
            display: inline-block;
            width: 100%;
            padding: 1rem;
            background: transparent;
            color: #f6f5ef;
            border: 1px solid rgba(46, 230, 214, 0.7);
            border-radius: 999px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-secondary:hover {
            background: rgba(15, 23, 34, 0.6);
        }
        .alert {
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            text-align: center;
        }
        .alert-success { background: rgba(46, 230, 214, 0.1); color: #2ee6d6; border: 1px solid rgba(46, 230, 214, 0.3); }
        .alert-error { background: rgba(255, 107, 107, 0.1); color: #ff6b6b; border: 1px solid rgba(255, 107, 107, 0.3); }
        .divider {
            margin: 3rem 0;
            border: 0;
            border-top: 1px dashed #273244;
        }
        .ticket-status-box {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #141f2d;
            border: 1px solid #1b2636;
            border-radius: 12px;
        }
        .ticket-status-box h3 {
            font-family: "Unbounded", sans-serif;
            color: #2ee6d6;
            margin-bottom: 1rem;
        }
        .ticket-status-box p {
            margin-bottom: 0.5rem;
            color: #c7cbd3;
        }
        .ticket-status-box strong {
            color: #94a3b8;
        }
        .nav-links {
            text-align: center;
            margin-top: 2rem;
        }
        .nav-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .nav-links a:hover {
            color: #2ee6d6;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include 'inc/nav.php'; ?>

    <main>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        
        <div class="content">
            <div class="support-container">
                <h1>Customer Support</h1>
                <p class="support-desc">Lost access to your email or 2FA? Have a question about an order? Open a support ticket here, and our team will get back to you.</p>
                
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

                <form action="support_process.php" method="POST">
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

                <hr class="divider">
                
                <h1>Check Ticket Status</h1>
                <p class="support-desc">Already have a ticket? Enter your Ticket ID and Email below to check for updates or admin replies.</p>
                <form action="support.php" method="GET">
                    <div class="form-group">
                        <label for="ticket_id">Ticket ID</label>
                        <input type="number" id="ticket_id" name="ticket_id" required placeholder="e.g. 123">
                    </div>
                    <div class="form-group">
                        <label for="check_email">Email</label>
                        <input type="email" id="check_email" name="check_email" required placeholder="Your contact email">
                    </div>
                    <button type="submit" class="btn-secondary">Check Status</button>
                </form>

                <?php
                if (isset($_GET['ticket_id']) && isset($_GET['check_email'])) {
                    require_once 'db.php';
                    $db = Database::getInstance()->getConnection();
                    $stmt = $db->prepare("SELECT * FROM support_tickets WHERE ticket_id = ? AND email = ?");
                    $ticket_id = (int)$_GET['ticket_id'];
                    $stmt->bind_param("is", $ticket_id, $_GET['check_email']);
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

                <div class="nav-links">
                    <a href="index.php">&larr; Return to Home</a>
                </div>
            </div>
        </div>
    </main>

    <?php include "inc/footer.php"; ?>
</body>
</html>
