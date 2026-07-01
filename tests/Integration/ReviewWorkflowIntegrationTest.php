<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class ReviewWorkflowIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_review@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();
        $secret = $this->create2faUser($this->email, $this->password);
        $this->loginWith2fa($this->email, $this->password, $secret);
    }

    public function testLoggedInUserCanSubmitReview(): void
    {
        $conn = $this->db();
        $productId = (int)$conn->query("SELECT product_id FROM product LIMIT 1")->fetch_assoc()['product_id'];

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $title = 'PHPUnit Review ' . bin2hex(random_bytes(4));
        $body = 'This review was created by an automated integration test.';

        $response = $this->postForm('/review_process.php', [
            'csrf_token' => $csrf,
            'action' => 'create_review',
            'product_id' => $productId,
            'rating' => 5,
            'title' => $title,
            'body' => $body,
        ]);

        $data = $this->json($response);

        $this->assertTrue($data['success'], $data['message'] ?? 'Review submission failed');

        $stmt = $conn->prepare("SELECT review_id, rating, title, body FROM reviews WHERE title = ?");
        $stmt->bind_param('s', $title);
        $stmt->execute();
        $review = $stmt->get_result()->fetch_assoc();

        $this->assertNotFalse($review);
        $this->assertSame(5, (int)$review['rating']);
        $this->assertSame($title, $review['title']);
        $this->assertSame($body, $review['body']);

        $conn->query("DELETE FROM reviews WHERE review_id = " . (int)$review['review_id']);
        $conn->close();
    }

    public function testReviewRejectsInvalidRating(): void
    {
        $conn = $this->db();
        $productId = (int)$conn->query("SELECT product_id FROM product LIMIT 1")->fetch_assoc()['product_id'];

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/review_process.php', [
            'csrf_token' => $csrf,
            'action' => 'create_review',
            'product_id' => $productId,
            'rating' => 9,
            'title' => 'Invalid Rating',
            'body' => 'Invalid rating test.',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $conn->close();
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}