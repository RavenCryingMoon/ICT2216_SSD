<?php
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';

$db = Database::getInstance()->getConnection();

$categories = ['General Discussion', 'Recommendations', 'Troubleshooting', 'Software/OS', 'Hardware/Repairs', 'Apps & Services', 'Accessories'];

$category_meta = [
    'General Discussion' => 'Open conversations about mobile phones and the tech world.',
    'Recommendations'    => 'Ask for and share device recommendations and comparisons.',
    'Troubleshooting'    => 'Get help solving phone issues and technical problems.',
    'Software/OS'        => 'Android, iOS updates, apps, and software tweaks.',
    'Hardware/Repairs'   => 'Physical specs, repairs, and hardware teardowns.',
    'Apps & Services'    => 'Tips on apps, cloud services, and productivity tools.',
    'Accessories'        => 'Cases, chargers, screen protectors, and more.',
];

// Overall stats
$post_count   = (int)$db->query("SELECT COUNT(*) FROM forum_posts")->fetch_row()[0];
$review_count = (int)$db->query("SELECT COUNT(*) FROM reviews")->fetch_row()[0];
$survey_count = (int)$db->query("SELECT COUNT(*) FROM survey_responses")->fetch_row()[0];

// Category stats
$cat_stats = array_fill_keys($categories, ['total' => 0, 'new' => 0]);
$cat_res = $db->query("
    SELECT category,
           COUNT(*) AS total,
           SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS new_count
    FROM forum_posts GROUP BY category
");
if ($cat_res) {
    while ($row = $cat_res->fetch_assoc()) {
        if (isset($cat_stats[$row['category']])) {
            $cat_stats[$row['category']] = ['total' => (int)$row['total'], 'new' => (int)$row['new_count']];
        }
    }
}

// Top reviews
$rev_res = $db->query("
    SELECT r.rating, r.title, r.body, p.brand, p.model
    FROM reviews r JOIN product p ON r.product_id = p.product_id
    ORDER BY r.rating DESC, r.created_at DESC LIMIT 2
");
$top_reviews = $rev_res ? $rev_res->fetch_all(MYSQLI_ASSOC) : [];

// Forum posts
$stmt = $db->prepare("
    SELECT fp.public_id, fp.title, fp.body, fp.category, fp.created_at,
           CONCAT(u.first_name, ' ', u.last_name) AS author,
           u.user_id AS author_id,
           (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS replycount
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.user_id
    ORDER BY fp.created_at DESC
    LIMIT 50
");
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$currentUser = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'inc/head.php'; ?>
    <link rel="stylesheet" href="css/community.css">
    <script defer src="js/community.js"></script>
    <title>Community – PRISM</title>
</head>
<body>
    <?php include 'inc/nav.php'; ?>
    <?php include 'inc/login.php'; ?>
    <?php include 'inc/register.php'; ?>
    <main>
        <?php include 'inc/banner.php'; ?>
        <?php include 'inc/cart.php'; ?>

        <div class="content">

            <!-- ── Hero ─────────────────────────────────────────────────────── -->
            <section class="community-hero">
                <div class="community-copy">
                    <p class="hero-eyebrow">PRISM Community</p>
                    <h1>Public tech forums, reviews, and comparisons.</h1>
                    <p>Join discussions with other mobile enthusiasts, post reviews after purchase, and share real world performance tips. PRISM keeps the conversation open and searchable for everyone.</p>
                    <div class="community-actions">
                        <a href="survey.php" class="btn-primary">Take PRISM Match</a>
                        <a href="compare.php" class="btn-secondary">Compare devices</a>
                    </div>
                </div>
                <div class="community-stats">
                    <div class="stat-card">
                        <p class="stat-number"><?= $post_count ?></p>
                        <p class="stat-label">Active discussions</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number"><?= $review_count ?></p>
                        <p class="stat-label">Verified reviews</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number"><?= $survey_count ?></p>
                        <p class="stat-label">PRISM Matches taken</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-number">24/7</p>
                        <p class="stat-label">Moderation coverage</p>
                    </div>
                </div>
            </section>

            <!-- ── Category Grid ─────────────────────────────────────────────── -->
            <section class="forum-grid" id="categoryGrid">
                <?php foreach ($categories as $cat): ?>
                <article class="forum-card" data-cat="<?= htmlspecialchars($cat) ?>"
                         role="button" tabindex="0"
                         aria-label="Filter by <?= htmlspecialchars($cat) ?>">
                    <h3><?= htmlspecialchars($cat) ?></h3>
                    <p><?= htmlspecialchars($category_meta[$cat]) ?></p>
                    <div class="forum-meta">
                        <span><?= $cat_stats[$cat]['total'] ?> threads</span>
                        <span><?= $cat_stats[$cat]['new'] ?> new</span>
                    </div>
                </article>
                <?php endforeach; ?>
            </section>

            <!-- ── Review Spotlight ──────────────────────────────────────────── -->
            <section class="review-highlight">
                <div class="review-copy">
                    <h2>Review spotlight</h2>
                    <p>Verified buyers can leave structured reviews that highlight camera, battery, display, and performance scores to help the community make faster choices.</p>
                </div>
                <div class="review-cards">
                    <?php if (empty($top_reviews)): ?>
                        <p style="color:#c7cbd3;">No reviews yet. Be the first to leave one!</p>
                    <?php else: foreach ($top_reviews as $r): ?>
                        <article class="review-card">
                            <p class="review-title"><?= htmlspecialchars($r['brand'] . ' ' . $r['model']) ?></p>
                            <p class="review-meta">Rating: <?= (int)$r['rating'] ?>/5<?= !empty($r['title']) ? ' · ' . htmlspecialchars($r['title']) : '' ?></p>
                            <p><?= nl2br(htmlspecialchars($r['body'])) ?></p>
                        </article>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <!-- ── Thread Feed ───────────────────────────────────────────────── -->
            <section class="thread-feed" id="threadFeed">
                <div class="thread-section-header">
                    <h2>Community threads</h2>
                    <?php if ($currentUser): ?>
                        <button class="btn-new-thread-comm" id="openNewThread">+ New Thread</button>
                    <?php endif; ?>
                </div>

                <!-- Filter bar -->
                <div class="comm-filter" id="commFilter">
                    <button class="comm-filter-btn active" data-cat="">All</button>
                    <?php foreach ($categories as $cat): ?>
                        <button class="comm-filter-btn" data-cat="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
                    <?php endforeach; ?>
                </div>

                <!-- Post cards -->
                <div id="commPostList">
                    <?php if (empty($posts)): ?>
                        <p class="thread-meta" style="padding:2rem 0;">No threads yet. Be the first to start a conversation!</p>
                    <?php else: foreach ($posts as $post): ?>
                        <div class="comm-post-card" data-cat="<?= htmlspecialchars($post['category']) ?>">
                            <a href="forum_thread.php?id=<?= htmlspecialchars($post['public_id']) ?>" class="comm-post-card-link">
                                <div class="comm-post-meta">
                                    <span class="comm-post-category"><?= htmlspecialchars($post['category']) ?></span>
                                    <span class="comm-post-author">by <?= htmlspecialchars($post['author']) ?></span>
                                    <span class="comm-post-date"><?= date('d M Y', strtotime($post['created_at'])) ?></span>
                                </div>
                                <div class="comm-post-title"><?= htmlspecialchars($post['title']) ?></div>
                                <div class="comm-post-excerpt"><?= htmlspecialchars($post['body']) ?></div>
                            </a>
                            <div class="comm-post-footer">
                                <span class="comm-post-replies">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    </svg>
                                    <?= (int)$post['replycount'] ?> repl<?= $post['replycount'] == 1 ? 'y' : 'ies' ?>
                                </span>
                                <?php if ($currentUser && (int)$currentUser === (int)$post['author_id']): ?>
                                    <button class="comm-post-delete"
                                            data-publicid="<?= htmlspecialchars($post['public_id']) ?>"
                                            data-csrf="<?= htmlspecialchars(generateCsrfToken()) ?>">Delete</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <!-- Auth prompt -->
                <?php if (!$currentUser): ?>
                <div class="comm-auth-prompt">
                    <p>
                        <button class="login-btn comm-auth-btn">Log in</button>
                        or
                        <button class="register-btn comm-auth-btn">register</button>
                        to start a new thread.
                    </p>
                </div>
                <?php endif; ?>
            </section>

        </div>
    </main>

    <!-- New Thread Modal -->
    <?php if ($currentUser): ?>
    <div class="comm-overlay" id="commOverlay" style="display:none;"></div>
    <div class="comm-modal" id="commModal" role="dialog" aria-modal="true" aria-labelledby="commModalTitle" style="display:none;">
        <div class="comm-modal-header">
            <h2 id="commModalTitle">Start a New Thread</h2>
            <button class="comm-modal-close" id="closeCommModal" aria-label="Close">&times;</button>
        </div>
        <form class="comm-form" id="commNewPostForm">
            <?= getCsrfTokenField() ?>
            <select name="category" required>
                <option value="" disabled selected>Select a category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="title" placeholder="Thread title" required maxlength="255">
            <textarea name="body" placeholder="What's on your mind?" required maxlength="2000"></textarea>
            <button type="submit" class="btn-primary" style="border:none;cursor:pointer;align-self:flex-start;">Post Thread</button>
            <div class="comm-form-message" id="commPostResult"></div>
        </form>
    </div>
    <?php endif; ?>

    <?php include 'inc/footer.php'; ?>
</body>
</html>
