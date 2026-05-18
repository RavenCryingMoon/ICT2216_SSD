<?php
session_start();
ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);
error_reporting(E_ALL);

require_once "db.php";
$db = Database::getInstance()->getConnection();
$post_count = $db->query("SELECT COUNT(*) FROM forum_posts")->fetch_row()[0];
$review_count = $db->query("SELECT COUNT(*) FROM reviews")->fetch_row()[0];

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
                        <p class="stat-number">92</p>
                        <p class="stat-label">Weekly comparisons</p>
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
                        <span>124 threads</span>
                        <span>12 new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Battery and Performance</h3>
                    <p>Discuss endurance tests, charging habits, and chipset benchmarks.</p>
                    <div class="forum-meta">
                        <span>98 threads</span>
                        <span>9 new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Creators and Productivity</h3>
                    <p>Workflow tips for video, design, mobile editing, and multitasking.</p>
                    <div class="forum-meta">
                        <span>76 threads</span>
                        <span>5 new</span>
                    </div>
                </article>
                <article class="forum-card">
                    <h3>Everyday Essentials</h3>
                    <p>Talk about value picks, durability, and real life usability.</p>
                    <div class="forum-meta">
                        <span>140 threads</span>
                        <span>18 new</span>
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
                    <article class="review-card">
                        <p class="review-title">Galaxy S25 Ultra</p>
                        <p class="review-meta">Rating: 4.8/5 · Camera and multitasking</p>
                        <p>
                            The periscope zoom and AI edits are game changers for travel photography. Battery lasted
                            through a full day of shooting.
                        </p>
                    </article>
                    <article class="review-card">
                        <p class="review-title">Xiaomi 15T Pro</p>
                        <p class="review-meta">Rating: 4.5/5 · Value and speed</p>
                        <p>
                            Great performance for the price. PRISM compare made it easy to see how it stacks against
                            premium devices.
                        </p>
                    </article>
                </div>
            </section>

            <section class="thread-feed">
                <h2>Latest community threads</h2>
                <div class="thread-list">
                    <?php if (empty($threads)): ?>
                        <p class="thread-meta">No threads yet. Be the first to post!</p>
                    <?php else:foreach ($threads as $t): ?>
                        <div class="thread-item">
                            <p class="thread-title"><?php echo htmlspecialchars(
                                $t["title"],
                            ); ?></p>
                            <p class="thread-meta">Started by <?php echo htmlspecialchars(
                                $t["author"],
                            ); ?> · <?php echo $t["reply_count"]; ?> replies</p>
                        </div>
                    <?php endforeach;endif; ?>
                </div>

                <?php if (isset($_SESSION["user_id"])): ?>
                <div class="new-post-form" style="margin-top:1.5rem;">
                    <h3>Start a new thread</h3>
                    <form id="new-post-form">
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
