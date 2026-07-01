<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class ForumReplyDeleteIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_forum_reply@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();

        $secret = $this->create2faUser($this->email, $this->password);
        $this->loginWith2fa($this->email, $this->password, $secret);
    }

    public function testLoggedInUserCanCreateReplyFetchRepliesAndDeleteOwnPost(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $title = 'PHPUnit Reply Post ' . bin2hex(random_bytes(4));
        $body = 'This forum post is used for reply testing.';

        $createPost = $this->postForm('/forum_process.php', [
            'csrf_token' => $csrf,
            'action' => 'createpost',
            'title' => $title,
            'body' => $body,
            'category' => 'General Discussion',
        ]);

        $postData = $this->json($createPost);
        $this->assertTrue($postData['success']);

        $publicId = $postData['public_id'];
        $replyBody = 'This reply was created by PHPUnit.';

        $createReply = $this->postForm('/forum_process.php', [
            'csrf_token' => $csrf,
            'action' => 'createreply',
            'public_id' => $publicId,
            'body' => $replyBody,
        ]);

        $replyData = $this->json($createReply);
        $this->assertTrue($replyData['success']);
        $this->assertSame($replyBody, $replyData['reply']['body']);

        $conn = $this->db();
        $stmt = $conn->prepare("SELECT post_id FROM forum_posts WHERE public_id = ?");
        $stmt->bind_param('s', $publicId);
        $stmt->execute();
        $postId = (int) $stmt->get_result()->fetch_assoc()['post_id'];

        $replies = $this->get('/forum_process.php?action=getreplies&post_id=' . $postId);
        $replyList = $this->json($replies);

        $this->assertTrue($replyList['success']);
        $this->assertGreaterThanOrEqual(1, count($replyList['replies']));

        $delete = $this->postForm('/forum_process.php', [
            'csrf_token' => $csrf,
            'action' => 'deletepost',
            'public_id' => $publicId,
        ]);

        $deleteData = $this->json($delete);
        $this->assertTrue($deleteData['success']);

        $stmt = $conn->prepare("SELECT COUNT(*) FROM forum_posts WHERE public_id = ?");
        $stmt->bind_param('s', $publicId);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];

        $this->assertSame(0, $count);

        $conn->close();
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}