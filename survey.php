<?php
require_once "session_manager.php";
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/survey.css">
    <script defer src="js/survey.js"></script>
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>

        <div class="content">
            <section class="survey-hero">
                <div>
                    <p class="hero-eyebrow">PRISM Match</p>
                    <h1>Find the right phone for your lifestyle.</h1>
                    <p>
                        Answer a few quick questions and PRISM will recommend devices that match your daily habits,
                        performance needs, and budget.
                    </p>
                </div>
                <div class="survey-tips">
                    <div class="tip-card">
                        <h3>Fast insights</h3>
                        <p>Personalized suggestions in under two minutes.</p>
                    </div>
                    <div class="tip-card">
                        <h3>Community data</h3>
                        <p>Recommendations are grounded in real reviews and comparisons.</p>
                    </div>
                    <div class="tip-card">
                        <h3>Secure profile</h3>
                        <p>Your inputs stay inside your PRISM account.</p>
                    </div>
                </div>
            </section>

            <section class="survey-panel">
                <form id="survey-form" class="survey-form">
                    <div class="form-row">
                        <label for="usage">Primary phone use</label>
                        <select id="usage" name="usage" required>
                            <option value="">Select one</option>
                            <option value="creator">Content creation and photography</option>
                            <option value="gaming">Gaming and performance</option>
                            <option value="business">Work and productivity</option>
                            <option value="student">Student and daily essentials</option>
                            <option value="minimal">Messaging and light apps</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <label>Budget range</label>
                        <div class="option-grid">
                            <label class="option-card">
                                <input type="radio" name="budget" value="value" required>
                                <span>Value</span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="budget" value="mid" required>
                                <span>Mid tier</span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="budget" value="premium" required>
                                <span>Premium</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <label>Top priority</label>
                        <div class="option-grid">
                            <label class="option-card">
                                <input type="radio" name="priority" value="camera" required>
                                <span>Camera</span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="priority" value="battery" required>
                                <span>Battery life</span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="priority" value="performance" required>
                                <span>Performance</span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="priority" value="portability" required>
                                <span>Portability</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <label for="os">OS preference</label>
                        <select id="os" name="os" required>
                            <option value="">Select one</option>
                            <option value="android">Android</option>
                            <option value="ios">iOS</option>
                            <option value="flexible">Flexible</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary">Get recommendation</button>
                </form>

                <div id="survey-result" class="survey-result" aria-live="polite">
                    <h2>Your PRISM Match</h2>
                    <p>Complete the survey to see tailored recommendations.</p>
                </div>
            </section>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>
