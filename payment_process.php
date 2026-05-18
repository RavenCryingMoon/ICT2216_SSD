<?php
/**
 * Legacy Stripe token-based payment handler.
 * Only active if Stripe is configured.
 */
require __DIR__ . "/config.php";
require __DIR__ . "/vendor/autoload.php";

header("Content-Type: application/json");

if (!isStripeConfigured()) {
    echo json_encode(["error" => "Payment processing is not available. Please use checkout instead."]);
    exit;
}

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input["token"]) || !isset($input["amount"])) {
    echo json_encode(["error" => "Invalid request"]);
    exit;
}

try {
    $charge = \Stripe\Charge::create([
        "amount" => $input["amount"],
        "currency" => "sgd",
        "source" => $input["token"],
        "description" => "Payment for " . ($_GET["item_name"] ?? "PRISM Order")
    ]);
    echo json_encode(["success" => true]);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
