<?php
session_start();
ini_set("display_errors", 0);
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);

require_once "db.php";
require_once "csrf_helper.php";
$db = Database::getInstance()->getConnection();

// Overall Stats
$post_count = $db->query("SELECT COUNT(*) FROM forum_posts")->fetch_row()[0];
$review_count = $db->query("SELECT COUNT(*) FROM reviews")->fetch_row()[0];
$survey_count = $db->query("SELECT COUNT(*) FROM survey_responses")->fetch_row()[0];

// Category Counts
$cat_query = $db->query("
    SELECT 
        category, 
        COUNT(*) as total_count,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as new_count
    FROM forum_posts 
    GROUP BY category
");
$cat_stats = [
    'Camera Labs' => ['total' => 0, 'new' => 0],
    'Battery and Performance' => ['total' => 0, 'new' => 0],
    'Creators and Productivity' => ['total' => 0, 'new' => 0],
    'Everyday Essentials' => ['total' => 0, 'new' => 0],
    'General' => ['total' => 0, 'new' => 0]
];
if ($cat_query) {
    while($row = $cat_query->fetch_assoc()) {
        if (isset($cat_stats[$row['category']])) {
            $cat_stats[$row['category']]['total'] = $row['total_count'];
            $cat_stats[$row['category']]['new'] = $row['new_count'] ?? 0;
        }
    }
}

// Top Reviews
$review_stmt = $db->query("
    SELECT r.rating, r.title, r.body, p.brand, p.model 
    FROM reviews r 
    JOIN product p ON r.product_id = p.product_id 
    ORDER BY r.rating DESC, r.created_at DESC 
    LIMIT 2
");
$top_reviews = $review_stmt ? $review_stmt->fetch_all(MYSQLI_ASSOC) : [];

$thread_stmt = $db->prepare("SELECT fp.post_id, fp.title, fp.created_at,
    CONCAT(u.first_name, ' ', u.last_name) AS author,
    (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS reply_count
    FROM forum_posts fp JOIN users u ON fp.user_id = u.user_id
    ORDER BY fp.created_at DESC LIMIT 5");
$thread_stmt->execute();
$threads = $thread_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/community.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>

        <div class="content">
            <section class="community-hero">
                <div class="community-copy">
                    <p class="hero-eyebrow">PRISM Community</p>
                    <h1>Public tech forums, reviews, and comparisons.</h1>
                    <p>
                        Join discussions with other mobile enthusiasts, post reviews after purchase, and share real
                        world performance tips. PRISM keeps the conversation open and searchable for everyone.
                    </p>
                    <div class="community-actions">
                        <a href="survey.php" class="btn-primary">Take PRISM Match</a>
                        <a href="compare.php" class="btn-secondary">Compare devices</a>
                    </div>
                </div>
                <div class="community-stats">
                    <div class="stat-card">
                        <p class="stat-number"><?php echo $post_count; ?></p>
                        <p class="stat-label">Active discussions</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number"><?php echo $review_count; ?></p>
                        <p class="stat-label">Verified reviews</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number"><?php echo $survey_count; ?></p>
                        <p class="stat-label">PRISM Matches taken</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number">24/7</p>
                        <p class="stat-label">Moderation coverage</p>
                    </div>
                </div>
            </section>

            <section class="forum-grid">
                <article class="forum-card">
                    <h3>Camera Labs</h3>
                    <p>Share shot samples, stabilization tips, and lens comparisons.</p>
                    <div class="forum-meta">
                        <span><?php echo $cat_stats['Camera Labs']['total']; ?> threads</span>
                        <span><?php echo $cat_stats['Camera Labs']['new']; ?> new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Battery and Performance</h3>
                    <p>Discuss endurance tests, charging habits, and chipset benchmarks.</p>
                    <div class="forum-meta">
                        <span><?php echo $cat_stats['Battery and Performance']['total']; ?> threads</span>
                        <span><?php echo $cat_stats['Battery and Performance']['new']; ?> new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Creators and Productivity</h3>
                    <p>Workflow tips for video, design, mobile editing, and multitasking.</p>
                    <div class="forum-meta">
                        <span><?php echo $cat_stats['Creators and Productivity']['total']; ?> threads</span>
                        <span><?php echo $cat_stats['Creators and Productivity']['new']; ?> new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Everyday Essentials</h3>
                    <p>Talk about value picks, durability, and real life usability.</p>
                    <div class="forum-meta">
                        <span><?php echo $cat_stats['Everyday Essentials']['total']; ?> threads</span>
                        <span><?php echo $cat_stats['Everyday Essentials']['new']; ?> new</span>
                    </div>
                </article>
            </section>

            <section class="review-highlight">
                <div class="review-copy">
                    <h2>Review spotlight</h2>
                    <p>
                        Verified buyers can leave structured reviews that highlight camera, battery, display, and
                        performance scores to help the community make faster choices.
                    </p>
                </div>
                <div class="review-cards">
                    <?php if (empty($top_reviews)): ?>
                        <p style="color: white;">No reviews yet. Be the first to leave one!</p>
                    <?php else: foreach ($top_reviews as $r): ?>
                        <article class="review-card">
                            <p class="review-title"><?php echo htmlspecialchars($r['brand'] . ' ' . $r['model']); ?></p>
                            <p class="review-meta">Rating: <?php echo $r['rating']; ?>/5<?php if(!empty($r['title'])) echo ' · ' . htmlspecialchars($r['title']); ?></p>
                            <p><?php echo nl2br(htmlspecialchars($r['body'])); ?></p>
                        </article>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <section class="thread-feed">
                <h2>Latest community threads</h2>
                <div class="thread-list">
                    <?php if (empty($threads)): ?>
                        <p class="thread-meta">No threads yet. Be the first to post!</p>
                    <?php else:foreach ($threads as $t): ?>
                        <a href="thread.php?id=<?php echo $t['post_id']; ?>" style="text-decoration: none; color: inherit; display: block; transition: background-color 0.2s ease;">
                            <div class="thread-item" style="padding: 1rem; border-radius: 8px;">
                                <p class="thread-title"><?php echo htmlspecialchars(
                                    $t["title"],
                                ); ?></p>
                                <p class="thread-meta">Started by <?php echo htmlspecialchars(
                                    $t["author"],
                                ); ?> · <?php echo $t["reply_count"]; ?> replies</p>
                            </div>
                        </a>
                    <?php endforeach;endif; ?>
                </div>

                <?php if (isset($_SESSION["user_id"])): ?>
                <div class="new-post-form" style="margin-top:1.5rem;">
                    <h3>Start a new thread</h3>
                    <form id="new-post-form">
                        <?php echo getCsrfTokenField(); ?>
                        <select name="category" id="post-category" required style="margin-bottom:.5rem;width:100%;padding:.5rem;">
                            <option value="Camera Labs">Camera Labs</option>
                            <option value="Battery and Performance">Battery and Performance</option>
                            <option value="Creators and Productivity">Creators and Productivity</option>
                            <option value="Everyday Essentials">Everyday Essentials</option>
                            <option value="General">General</option>
                        </select>
                        <input type="text" id="post-title" name="title" placeholder="Thread title" required maxlength="255" style="width:100%;padding:.5rem;margin-bottom:.5rem;">
                        <textarea id="post-body" name="body" rows="3" placeholder="What's on your mind?" required maxlength="2000" style="width:100%;padding:.5rem;margin-bottom:.5rem;"></textarea>
                        <button type="submit" class="btn-primary">Post Thread</button>
                        <p id="post-result" style="margin-top:.5rem;"></p>
                    </form>
                </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
    <script>
    const postForm = document.getElementById('new-post-form');
    if (postForm) {
        postForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(postForm);
            fd.append('action', 'create_post');
            fetch('community_process.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('post-result').textContent = data.success ? 'Thread posted! Refresh to see it.' : data.message;
                    if (data.success) postForm.reset();
                })
                .catch(() => { document.getElementById('post-result').textContent = 'Error posting thread.'; });
        });
    }
    </script>
</body>

</html>
