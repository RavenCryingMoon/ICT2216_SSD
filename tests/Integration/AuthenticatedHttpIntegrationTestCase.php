<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/HttpIntegrationTestCase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use OTPHP\TOTP;

abstract class AuthenticatedHttpIntegrationTestCase extends HttpIntegrationTestCase
{
    protected function create2faUser(string $email, string $password, string $role = 'user'): string
    {
        $conn = $this->db();

        $this->deleteUserByEmail($email);

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $secret = TOTP::create()->getSecret();

        $stmt = $conn->prepare(
            "INSERT INTO users (first_name, last_name, email, password, role, failed_login_attempts, locked_until)
             VALUES ('PHPUnit', 'User', ?, ?, ?, 0, NULL)"
        );
        $stmt->bind_param('sss', $email, $hash, $role);
        $stmt->execute();
        $userId = $stmt->insert_id;

        $stmt2fa = $conn->prepare("INSERT INTO user_2fa (user_id, totp_secret, is_enabled) VALUES (?, ?, 1)");
        $stmt2fa->bind_param('is', $userId, $secret);
        $stmt2fa->execute();

        $conn->close();

        return $secret;
    }

    protected function loginWith2fa(string $email, string $password, string $secret): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $login = $this->postForm('/login_process.php', [
            'csrf_token' => $csrf,
            'login-email' => $email,
            'login-password' => $password,
        ]);

        $data = $this->json($login);

        $this->assertTrue($data['success']);
        $this->assertTrue($data['require_2fa'] ?? false);

        $verifyPage = $this->get('/verify_2fa.php');
        $verifyCsrf = $this->extractCsrfToken($verifyPage['body']);

        $totp = TOTP::create($secret);
        $code = $totp->now();

        $verify = $this->postForm('/verify_2fa.php', [
            'csrf_token' => $verifyCsrf,
            'totp_code' => $code,
        ]);

        $this->assertContains($verify['status'], [200, 302]);
    }

    protected function deleteUserByEmail(string $email): void
    {
        $conn = $this->db();

        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $userId = (int) $row['user_id'];

            $conn->query("DELETE FROM user_2fa_backup_codes WHERE user_id = $userId");
            $conn->query("DELETE FROM user_2fa WHERE user_id = $userId");
            $conn->query("DELETE FROM reviews WHERE user_id = $userId");
            $conn->query("DELETE FROM forum_replies WHERE user_id = $userId");
            $conn->query("DELETE FROM forum_posts WHERE user_id = $userId");
            $conn->query("DELETE FROM cart_items WHERE user_id = $userId");
            $conn->query("DELETE FROM cart WHERE user_id = $userId");
            $conn->query("DELETE FROM users WHERE user_id = $userId");
        }

        $conn->close();
    }
}