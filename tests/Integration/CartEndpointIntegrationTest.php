<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class CartEndpointIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_cart_endpoint@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();

        $secret = $this->create2faUser($this->email, $this->password);
        $this->loginWith2fa($this->email, $this->password, $secret);
    }

    public function testLoggedInUserCanIncreaseDecreaseAndRemoveCartItem(): void
    {
        $conn = $this->db();
        $productId = (int) $conn->query("SELECT product_id FROM product LIMIT 1")->fetch_assoc()['product_id'];

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $payload = [
            'product_id' => $productId,
            'action' => 'increase',
            'selected_colour' => 'Black',
            'selected_capacity' => '128GB',
        ];

        $increase1 = $this->postJson('/update_cart.php', $payload, $csrf);
        $this->assertTrue($this->json($increase1)['success']);

        $increase2 = $this->postJson('/update_cart.php', $payload, $csrf);
        $this->assertTrue($this->json($increase2)['success']);

        $stmt = $conn->prepare("
            SELECT ci.product_quantity
            FROM cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            JOIN users u ON c.user_id = u.user_id
            WHERE u.email = ? AND ci.product_id = ?
        ");
        $stmt->bind_param('si', $this->email, $productId);
        $stmt->execute();
        $qty = (int) $stmt->get_result()->fetch_assoc()['product_quantity'];
        $this->assertSame(2, $qty);

        $payload['action'] = 'decrease';
        $decrease = $this->postJson('/update_cart.php', $payload, $csrf);
        $this->assertTrue($this->json($decrease)['success']);

        $payload['action'] = 'remove';
        $remove = $this->postJson('/update_cart.php', $payload, $csrf);
        $this->assertTrue($this->json($remove)['success']);

        $stmt = $conn->prepare("
            SELECT COUNT(*)
            FROM cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            JOIN users u ON c.user_id = u.user_id
            WHERE u.email = ? AND ci.product_id = ?
        ");
        $stmt->bind_param('si', $this->email, $productId);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];

        $this->assertSame(0, $count);

        $conn->close();
    }

    public function testCartRejectsInvalidProduct(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postJson('/update_cart.php', [
            'product_id' => 99999999,
            'action' => 'increase',
            'selected_colour' => 'Black',
            'selected_capacity' => '128GB',
        ], $csrf);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertSame('Product not found', $data['message']);
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}