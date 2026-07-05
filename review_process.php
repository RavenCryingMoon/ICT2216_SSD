<?php
/**
 * review_process.php
 * Handles review read and write actions via JSON API.
 *
 * GET  ?action=get_reviews&product_id=X  — returns all reviews for a product
 * POST action=create_review              — creates a new review (requires login)
 */

header("Content-Type: application/json");

require_once __DIR__ . "/session_manager.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/csrf_helper.php";

$response = ["success" => false, "message" => ""];

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $action = $_GET["action"] ?? ($_POST["action"] ?? "");

    // ------------------------------------------------------------------ //
    //  GET  get_reviews                                                    //
    // ------------------------------------------------------------------ //
    if ($action === "get_reviews") {
        $product_id = isset($_GET["product_id"])
            ? intval($_GET["product_id"])
            : 0;

        if ($product_id <= 0) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Invalid product_id.",
            ]);
            exit();
        }

        // Fetch reviews joined with user names
        $stmt = $conn->prepare(
            "SELECT r.review_id, r.rating, r.title, r.body, r.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS author_name
             FROM reviews r
             JOIN users u ON r.user_id = u.user_id
             WHERE r.product_id = ?
             ORDER BY r.created_at DESC",
        );

        if (!$stmt) {
            error_log("review_process: prepare failed: " . $conn->error);
            throw new Exception("A database error occurred.");
        }

        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $reviews = [];
        while ($row = $result->fetch_assoc()) {
            $reviews[] = [
                "review_id" => (int) $row["review_id"],
                "author_name" => htmlspecialchars($row["author_name"]),
                "rating" => (int) $row["rating"],
                "title" => htmlspecialchars($row["title"]),
                "body" => htmlspecialchars($row["body"]),
                "created_at" => $row["created_at"],
            ];
        }
        $stmt->close();

        // Compute average
        $total = count($reviews);
        $average =
            $total > 0
                ? round(array_sum(array_column($reviews, "rating")) / $total, 1)
                : null;

        echo json_encode([
            "success" => true,
            "reviews" => $reviews,
            "total" => $total,
            "average" => $average,
        ]);
        exit();
    }

    // ------------------------------------------------------------------ //
    //  POST  create_review                                                 //
    // ------------------------------------------------------------------ //
    if ($action === "create_review") {
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid CSRF token."]);
            exit();
        }
        
        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode([
                "success" => false,
                "message" => "You must be logged in to write a review.",
            ]);
            exit();
        }

        $user_id = getCurrentUserId();
        $product_id = isset($_POST["product_id"])
            ? intval($_POST["product_id"])
            : 0;
        $rating = isset($_POST["rating"]) ? intval($_POST["rating"]) : 0;
        $title = trim($_POST["title"] ?? "");
        $body = trim($_POST["body"] ?? "");

        // Basic validation
        if ($product_id <= 0) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Invalid product.",
            ]);
            exit();
        }
        if ($rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Rating must be between 1 and 5.",
            ]);
            exit();
        }
        if ($body === "") {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Review body cannot be empty.",
            ]);
            exit();
        }
        if (mb_strlen($title) > 255) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Title is too long (max 255 characters).",
            ]);
            exit();
        }
        if (mb_strlen($body) > 5000) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Review body is too long (max 5000 characters).",
            ]);
            exit();
        }

        $stmt = $conn->prepare(
            "INSERT INTO reviews (user_id, product_id, rating, title, body)
             VALUES (?, ?, ?, ?, ?)",
        );

        if (!$stmt) {
            error_log("review_process: prepare failed: " . $conn->error);
            throw new Exception("A database error occurred.");
        }

        $stmt->bind_param(
            "iiiss",
            $user_id,
            $product_id,
            $rating,
            $title,
            $body,
        );

        if (!$stmt->execute()) {
            error_log("review_process: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }
        $stmt->close();

        echo json_encode([
            "success" => true,
            "message" => "Review submitted successfully.",
        ]);
        exit();
    }

    // Unknown action
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Unknown action."]);
} catch (Exception $e) {
    error_log("review_process: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "An error occurred. Please try again later.",
    ]);
}
