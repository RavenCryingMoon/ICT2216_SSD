<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class SupportWorkflowIntegrationTest extends HttpIntegrationTestCase
{
    public function testSupportTicketSubmissionCreatesDatabaseRecord(): void
    {
        $conn = $this->db();

        $email = 'phpunit_support@example.com';
        $subject = 'PHPUnit Support Ticket ' . bin2hex(random_bytes(4));
        $message = 'This ticket was created by an automated integration test.';

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/support_process.php', [
            'csrf_token' => $csrf,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
        ]);

        $this->assertSame(200, $response['status']);

        $stmt = $conn->prepare("SELECT public_token, email, subject, message FROM support_tickets WHERE subject = ?");
        $stmt->bind_param('s', $subject);
        $stmt->execute();

        $result = $stmt->get_result();
        $ticket = $result->fetch_assoc();

        $this->assertNotFalse($ticket);
        $this->assertSame($email, $ticket['email']);
        $this->assertSame($subject, $ticket['subject']);
        $this->assertSame($message, $ticket['message']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $ticket['public_token']);

        $delete = $conn->prepare("DELETE FROM support_tickets WHERE subject = ?");
        $delete->bind_param('s', $subject);
        $delete->execute();

        $conn->close();
    }

    public function testSupportTicketRejectsInvalidEmail(): void
    {
        $conn = $this->db();

        $subject = 'Invalid Email Ticket ' . bin2hex(random_bytes(4));

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $this->postForm('/support_process.php', [
            'csrf_token' => $csrf,
            'email' => 'not-an-email',
            'subject' => $subject,
            'message' => 'This should not be inserted.',
        ]);

        $stmt = $conn->prepare("SELECT COUNT(*) FROM support_tickets WHERE subject = ?");
        $stmt->bind_param('s', $subject);
        $stmt->execute();

        $count = (int) $stmt->get_result()->fetch_row()[0];

        $this->assertSame(0, $count);

        $conn->close();
    }
}