<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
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

            <div class="animated-bg">
                <img src="images/Linkify_brand_black.png" alt="Linkify_brand_black" class="logo">
            </div>
            <div class="banner-section">
                <div class="banner-item">
                    <img src="images/samsungbanner.png" alt="Samsung Galaxy S25 Ultra" class="banner-img">
                    <a href="brands.php?brand=samsung" class="banner-btn">View Samsung Phones</a>
                </div>
                <div class="banner-item">
                    <img src="images/huaweibanner.png" alt="Huawei Mate XT" class="banner-img">
                    <a href="brands.php?brand=huawei" class="banner-btn">View Huawei Phones</a>
                </div>
                <div class="banner-item">
                    <img src="images/applebanner.png" alt="iPhone 16e" class="banner-img">
                    <a href="brands.php?brand=apple" class="banner-btn">View Apple Phones</a>
                </div>
            </div>

        </div>
    </main>
    <?php
    include "inc/footer.php";
    ?>
</body>

</html>