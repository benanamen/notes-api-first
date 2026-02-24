<?php
namespace App\Tests;

use cebe\openapi\Reader;
use cebe\openapi\spec\OpenApi;
use PHPUnit\Framework\TestCase;

class ApiContractTest extends TestCase
{
    private OpenApi $openApi;
    private string $baseUrl = 'https://notes-api-first.test';

    protected function setUp(): void
    {
        $specPath = __DIR__ . '/../docs/openapi.yaml';

        if (!file_exists($specPath)) {
            $this->fail("OpenAPI spec file not found: " . $specPath);
        }

        $this->openApi = Reader::readFromYamlFile($specPath);

        // DEBUG: Let's see what paths are actually loaded from the YAML
        echo "Loaded paths from YAML:\n";
        foreach ($this->openApi->paths as $path => $pathItem) {
            echo " - $path\n";
            foreach ($pathItem->getOperations() as $method => $operation) {
                echo "   - $method: " . ($operation->summary ?? 'No summary') . "\n";
            }
        }
        echo "\n";
    }

    /**
     * Test the root endpoint
     */
    public function testRootEndpoint(): void
    {
        $this->testEndpoint('/notes', 'GET');
    }

    /**
     * Test getting all notes
     */
    public function testGetAllNotes(): void
    {
        $this->testEndpoint('/notes', 'GET');
    }

    /**
     * Test creating a note
     */
    public function testCreateNote(): void
    {
        $this->testEndpoint('/notes', 'POST');
    }

    /**
     * Test getting a single note
     */
    public function testGetNote(): void
    {
        $this->testEndpoint('/notes/1', 'GET');
    }

    /**
     * Test updating a note
     */
    public function testUpdateNote(): void
    {
        $this->testEndpoint('/notes/1', 'PUT');
    }

    /**
     * Test deleting a note
     */
    public function testDeleteNote(): void
    {
        $this->testEndpoint('/notes/1', 'DELETE');
    }

    /**
     * Helper method to test an endpoint
     */
    private function testEndpoint(string $path, string $method): void
    {
        if (!$this->isOperationDefined($path, $method)) {
            $this->markTestSkipped("Operation $method $path is not defined in the OpenAPI spec.");
        }

        $url = $this->baseUrl . $path;

        $contextOptions = [
            'http' => [
                'method' => $method,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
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

        $context = stream_context_create($contextOptions);
        $responseBody = @file_get_contents($url, false, $context);

        if ($responseBody === false) {
            $error = error_get_last();
            $this->fail("Failed to make request to $method $url. Error: " . ($error['message'] ?? 'Unknown error'));
        }

        $statusCode = $this->getStatusCodeFromHeaders($http_response_header);

        $expectedResponse = $this->openApi->paths->getPath($path)->{$method}->responses->getResponse($statusCode);

        if ($expectedResponse && isset($expectedResponse->content['application/json']->schema)) {
            $responseData = json_decode($responseBody, true);
            $isValid = $expectedResponse->content['application/json']->schema->validate($responseData);
            $this->assertTrue($isValid, "Response for $method $path (HTTP $statusCode) does not match the schema. Response body: " . $responseBody);
        }
    }

    private function isOperationDefined(string $path, string $method): bool
    {
        echo "=== Checking $method $path ===\n";

        $pathItem = $this->openApi->paths->getPath($path);

        if ($pathItem !== null) {
            $operations = $pathItem->getOperations();
            $methodLower = strtolower($method);
            $exists = array_key_exists($methodLower, $operations);
            echo "Method $method " . ($exists ? "EXISTS" : "NOT FOUND") . " in operations: " . implode(', ', array_keys($operations)) . "\n";
            return $exists;
        }

        echo "Path '$path' not found directly.\n";

        // Manual pattern matching for /notes/{id} paths
        if (preg_match('#^/notes/\d+$#', $path) && in_array($method, ['GET', 'PUT', 'DELETE'])) {
            $pathItem = $this->openApi->paths->getPath('/notes/{id}');
            if ($pathItem !== null) {
                $operations = $pathItem->getOperations();
                $methodLower = strtolower($method);
                $exists = array_key_exists($methodLower, $operations);
                echo "Pattern match - Method $method " . ($exists ? "EXISTS" : "NOT FOUND") . " in /notes/{id} operations: " . implode(', ', array_keys($operations)) . "\n";
                return $exists;
            }
        }

        return false;
    }

    private function pathsMatch(string $patternPath, string $requestPath): bool
    {
        // Simple pattern matching: convert {id} to regex
        $patternRegex = preg_quote($patternPath, '#');
        $patternRegex = preg_replace('#\\\\\{[^}]+\\\\\}#', '[^/]+', $patternRegex);
        $patternRegex = '#^' . $patternRegex . '$#';

        return preg_match($patternRegex, $requestPath) === 1;
    }

    private function getStatusCodeFromHeaders(array $headers): int
    {
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $headers[0], $matches);
        return (int) ($matches[1] ?? 500);
    }
}
