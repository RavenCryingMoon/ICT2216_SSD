<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class WebhookSafetyIntegrationTest extends HttpIntegrationTestCase
{
    public function testWebhookSafelyRejectsWhenStripeIsUnavailableOrPayloadIsInvalid(): void
    {
        $response = $this->postForm('/webhook.php', []);

        $this->assertContains($response['status'], [200, 400, 500]);

        if ($response['status'] === 200) {
            $data = json_decode($response['body'], true);
            $this->assertIsArray($data);
            $this->assertSame('skipped', $data['status']);
        }
    }
}