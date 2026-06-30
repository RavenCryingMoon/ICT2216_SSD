<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class RegistrationWorkflowIntegrationTest extends HttpIntegrationTestCase
{
    public function testRegistrationRejectsInvalidEmail(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/process_register.php', [
            'csrf_token' => $csrf,
            'register-fname' => 'Test',
            'register-lname' => 'User',
            'register-email' => 'invalid-email',
            'register-password' => 'Test1234',
            'confirm-register-password' => 'Test1234',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Invalid email format', $data['message']);
    }

    public function testRegistrationRejectsWeakPassword(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/process_register.php', [
            'csrf_token' => $csrf,
            'register-fname' => 'Test',
            'register-lname' => 'User',
            'register-email' => 'phpunit_register@example.com',
            'register-password' => 'weak',
            'confirm-register-password' => 'weak',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Password must be at least 8 characters', $data['message']);
    }
}