<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cartFunctions.php';

final class CartFunctionIntegrationTest extends TestCase
{
    public function testGetProductByIdReturnsSeededProduct(): void
    {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);

        if ($conn->connect_error) {
            $this->fail('Database connection failed: ' . $conn->connect_error);
        }

        $result = $conn->query("SELECT product_id FROM product LIMIT 1");
        $this->assertGreaterThan(0, $result->num_rows);

        $productId = (int) $result->fetch_assoc()['product_id'];

        $product = getProductById($productId);

        $this->assertIsArray($product);
        $this->assertSame($productId, (int) $product['product_id']);
        $this->assertArrayHasKey('model', $product);
        $this->assertArrayHasKey('price', $product);

        $conn->close();
    }

    public function testRetrieveCartDetailsReturnsArrayForGuestSession(): void
    {
        $_SESSION['cart_items'] = [
            [
                'product_id' => 1,
                'model' => 'Test Phone',
                'quantity' => 1,
                'price' => 999,
                'total_price' => 999,
            ],
        ];

        $cartItems = retrieveCartDetails(null);

        $this->assertIsArray($cartItems);
        $this->assertCount(1, $cartItems);
        $this->assertSame('Test Phone', $cartItems[0]['model']);
    }
}