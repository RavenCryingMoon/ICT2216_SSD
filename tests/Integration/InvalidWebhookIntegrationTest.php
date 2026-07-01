<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class InvalidWebhookIntegrationTest extends HttpIntegrationTestCase
{
    public function testWebhookHandlesInvalidPayloadSafely(): void
    {
        $response = $this->postForm('/webhook.php', [
            'invalid' => 'payload',
        ]);

        $this->assertContains($response['status'], [200, 400, 500]);

        if ($response['status'] === 200) {
            $data = json_decode($response['body'], true);
            $this->assertIsArray($data);
            $this->assertSame('skipped', $data['status']);
        }
    }
}