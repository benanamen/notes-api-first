<?php
namespace App\Tests;

use PHPUnit\Framework\TestCase;

class SimpleApiContractTest extends TestCase
{
    private string $baseUrl = 'https://notes-api-first.test';

    public function testApiEndpointsReturnExpectedStructure(): void
    {
        $tests = [
            ['GET', '/notes', 200, 'array'],
            ['POST', '/notes', 201, 'object'],
            ['GET', '/notes/1', 200, 'object'],
            ['PUT', '/notes/1', 200, 'object'],
            ['DELETE', '/notes/1', 204, 'empty'],
        ];

        foreach ($tests as [$method, $path, $expectedStatus, $expectedType]) {
            $response = $this->makeRequest($method, $path);
            $this->assertEquals($expectedStatus, $response['status'], "$method $path returned status {$response['status']}, expected $expectedStatus");

            if ($expectedType === 'array') {
                $this->assertIsArray($response['body'], "$method $path should return array");
            } elseif ($expectedType === 'object') {
                $this->assertIsArray($response['body'], "$method $path should return object");
                $this->assertArrayHasKey('id', $response['body'], "Response should have id field");
                $this->assertArrayHasKey('title', $response['body'], "Response should have title field");
                $this->assertArrayHasKey('body', $response['body'], "Response should have body field");
            } elseif ($expectedType === 'empty') {
                $this->assertEmpty($response['body'], "$method $path should return empty response");
            }
        }
    }

    private function makeRequest(string $method, string $path): array
    {
        $contextOptions = [
            'http' => [
                'method' => $method,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ];

        if ($method === 'POST' || $method === 'PUT') {
            $requestBody = json_encode(['title' => 'Test Note', 'body' => 'Test Content']);
            $contextOptions['http']['header'] =
                "Content-Type: application/json\r\n" .
                "Accept: application/json\r\n" .
                "Content-Length: " . strlen($requestBody) . "\r\n";
            $contextOptions['http']['content'] = $requestBody;
        }

        $url = $this->baseUrl . $path;
        $responseBody = @file_get_contents($url, false, stream_context_create($contextOptions));

        return [
            'status' => $this->getStatusCodeFromHeaders($http_response_header),
            'body' => $responseBody ? json_decode($responseBody, true) : null
        ];
    }

    private function getStatusCodeFromHeaders(array $headers): int
    {
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $headers[0], $matches);
        return (int) ($matches[1] ?? 500);
    }
}
