<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class AuthWorkflowIntegrationTest extends HttpIntegrationTestCase
{
    private string $email = 'phpunit_login@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();

        $conn = $this->db();

        $conn->query("DELETE FROM user_2fa_backup_codes WHERE user_id IN (SELECT user_id FROM users WHERE email = '{$this->email}')");
        $conn->query("DELETE FROM user_2fa WHERE user_id IN (SELECT user_id FROM users WHERE email = '{$this->email}')");
        $conn->query("DELETE FROM users WHERE email = '{$this->email}'");

        $hash = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare(
            "INSERT INTO users (first_name, last_name, email, password, role, failed_login_attempts, locked_until)
             VALUES ('PHPUnit', 'Login', ?, ?, 'user', 0, NULL)"
        );
        $stmt->bind_param('ss', $this->email, $hash);
        $stmt->execute();

        $conn->close();
    }

    public function testLoginRejectsWrongPassword(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/login_process.php', [
            'csrf_token' => $csrf,
            'login-email' => $this->email,
            'login-password' => 'WrongPassword123',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertSame('Wrong email or password.', $data['message']);
    }

    public function testLoginAcceptsCorrectPasswordAndRequires2faSetup(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/login_process.php', [
            'csrf_token' => $csrf,
            'login-email' => $this->email,
            'login-password' => $this->password,
        ]);

        $data = $this->json($response);

        $this->assertTrue($data['success']);
        $this->assertTrue(($data['require_2fa_setup'] ?? false) || ($data['require_2fa'] ?? false));
    }

    protected function tearDown(): void
    {
        $conn = $this->db();

        $conn->query("DELETE FROM user_2fa_backup_codes WHERE user_id IN (SELECT user_id FROM users WHERE email = '{$this->email}')");
        $conn->query("DELETE FROM user_2fa WHERE user_id IN (SELECT user_id FROM users WHERE email = '{$this->email}')");
        $conn->query("DELETE FROM users WHERE email = '{$this->email}'");

        $conn->close();

        parent::tearDown();
    }
}