<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class ResetOtpIntegrationTest extends HttpIntegrationTestCase
{
    public function testResetOtpRejectsInvalidSessionState(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/verify_reset_2fa.php', [
            'csrf_token' => $csrf,
            'code' => '123456',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Invalid session state', $data['message']);
    }
}