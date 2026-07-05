<?php
require_once "session_manager.php";
require_once "csrf_helper.php";
ini_set("display_errors", 0);
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);

include "product_db.php";

// Get product ID from query string
$product_id = isset($_GET["product_id"]) ? intval($_GET["product_id"]) : 0;

// Get product details (prepared statement – prevents SQL injection)
$stmt = $conn->prepare("SELECT * FROM product WHERE product_id = ?");
if (!$stmt) {
    error_log("Phone page query prepare failed: " . $conn->error);
    die("An error occurred. Please try again later.");
}
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

$product = mysqli_fetch_assoc($result);

if (!$product) {
    echo "<h1>Product not found</h1>";
    exit();
}

// Decode plain JSON arrays – stored as e.g. ["Black","White"] and ["128GB","256GB"]
$colour = json_decode($product["colour"], true) ?? [];
$capacity = json_decode($product["capacity"], true) ?? [];
$spec = json_decode($product["specs"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/phone.css">
    <script defer src="js/phone.js"></script>
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>

        <div class="content">
            <div class="phone-container" data-product-id="<?php echo htmlspecialchars($product["product_id"]); ?>">
                <div class="phone-image-section">
                    <img src="<?php echo htmlspecialchars(strip_tags($product["image_url"])); ?>" alt="<?php echo htmlspecialchars(strip_tags($product["model"])); ?>"
                        class="main-phone-image">
                </div>
                <div class="phone-details-section">
                    <h1><?php echo htmlspecialchars(strip_tags($product["brand"])) .
                        " " .
                        htmlspecialchars(strip_tags($product["model"])); ?></h1>

                    <div class="phone-price">
                        <span class="price">S$<?php echo number_format(
                            $product["price"],
                            2,
                        ); ?></span>
                    </div>
                    <div class="color-selection">
                        <label>Color</label>
                        <div class="color-options">
                            <?php foreach ($colour as $color): ?>
                                <button><?php echo htmlspecialchars(strip_tags($color)); ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="capacity-selection">
                        <label>Capacity</label>
                        <div class="capacity-options">
                            <?php foreach ($capacity as $cap): ?>
                                <button><?php echo htmlspecialchars(strip_tags($cap)); ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="phone-actions">
                        <button class="add-to-cart-btn">Add to Cart</button>
                        <button class="buy-now-btn">Buy Now</button>
                    </div>

                    <!-- Specification Section -->
                    <div class="phone-specification">
                        <h2>Specification</h2>
                        <ul>
                            <?php foreach ($spec as $key => $value): ?>
                                <li><?php echo htmlspecialchars($key) .
                                    ": " .
                                    htmlspecialchars($value); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Reviews Section – populated by JS fetch below -->
                    <div class="phone-reviews" data-product-id="<?php echo htmlspecialchars($product["product_id"]); ?>">
                        <div class="reviews-header">
                            <h2>Community Reviews</h2>
                            <a href="community.php" class="reviews-link">Visit forums</a>
                        </div>
                        <div id="reviews-summary" class="reviews-summary"></div>
                        <div id="review-list" class="review-grid"></div>
                        <?php if (isLoggedIn()): ?>
                        <div class="write-review">
                            <h3>Write a Review</h3>
                            <form id="review-form">
                                <?php echo getCsrfTokenField(); ?>
                                <div class="review-form-field">
                                    <label for="review-rating">Rating (1&ndash;5)</label>
                                    <input type="number" id="review-rating" name="rating"
                                           min="1" max="5" required>
                                </div>
                                <div class="review-form-field">
                                    <label for="review-title">Title</label>
                                    <input type="text" id="review-title" name="title"
                                           maxlength="255" placeholder="Short summary">
                                </div>
                                <div class="review-form-field">
                                    <label for="review-body">Review</label>
                                    <textarea id="review-body" name="body" rows="4"
                                              maxlength="5000" placeholder="Share your experience..." required></textarea>
                                </div>
                                <p id="review-form-error" class="review-form-error" hidden></p>
                                <button type="submit" class="submit-review-btn">Submit Review</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>

    <script>
    (function () {
        var isLoggedIn = <?php echo isLoggedIn() ? "true" : "false"; ?>;
        var reviewsContainer = document.querySelector('.phone-reviews');
        var productId = reviewsContainer ? reviewsContainer.dataset.productId : null;

        if (!productId) return;

        var summaryEl = document.getElementById('reviews-summary');
        var listEl    = document.getElementById('review-list');
        var formEl    = document.getElementById('review-form');
        var formErrEl = document.getElementById('review-form-error');

        /* ---------- helpers ---------- */
        function pad(n) { return String(n).padStart(2, '0'); }

        function formatDate(dateStr) {
            var d = new Date(dateStr);
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        }

        /* ---------- load reviews ---------- */
        function loadReviews() {
            fetch('review_process.php?action=get_reviews&product_id=' + productId)
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data.success) {
                        listEl.innerHTML = '<p class="review-meta">Could not load reviews.</p>';
                        return;
                    }

                    if (data.total === 0) {
                        summaryEl.innerHTML = '<p class="review-meta">No reviews yet. Be the first!</p>';
                        listEl.innerHTML = '';
                    } else {
                        summaryEl.innerHTML =
                            '<p class="review-meta"><strong>' + data.average + '/5</strong> average &middot; ' +
                            data.total + ' review' + (data.total !== 1 ? 's' : '') + '</p>';

                        listEl.innerHTML = data.reviews.map(function (r) {
                            var titleHtml = r.title
                                ? '<p class="review-title">' + r.title + '</p>'
                                : '';
                            return '<article class="review-card">' +
                                titleHtml +
                                '<p class="review-meta">' +
                                    r.rating + '/5' +
                                    ' &middot; ' + r.author_name +
                                    ' &middot; ' + formatDate(r.created_at) +
                                '</p>' +
                                '<p class="review-body">' + r.body + '</p>' +
                                '</article>';
                        }).join('');
                    }
                })
                .catch(function () {
                    listEl.innerHTML = '<p class="review-meta">Failed to fetch reviews.</p>';
                });
        }

        /* ---------- submit review ---------- */
        if (isLoggedIn && formEl) {
            formEl.addEventListener('submit', function (e) {
                e.preventDefault();
                formErrEl.hidden = true;
                formErrEl.textContent = '';

                var rating = parseInt(formEl.querySelector('[name="rating"]').value, 10);
                var title  = formEl.querySelector('[name="title"]').value.trim();
                var body   = formEl.querySelector('[name="body"]').value.trim();
                var token  = formEl.querySelector('[name="csrf_token"]').value;

                var fd = new FormData();
                fd.append('action',     'create_review');
                fd.append('product_id', productId);
                fd.append('rating',     rating);
                fd.append('title',      title);
                fd.append('body',       body);
                fd.append('csrf_token', token);

                fetch('review_process.php', { method: 'POST', body: fd })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.success) {
                            formEl.reset();
                            loadReviews();
                        } else {
                            formErrEl.textContent = data.message || 'Submission failed.';
                            formErrEl.hidden = false;
                        }
                    })
                    .catch(function () {
                        formErrEl.textContent = 'Network error. Please try again.';
                        formErrEl.hidden = false;
                    });
            });
        }

        // Initial load on page ready
        loadReviews();
    })();
    </script>
</body>

</html>
