<?php

use PHPUnit\Framework\TestCase;

final class PublicPagesIntegrationTest extends TestCase
{
    private string $baseUrl;

    protected function setUp(): void
    {
        $this->baseUrl = rtrim(getenv('PRISM_BASE_URL') ?: 'https://ict2216_ssd-web-1', '/');
    }

    private function getPage(string $path): string
    {
        $url = $this->baseUrl . $path;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 10,
        ]);

        $html = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        $this->assertNotFalse($html, "Failed to load URL: $url. Error: $error");
        $this->assertSame(200, $status, "Expected HTTP 200 from $url");

        return $html;
    }

    public function testHomepageLoads(): void
    {
        $html = $this->getPage('/');

        $this->assertStringContainsString('PRISM', $html);
        $this->assertStringContainsString('Shop phones', $html);
    }

    public function testBrandsPageLoads(): void
    {
        $html = $this->getPage('/brands.php');

        $this->assertStringContainsString('All Brands', $html);
    }

    public function testSurveyPageLoads(): void
    {
        $html = $this->getPage('/survey.php');

        $this->assertStringContainsString('PRISM Match', $html);
    }

    public function testSupportPageLoads(): void
    {
        $html = $this->getPage('/support.php');

        $this->assertStringContainsString('Customer Support', $html);
    }
}