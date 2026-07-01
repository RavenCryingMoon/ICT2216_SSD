<?php

use PHPUnit\Framework\TestCase;

abstract class HttpIntegrationTestCase extends TestCase
{
    protected string $baseUrl;
    protected string $cookieFile;

    protected function setUp(): void
    {
        $this->baseUrl = rtrim(getenv('PRISM_BASE_URL') ?: 'https://ict2216_ssd-web-1', '/');
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'prism_cookie_');
    }

    protected function tearDown(): void
    {
        if (is_file($this->cookieFile)) {
            unlink($this->cookieFile);
        }
    }

    protected function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    protected function postForm(string $path, array $data): array
    {
        return $this->request('POST', $path, $data);
    }

    protected function request(string $method, string $path, array $data = []): array
    {
        $ch = curl_init($this->baseUrl . $path);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 10,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => $body,
            'error' => $error,
        ];
    }

    protected function extractCsrfToken(string $html): string
    {
        preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);

        $this->assertNotEmpty($matches[1] ?? '', 'CSRF token not found in page HTML');

        return $matches[1];
    }

    protected function json(array $response): array
    {
        $data = json_decode($response['body'], true);

        $this->assertIsArray($data, 'Response is not valid JSON: ' . $response['body']);

        return $data;
    }
    protected function postJson(string $path, array $data, string $csrfToken): array
    {
        $ch = curl_init($this->baseUrl . $path);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-CSRF-Token: ' . $csrfToken,
             ],
        ]);

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'status' => $status,
        'body' => $body,
        'error' => $error,
    ];
}
    protected function db(): mysqli
    {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);

        if ($conn->connect_error) {
            $this->fail('Database connection failed: ' . $conn->connect_error);
        }

        return $conn;
    }
}