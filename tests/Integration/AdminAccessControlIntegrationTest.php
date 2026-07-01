<?php

require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class AdminAccessControlIntegrationTest extends HttpIntegrationTestCase
{
    public function testGuestCannotAccessAdminDashboard(): void
    {
        $response = $this->get('/dev.php');

        $this->assertContains($response['status'], [200, 302]);
        $this->assertStringNotContainsString('Admin Dashboard', $response['body'] ?? '');
    }
}