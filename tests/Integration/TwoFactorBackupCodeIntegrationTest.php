<?php

require_once __DIR__ . '/AuthenticatedHttpIntegrationTestCase.php';

final class TwoFactorBackupCodeIntegrationTest extends AuthenticatedHttpIntegrationTestCase
{
    private string $email = 'phpunit_backup_2fa@example.com';
    private string $password = 'Test1234';
    private string $backupCode = 'BACKUP123';

    protected function setUp(): void
    {
        parent::setUp();

        $secret = $this->create2faUser($this->email, $this->password);

        $conn = $this->db();
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param('s', $this->email);
        $stmt->execute();
        $userId = (int) $stmt->get_result()->fetch_assoc()['user_id'];

        $hash = password_hash($this->backupCode, PASSWORD_BCRYPT);
        $insert = $conn->prepare("INSERT INTO user_2fa_backup_codes (user_id, code_hash, used) VALUES (?, ?, 0)");
        $insert->bind_param('is', $userId, $hash);
        $insert->execute();

        $conn->close();
    }

    public function testBackupCodeCanComplete2faAndIsMarkedUsed(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $login = $this->postForm('/login_process.php', [
            'csrf_token' => $csrf,
            'login-email' => $this->email,
            'login-password' => $this->password,
        ]);

        $loginData = $this->json($login);
        $this->assertTrue($loginData['success']);
        $this->assertTrue($loginData['require_2fa'] ?? false);

        $verifyPage = $this->get('/verify_2fa.php');
        $verifyCsrf = $this->extractCsrfToken($verifyPage['body']);

        $verify = $this->postForm('/verify_2fa.php', [
            'csrf_token' => $verifyCsrf,
            'totp_code' => $this->backupCode,
        ]);

        $this->assertContains($verify['status'], [200, 302]);

        $conn = $this->db();
        $stmt = $conn->prepare("
            SELECT b.used
            FROM user_2fa_backup_codes b
            JOIN users u ON b.user_id = u.user_id
            WHERE u.email = ?
        ");
        $stmt->bind_param('s', $this->email);
        $stmt->execute();
        $used = (int) $stmt->get_result()->fetch_assoc()['used'];

        $this->assertSame(1, $used);

        $conn->close();
    }

    protected function tearDown(): void
    {
        $this->deleteUserByEmail($this->email);
        parent::tearDown();
    }
}