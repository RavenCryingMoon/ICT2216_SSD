<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class ForumWorkflowIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_forum@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();
        $secret = $this->create2faUser($this->email, $this->password);
        $this->loginWith2fa($this->email, $this->password, $secret);
    }

    public function testLoggedInUserCanCreateForumPost(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $title = 'PHPUnit Forum Post ' . bin2hex(random_bytes(4));
        $body = 'This forum post was created by an automated integration test.';

        $response = $this->postForm('/forum_process.php', [
            'csrf_token' => $csrf,
            'action' => 'createpost',
            'title' => $title,
            'body' => $body,
            'category' => 'General Discussion',
        ]);

        $data = $this->json($response);

        $this->assertTrue($data['success'], $data['message'] ?? 'Forum post failed');

        $conn = $this->db();
        $stmt = $conn->prepare("SELECT post_id, title, body FROM forum_posts WHERE title = ?");
        $stmt->bind_param('s', $title);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();

        $this->assertNotFalse($post);
        $this->assertSame($title, $post['title']);
        $this->assertSame($body, $post['body']);

        $conn->query("DELETE FROM forum_posts WHERE post_id = " . (int)$post['post_id']);
        $conn->close();
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}