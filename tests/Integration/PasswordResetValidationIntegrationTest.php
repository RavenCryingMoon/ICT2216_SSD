<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class PasswordResetValidationIntegrationTest extends HttpIntegrationTestCase
{
    public function testResetPasswordRejectsUnauthorizedRequest(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/resetPassword_process.php', [
            'csrf_token' => $csrf,
            'new-password' => 'NewTest1234',
            'confirm-password' => 'NewTest1234',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Unauthorized reset attempt', $data['message']);
    }

    public function testResetPasswordRejectsWeakPassword(): void
    {
        $this->get('/support.php');
        $_SESSION['reset_authorized_email'] = 'phpunit_reset@example.com';

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/resetPassword_process.php', [
            'csrf_token' => $csrf,
            'new-password' => 'weak',
            'confirm-password' => 'weak',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
    }
}