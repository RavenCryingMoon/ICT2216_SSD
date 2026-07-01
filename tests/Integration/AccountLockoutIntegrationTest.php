<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class AccountLockoutIntegrationTest extends HttpIntegrationTestCase
{
    private string $email = 'phpunit_lockout@example.com';
    private string $password = 'Test1234';

    protected function setUp(): void
    {
        parent::setUp();

        $conn = $this->db();
        $conn->query("DELETE FROM users WHERE email = '{$this->email}'");

        $hash = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare(
            "INSERT INTO users (first_name, last_name, email, password, role, failed_login_attempts, locked_until)
             VALUES ('PHPUnit', 'Lockout', ?, ?, 'user', 0, NULL)"
        );
        $stmt->bind_param('ss', $this->email, $hash);
        $stmt->execute();

        $conn->close();
    }

    public function testAccountLocksAfterFiveFailedLogins(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $lastResponse = [];

        for ($i = 0; $i < 5; $i++) {
            $response = $this->postForm('/login_process.php', [
                'csrf_token' => $csrf,
                'login-email' => $this->email,
                'login-password' => 'WrongPassword123',
            ]);

            $lastResponse = $this->json($response);
        }

        $this->assertFalse($lastResponse['success']);
        $this->assertTrue($lastResponse['locked'] ?? false);

        $conn = $this->db();
        $stmt = $conn->prepare("SELECT locked_until FROM users WHERE email = ?");
        $stmt->bind_param('s', $this->email);
        $stmt->execute();
        $lockedUntil = $stmt->get_result()->fetch_assoc()['locked_until'];

        $this->assertNotEmpty($lockedUntil);

        $conn->close();
    }

    protected function tearDown(): void
    {
        $conn = $this->db();
        $conn->query("DELETE FROM users WHERE email = '{$this->email}'");
        $conn->close();

        parent::tearDown();
    }
}