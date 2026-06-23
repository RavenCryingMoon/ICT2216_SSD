<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once "session_manager.php"; // start session so the CSRF token meta is emitted for the auth modals
require_once "db.php";
$db = Database::getInstance()->getConnection();

// Fetch Top 3 Latest Threads for Preview
$thread_stmt = $db->query("
    SELECT fp.public_id, fp.title, fp.created_at,
    (SELECT COUNT(*) FROM forum_replies fr WHERE fr.post_id = fp.post_id) AS reply_count
    FROM forum_posts fp
    ORDER BY fp.created_at DESC
    LIMIT 3
");
$preview_threads = $thread_stmt ? $thread_stmt->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include "inc/head.php";
    ?>
    <link rel="stylesheet" href="css/index.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <div class="content">
            <section class="hero">
                <div class="hero-copy">
                    <p class="hero-eyebrow">PRISM Mobile Tech Collective</p>
                    <h1>Shop phones with a community behind every decision.</h1>
                    <p class="hero-lede">
                        PRISM is a secure, mobile first platform that merges e-commerce, public tech forums, verified
                        reviews, and side by side specification comparisons. Use PRISM Match to get personalized
                        recommendations based on your lifestyle.
                    </p>
                    <div class="hero-actions">
                        <a href="brands.php" class="btn-primary">Shop phones</a>
                        <a href="survey.php" class="btn-secondary">Take the PRISM Match survey</a>
                    </div>
                    <div class="hero-highlights">
                        <div class="highlight-card">
                            <h3>Compare</h3>
                            <p>Line up specs, prices, and features in seconds.</p>
                        </div>
                        <div class="highlight-card">
                            <h3>Community</h3>
                            <p>Join open discussions and read real world reviews.</p>
                        </div>
                        <div class="highlight-card">
                            <h3>PRISM Match</h3>
                            <p>Answer quick questions to find the right device.</p>
                        </div>
                    </div>
                </div>
                <div class="hero-visual">
                    <div class="hero-card">
                        <p class="hero-card-label">Flagship pick</p>
                        <img src="images/galaxy_s25_black.png" alt="Samsung Galaxy S25 Ultra">
                        <p class="hero-card-meta">Galaxy S25 Ultra</p>
                    </div>
                    <div class="hero-card">
                        <p class="hero-card-label">Foldable focus</p>
                        <img src="images/galaxy_zfold_6.png" alt="Samsung Galaxy Z Fold 6">
                        <p class="hero-card-meta">Galaxy Z Fold 6</p>
                    </div>
                    <div class="hero-card">
                        <p class="hero-card-label">Creator ready</p>
                        <img src="images/huaweimatext.png" alt="Huawei Mate XT">
                        <p class="hero-card-meta">Huawei Mate XT</p>
                    </div>
                    <div class="hero-card">
                        <p class="hero-card-label">Everyday value</p>
                        <img src="images/iphone16.png" alt="iPhone 16">
                        <p class="hero-card-meta">iPhone 16</p>
                    </div>
                </div>
            </section>

            <section class="feature-grid">
                <article class="feature-card">
                    <h3>Public Tech Forums</h3>
                    <p>Ask questions, share knowledge, and learn from other mobile enthusiasts.</p>
                </article>
                <article class="feature-card">
                    <h3>Verified Reviews</h3>
                    <p>Rate devices, post hands on impressions, and help others decide.</p>
                </article>
                <article class="feature-card">
                    <h3>Spec Compare</h3>
                    <p>Compare cameras, displays, and performance across brands instantly.</p>
                </article>
                <article class="feature-card">
                    <h3>Secure Accounts</h3>
                    <p>Custom authentication and role based access keep data protected.</p>
                </article>
            </section>

            <section class="match-banner">
                <div class="match-copy">
                    <h2>PRISM Match survey</h2>
                    <p>Tell us how you live and work, then get curated device suggestions.</p>
                </div>
                <div class="match-actions">
                    <a href="survey.php" class="btn-primary">Start the survey</a>
                    <a href="compare.php" class="btn-secondary">Compare recommendations</a>
                </div>
            </section>

            <section class="community-preview">
                <div class="community-copy">
                    <h2>Public tech community</h2>
                    <p>From battery life tips to camera comparisons, the PRISM community keeps you informed.</p>
                    <a href="community.php" class="btn-secondary">Visit community</a>
                </div>
                <div class="thread-list">
                    <?php if (empty($preview_threads)): ?>
                        <p style="color: white; padding: 1rem;">No recent community activity.</p>
                    <?php else: foreach ($preview_threads as $t): ?>
                        <a href="forum_thread.php?id=<?php echo htmlspecialchars($t['public_id']); ?>" style="text-decoration: none; color: inherit; display: block; transition: background-color 0.2s ease;">
                            <div class="thread-item" style="padding: 1rem; border-radius: 8px;">
                                <p class="thread-title"><?php echo htmlspecialchars($t['title']); ?></p>
                                <p class="thread-meta"><?php echo $t['reply_count']; ?> replies · Started: <?php echo date('M j, Y', strtotime($t['created_at'])); ?></p>
                            </div>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <section class="brand-spotlights">
                <div class="section-title">
                    <h2>Brand spotlights</h2>
                    <p>Explore the latest from top mobile innovators.</p>
                </div>
                <div class="spotlight-grid">
                    <article class="spotlight-card">
                        <img src="images/samsungbanner.png" alt="Samsung spotlight">
                        <div class="spotlight-overlay">
                            <h3>Samsung Galaxy line</h3>
                            <a href="brands.php?brand=samsung" class="btn-primary">Shop Samsung</a>
                        </div>
                    </article>
                    <article class="spotlight-card">
                        <img src="images/huaweibanner.png" alt="Huawei spotlight">
                        <div class="spotlight-overlay">
                            <h3>Huawei Mate series</h3>
                            <a href="brands.php?brand=huawei" class="btn-primary">Shop Huawei</a>
                        </div>
                    </article>
                    <article class="spotlight-card">
                        <img src="images/applebanner.png" alt="Apple spotlight">
                        <div class="spotlight-overlay">
                            <h3>Apple iPhone</h3>
                            <a href="brands.php?brand=apple" class="btn-primary">Shop Apple</a>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </main>
    <?php
    include "inc/footer.php";
    ?>
</body>

</html>