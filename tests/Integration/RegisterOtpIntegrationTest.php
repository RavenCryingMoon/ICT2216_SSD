<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class RegisterOtpIntegrationTest extends HttpIntegrationTestCase
{
    public function testRegisterOtpRejectsWhenNoPendingRegistrationExists(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/verify_register_otp.php', [
            'csrf_token' => $csrf,
            'otp' => '123456',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('No pending registration', $data['message']);
    }
}