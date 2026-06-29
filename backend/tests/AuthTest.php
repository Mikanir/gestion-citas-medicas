<?php

use PHPUnit\Framework\TestCase;

// Define constants before including the auth file
define('JWT_SECRET', 'test_secret_key');
define('JWT_EXPIRATION', 86400);

require_once __DIR__ . '/../middleware/auth.php';

class AuthTest extends TestCase
{
    public function testGenerateJWTReturnsThreePartToken(): void
    {
        $token = generateJWT(1, 'paciente');
        $parts = explode('.', $token);

        $this->assertCount(3, $parts, 'JWT should have 3 parts separated by dots');
    }

    public function testGenerateJWTContainsCorrectPayload(): void
    {
        $userId = 42;
        $rol = 'medico';
        $token = generateJWT($userId, $rol);
        $parts = explode('.', $token);

        $payload = json_decode(base64_decode($parts[1]), true);

        $this->assertEquals($userId, $payload['user_id']);
        $this->assertEquals($rol, $payload['rol']);
        $this->assertArrayHasKey('iat', $payload);
        $this->assertArrayHasKey('exp', $payload);
    }

    public function testGenerateJWTExpirationIsCorrect(): void
    {
        $token = generateJWT(1, 'admin');
        $parts = explode('.', $token);
        $payload = json_decode(base64_decode($parts[1]), true);

        $expectedExp = $payload['iat'] + JWT_EXPIRATION;
        $this->assertEquals($expectedExp, $payload['exp']);
    }

    public function testGenerateJWTHeaderIsHS256(): void
    {
        $token = generateJWT(1, 'paciente');
        $parts = explode('.', $token);

        $header = json_decode(base64_decode($parts[0]), true);

        $this->assertEquals('HS256', $header['alg']);
        $this->assertEquals('JWT', $header['typ']);
    }

    public function testVerifyJWTWithValidToken(): void
    {
        $userId = 10;
        $rol = 'secretaria';
        $token = generateJWT($userId, $rol);

        $payload = verifyJWT($token);

        $this->assertEquals($userId, $payload['user_id']);
        $this->assertEquals($rol, $payload['rol']);
    }

    public function testVerifyJWTWithInvalidTokenThrowsException(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Token inválido');

        verifyJWT('invalid.token');
    }

    public function testVerifyJWTWithMalformedPayloadThrowsException(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Token inválido');

        // Create a token with invalid base64 payload
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $invalidPayload = 'not-valid-base64!!!';
        $signature = base64_encode('fake');

        verifyJWT("$header.$invalidPayload.$signature");
    }

    public function testVerifyJWTWithExpiredTokenThrowsException(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Token expirado');

        // Create a token that is already expired
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'user_id' => 1,
            'rol' => 'paciente',
            'iat' => time() - 200000,
            'exp' => time() - 100000, // expired 100000 seconds ago
        ]));
        $signature = hash_hmac('sha256', "$header.$payload", JWT_SECRET, true);
        $signature = base64_encode($signature);

        verifyJWT("$header.$payload.$signature");
    }

    public function testVerifyJWTWithNoExpirationDoesNotThrow(): void
    {
        // Create a token without exp field
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'user_id' => 1,
            'rol' => 'paciente',
            'iat' => time(),
        ]));
        $signature = hash_hmac('sha256', "$header.$payload", JWT_SECRET, true);
        $signature = base64_encode($signature);

        $result = verifyJWT("$header.$payload.$signature");

        $this->assertEquals(1, $result['user_id']);
        $this->assertEquals('paciente', $result['rol']);
    }

    public function testGenerateJWTDifferentRolesProduceDifferentTokens(): void
    {
        $token1 = generateJWT(1, 'paciente');
        $token2 = generateJWT(1, 'medico');

        $this->assertNotEquals($token1, $token2);
    }

    public function testGenerateJWTDifferentUserIdsProduceDifferentTokens(): void
    {
        $token1 = generateJWT(1, 'paciente');
        $token2 = generateJWT(2, 'paciente');

        $this->assertNotEquals($token1, $token2);
    }

    public function testRoundTripTokenGenerateAndVerify(): void
    {
        $roles = ['paciente', 'medico', 'secretaria', 'admin'];

        foreach ($roles as $rol) {
            $userId = rand(1, 1000);
            $token = generateJWT($userId, $rol);
            $payload = verifyJWT($token);

            $this->assertEquals($userId, $payload['user_id'], "Failed for role: $rol");
            $this->assertEquals($rol, $payload['rol'], "Failed for role: $rol");
        }
    }
}
