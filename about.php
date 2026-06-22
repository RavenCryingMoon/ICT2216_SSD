<?php require_once "session_manager.php"; // start session so the CSRF token meta is emitted for the auth modals ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/about.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <div class="animated-bg">
            <div class="logo">PRISM</div>
            <p class="logo-sub">Secure. Social. Smart.</p>
        </div>

        <div class="content">
            <!-- Our Story Section -->
            <section class="about-story">
                <h2>Our Story</h2>
                <p>
                    PRISM started with a simple idea: buying a phone should feel as informed and collaborative as the
                    tech community itself. We built a mobile first marketplace that blends shopping, public discussions,
                    and device comparisons in one place.
                </p>
                <p>
                    Instead of bouncing between storefronts, forums, and spec sheets, PRISM unifies the experience with
                    a secure account system, real reviews, and personalized recommendations.
                </p>
            </section>

            <!-- Our Mission Section -->
            <section class="about-mission">
                <h2>Our Mission</h2>
                <p>
                    Make mobile technology decisions safer and smarter by pairing commerce with community knowledge,
                    trusted comparisons, and lifestyle based device matching.
                </p>
            </section>

            <!-- Our Values Section -->
            <section class="about-values">
                <h2>Our Values</h2>
                <ul>
                    <li><strong>Security by Design:</strong> Custom authentication and data protection at every layer.</li>
                    <li><strong>Transparency:</strong> Clear specs, honest reviews, and open discussions.</li>
                    <li><strong>Community:</strong> Public forums where every shopper can learn and contribute.</li>
                    <li><strong>Utility:</strong> Recommendations that fit real lifestyles, not just marketing claims.</li>
                </ul>
            </section>

            <!-- Contact Section -->
            <section class="about-contact">
                <h2>Contact Us</h2>
                <address>
                    SIT Punggol<br>
                    11 New Punggol Rd<br>
                    Singapore 828616
                </address>
                <p>Email: <a href="mailto:hello@prism.tech">hello@prism.tech</a></p>
            </section>

        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>