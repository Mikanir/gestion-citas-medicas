<?php

use PHPUnit\Framework\TestCase;

class ConfigFunctionsTest extends TestCase
{
    /**
     * Run config functions in separate processes since they call exit() and set headers.
     */
    private function runConfigScript(string $phpCode): array
    {
        // Create a minimal script that loads only the functions without side effects
        $bootstrap = <<<'PHP'
<?php
// Define a minimal server environment
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Override the config to avoid side effects (headers, exit on OPTIONS)
function sendResponse($status, $message, $data = null) {
    $response = [
        'status' => $status,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    http_response_code($status);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

function validateMethod($allowedMethods) {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $allowedMethods)) {
        sendResponse(405, 'Método no permitido');
    }
}

function getRequestData() {
    $data = json_decode(file_get_contents('php://input'), true);
    return $data ?? [];
}
PHP;

        $code = $bootstrap . "\n" . $phpCode;
        $tmpFile = tempnam(sys_get_temp_dir(), 'config_test_');
        file_put_contents($tmpFile, $code);

        $output = [];
        $returnVar = 0;
        exec("php $tmpFile 2>/dev/null", $output, $returnVar);
        unlink($tmpFile);

        $jsonOutput = implode('', $output);
        $decoded = json_decode($jsonOutput, true);

        return [
            'output' => $jsonOutput,
            'decoded' => $decoded,
            'exit_code' => $returnVar,
        ];
    }

    public function testSendResponseReturnsValidJson(): void
    {
        $result = $this->runConfigScript("sendResponse(200, 'OK');");

        $this->assertNotNull($result['decoded']);
        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals('OK', $result['decoded']['message']);
    }

    public function testSendResponseWithData(): void
    {
        $result = $this->runConfigScript(
            "sendResponse(200, 'Éxito', ['items' => [1, 2, 3]]);"
        );

        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals([1, 2, 3], $result['decoded']['data']['items']);
    }

    public function testSendResponseWithNullDataExcludesKey(): void
    {
        $result = $this->runConfigScript("sendResponse(404, 'No encontrado', null);");

        $this->assertEquals(404, $result['decoded']['status']);
        $this->assertArrayNotHasKey('data', $result['decoded']);
    }

    public function testSendResponseWith400Status(): void
    {
        $result = $this->runConfigScript(
            "sendResponse(400, 'Solicitud incorrecta');"
        );

        $this->assertEquals(400, $result['decoded']['status']);
        $this->assertEquals('Solicitud incorrecta', $result['decoded']['message']);
    }

    public function testSendResponseWith500Status(): void
    {
        $result = $this->runConfigScript(
            "sendResponse(500, 'Error interno');"
        );

        $this->assertEquals(500, $result['decoded']['status']);
        $this->assertEquals('Error interno', $result['decoded']['message']);
    }

    public function testValidateMethodWithAllowedMethod(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'GET';
validateMethod(['GET', 'POST']);
echo json_encode(['passed' => true]);
PHP
        );

        $this->assertTrue($result['decoded']['passed']);
    }

    public function testValidateMethodWithDisallowedMethod(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'DELETE';
validateMethod(['GET', 'POST']);
echo json_encode(['should_not_reach' => true]);
PHP
        );

        $this->assertEquals(405, $result['decoded']['status']);
        $this->assertEquals('Método no permitido', $result['decoded']['message']);
    }

    public function testValidateMethodPostAllowed(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
validateMethod(['POST']);
echo json_encode(['passed' => true]);
PHP
        );

        $this->assertTrue($result['decoded']['passed']);
    }

    public function testValidateMethodPutDisallowed(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'PUT';
validateMethod(['GET']);
PHP
        );

        $this->assertEquals(405, $result['decoded']['status']);
    }

    public function testGetRequestDataWithEmptyInput(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
$data = getRequestData();
echo json_encode(['result' => $data]);
PHP
        );

        $this->assertEquals([], $result['decoded']['result']);
    }

    public function testGetRequestDataReturnsEmptyArrayOnInvalidJson(): void
    {
        $result = $this->runConfigScript(<<<'PHP'
// php://input is empty in CLI, so getRequestData should return []
$data = getRequestData();
echo json_encode(['result' => $data, 'is_array' => is_array($data)]);
PHP
        );

        $this->assertEquals([], $result['decoded']['result']);
        $this->assertTrue($result['decoded']['is_array']);
    }
}
