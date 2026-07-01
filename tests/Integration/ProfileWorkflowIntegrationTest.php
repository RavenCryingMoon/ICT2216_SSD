<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class ProfileWorkflowIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_profile@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();

        $secret = $this->create2faUser($this->email, $this->password);
        $this->loginWith2fa($this->email, $this->password, $secret);
    }

    public function testLoggedInUserCanUpdateProfile(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/edit_profile.php', [
            'csrf_token' => $csrf,
            'firstName' => 'Updated',
            'lastName' => 'Profile',
            'phone' => '+6512345678',
        ]);

        $data = $this->json($response);

        $this->assertTrue($data['success']);
        $this->assertSame('Profile updated successfully', $data['message']);

        $conn = $this->db();
        $stmt = $conn->prepare("SELECT first_name, last_name, phone FROM users WHERE email = ?");
        $stmt->bind_param('s', $this->email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        $this->assertSame('Updated', $user['first_name']);
        $this->assertSame('Profile', $user['last_name']);
        $this->assertSame('+6512345678', $user['phone']);

        $conn->close();
    }

    public function testProfileRejectsInvalidFirstName(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/edit_profile.php', [
            'csrf_token' => $csrf,
            'firstName' => 'Bad123',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('First name must contain only letters and spaces', $data['message']);
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}