<?php

require __DIR__ . "/vendor/autoload.php";
\Stripe\Stripe::setApiKey("sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK");

header("Content-Type: application/json");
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
        "description" => "Payment for " . $_GET["item_name"]
    ]);

    echo json_encode(["success" => true]);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}

?>
