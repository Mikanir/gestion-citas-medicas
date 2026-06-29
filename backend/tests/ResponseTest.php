<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../utils/Response.php';

class ResponseTest extends TestCase
{
    /**
     * Since Response methods call exit(), we test them using separate processes.
     * We use a helper script that captures the output.
     */
    private function runResponseMethod(string $phpCode): array
    {
        $code = "<?php require_once '" . __DIR__ . "/../utils/Response.php'; $phpCode";
        $tmpFile = tempnam(sys_get_temp_dir(), 'response_test_');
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

    public function testJsonMethodReturnsCorrectStructure(): void
    {
        $result = $this->runResponseMethod("Response::json(200, 'Test message');");

        $this->assertNotNull($result['decoded']);
        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals('Test message', $result['decoded']['message']);
        $this->assertArrayNotHasKey('data', $result['decoded']);
    }

    public function testJsonMethodWithData(): void
    {
        $result = $this->runResponseMethod(
            "Response::json(200, 'OK', ['key' => 'value']);"
        );

        $this->assertNotNull($result['decoded']);
        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals('OK', $result['decoded']['message']);
        $this->assertEquals(['key' => 'value'], $result['decoded']['data']);
    }

    public function testSuccessMethod(): void
    {
        $result = $this->runResponseMethod("Response::success('Operación exitosa');");

        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals('Operación exitosa', $result['decoded']['message']);
    }

    public function testSuccessMethodWithData(): void
    {
        $result = $this->runResponseMethod(
            "Response::success('OK', ['id' => 1, 'name' => 'Test']);"
        );

        $this->assertEquals(200, $result['decoded']['status']);
        $this->assertEquals(['id' => 1, 'name' => 'Test'], $result['decoded']['data']);
    }

    public function testCreatedMethod(): void
    {
        $result = $this->runResponseMethod("Response::created('Recurso creado');");

        $this->assertEquals(201, $result['decoded']['status']);
        $this->assertEquals('Recurso creado', $result['decoded']['message']);
    }

    public function testCreatedMethodWithData(): void
    {
        $result = $this->runResponseMethod(
            "Response::created('Cita creada', ['id' => 5]);"
        );

        $this->assertEquals(201, $result['decoded']['status']);
        $this->assertEquals('Cita creada', $result['decoded']['message']);
        $this->assertEquals(['id' => 5], $result['decoded']['data']);
    }

    public function testBadRequestMethod(): void
    {
        $result = $this->runResponseMethod("Response::badRequest('Datos inválidos');");

        $this->assertEquals(400, $result['decoded']['status']);
        $this->assertEquals('Datos inválidos', $result['decoded']['message']);
    }

    public function testUnauthorizedMethodDefault(): void
    {
        $result = $this->runResponseMethod("Response::unauthorized();");

        $this->assertEquals(401, $result['decoded']['status']);
        $this->assertEquals('No autorizado', $result['decoded']['message']);
    }

    public function testUnauthorizedMethodCustomMessage(): void
    {
        $result = $this->runResponseMethod("Response::unauthorized('Token expirado');");

        $this->assertEquals(401, $result['decoded']['status']);
        $this->assertEquals('Token expirado', $result['decoded']['message']);
    }

    public function testForbiddenMethodDefault(): void
    {
        $result = $this->runResponseMethod("Response::forbidden();");

        $this->assertEquals(403, $result['decoded']['status']);
        $this->assertEquals('Acceso prohibido', $result['decoded']['message']);
    }

    public function testForbiddenMethodCustomMessage(): void
    {
        $result = $this->runResponseMethod(
            "Response::forbidden('No tienes permisos');"
        );

        $this->assertEquals(403, $result['decoded']['status']);
        $this->assertEquals('No tienes permisos', $result['decoded']['message']);
    }

    public function testNotFoundMethodDefault(): void
    {
        $result = $this->runResponseMethod("Response::notFound();");

        $this->assertEquals(404, $result['decoded']['status']);
        $this->assertEquals('Recurso no encontrado', $result['decoded']['message']);
    }

    public function testNotFoundMethodCustomMessage(): void
    {
        $result = $this->runResponseMethod("Response::notFound('Cita no encontrada');");

        $this->assertEquals(404, $result['decoded']['status']);
        $this->assertEquals('Cita no encontrada', $result['decoded']['message']);
    }

    public function testErrorMethodDefault(): void
    {
        $result = $this->runResponseMethod("Response::error();");

        $this->assertEquals(500, $result['decoded']['status']);
        $this->assertEquals('Error interno del servidor', $result['decoded']['message']);
    }

    public function testErrorMethodCustomMessage(): void
    {
        $result = $this->runResponseMethod(
            "Response::error('Error de base de datos');"
        );

        $this->assertEquals(500, $result['decoded']['status']);
        $this->assertEquals('Error de base de datos', $result['decoded']['message']);
    }

    public function testJsonOutputIsValidJson(): void
    {
        $result = $this->runResponseMethod(
            "Response::json(200, 'Test', ['nested' => ['a' => 1, 'b' => 2]]);"
        );

        $this->assertNotNull($result['decoded'], 'Output should be valid JSON');
        $this->assertIsArray($result['decoded']);
    }

    public function testUnicodeCharactersAreNotEscaped(): void
    {
        $result = $this->runResponseMethod(
            "Response::success('Médico añadido');"
        );

        // JSON_UNESCAPED_UNICODE should keep accented characters as-is
        $this->assertStringContainsString('Médico', $result['output']);
        $this->assertStringContainsString('añadido', $result['output']);
    }

    public function testNullDataIsNotIncluded(): void
    {
        $result = $this->runResponseMethod("Response::json(200, 'OK', null);");

        $this->assertArrayNotHasKey('data', $result['decoded']);
    }

    public function testEmptyArrayDataIsIncluded(): void
    {
        $result = $this->runResponseMethod("Response::json(200, 'OK', []);");

        $this->assertArrayHasKey('data', $result['decoded']);
        $this->assertEquals([], $result['decoded']['data']);
    }
}
