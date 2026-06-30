<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/HttpIntegrationTestCase.php';

final class SurveyWorkflowIntegrationTest extends HttpIntegrationTestCase
{
    public function testSurveySubmissionReturnsRecommendationAndStoresResponse(): void
    {
        $conn = $this->db();
        $before = (int) $conn->query("SELECT COUNT(*) FROM survey_responses")->fetch_row()[0];

        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/survey_process.php', [
            'csrf_token' => $csrf,
            'usage' => 'gaming',
            'budget' => 'premium',
            'priority' => 'performance',
            'os' => 'android',
        ]);

        $data = $this->json($response);

        $this->assertTrue($data['success']);
        $this->assertSame('Performance focused', $data['headline']);
        $this->assertSame('performance', $data['priority']);
        $this->assertSame('android', $data['os']);

        $after = (int) $conn->query("SELECT COUNT(*) FROM survey_responses")->fetch_row()[0];

        $this->assertSame($before + 1, $after);

        $conn->close();
    }

    public function testSurveyRejectsInvalidInput(): void
    {
        $page = $this->get('/support.php');
        $csrf = $this->extractCsrfToken($page['body']);

        $response = $this->postForm('/survey_process.php', [
            'csrf_token' => $csrf,
            'usage' => 'invalid',
            'budget' => 'premium',
            'priority' => 'performance',
            'os' => 'android',
        ]);

        $data = $this->json($response);

        $this->assertFalse($data['success']);
        $this->assertSame('Invalid usage value.', $data['message']);
    }
}