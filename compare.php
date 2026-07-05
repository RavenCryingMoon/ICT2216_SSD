<?php
require_once "session_manager.php"; // start session so the CSRF token meta is emitted for the auth modals
include "product_db.php";

// Fetch all products for comparison
$query = "SELECT * FROM product";
$result = mysqli_query($conn, $query);

if (!$result) {
    error_log("Compare page query failed: " . mysqli_error($conn));
    die("An error occurred. Please try again later.");
}

// Store products in an array
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['specs'] = json_decode($row['specs'], true); // Decode specs JSON
    $products[] = $row;
}

$phone1 = null;
$phone2 = null;

if (isset($_GET['phone1']) && isset($_GET['phone2'])) {
    $phone1_id = $_GET['phone1'];
    $phone2_id = $_GET['phone2'];

    // Find the selected phones in the products array
    foreach ($products as $product) {
        if ($product['product_id'] == $phone1_id) {
            $phone1 = $product;
        }
        if ($product['product_id'] == $phone2_id) {
            $phone2 = $product;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/compare.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <div class="content">
            <h1>Compare Phones</h1>
            <p class="compare-intro">
                PRISM Spec Compare lets you line up pricing and hardware details side by side before you buy.
            </p>
            <form method="GET" action="compare.php">
                <label for="phone1">Select Phone 1:</label>
                <select name="phone1" id="phone1" required>
                    <option value="">-- Select a Phone --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo htmlspecialchars($product['product_id']); ?>">
                            <?php echo htmlspecialchars($product['brand'] . ' ' . $product['model']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="phone2">Select Phone 2:</label>
                <select name="phone2" id="phone2" required>
                    <option value="">-- Select a Phone --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo htmlspecialchars($product['product_id']); ?>">
                            <?php echo htmlspecialchars($product['brand'] . ' ' . $product['model']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Compare</button>
            </form>

            <?php if ($phone1 && $phone2): ?>
                <div class="table-responsive">
                    <table class="comparison-table">
                        <thead>
                            <tr>
                                <th>Feature</th>
                                <th><?php echo htmlspecialchars($phone1['brand'] . ' ' . $phone1['model']); ?></th>
                                <th><?php echo htmlspecialchars($phone2['brand'] . ' ' . $phone2['model']); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Price</td>
                                <td><?php echo '$' . number_format($phone1['price'], 2); ?></td>
                                <td><?php echo '$' . number_format($phone2['price'], 2); ?></td>
                            </tr>
                            <?php foreach ($phone1['specs'] as $key => $value): ?>
                                <?php
                                    $value2 = $phone2['specs'][$key] ?? 'N/A';
                                    $displayValue = is_array($value) ? implode(', ', $value) : $value;
                                    $displayValue2 = is_array($value2) ? implode(', ', $value2) : $value2;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($key); ?></td>
                                    <td><?php echo htmlspecialchars($displayValue); ?></td>
                                    <td><?php echo htmlspecialchars($displayValue2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif (isset($_GET['phone1']) && isset($_GET['phone2'])): ?>
                <p>Invalid phone selection. Please try again.</p>
            <?php endif; ?>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>