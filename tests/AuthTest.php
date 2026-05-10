<?php

namespace DevShowcase\Tests;

use PHPUnit\Framework\TestCase;
use DevShowcase\Classes\Auth;

class AuthTest extends TestCase
{
    private Auth $auth;

    protected function setUp(): void
    {
        $_ENV['JWT_SECRET'] = 'test_secret_key_for_unit_tests';
        $_ENV['JWT_EXPIRES'] = '86400';
        $this->auth = new Auth();
    }

    public function testGenerateTokenReturnsString(): void
    {
        $user = ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com'];
        $token = $this->auth->generateToken($user);

        $this->assertIsString($token);
        $this->assertStringContainsString('.', $token);

        $parts = explode('.', $token);
        $this->assertCount(3, $parts, 'JWT must have 3 parts');
    }

    public function testValidateTokenReturnsPayload(): void
    {
        $user = ['id' => 42, 'username' => 'alice', 'email' => 'alice@example.com'];
        $token = $this->auth->generateToken($user);
        $payload = $this->auth->validateToken($token);

        $this->assertNotNull($payload);
        $this->assertEquals(42, $payload['sub']);
        $this->assertEquals('alice', $payload['username']);
    }

    public function testValidateTokenFailsWithTamperedToken(): void
    {
        $user = ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com'];
        $token = $this->auth->generateToken($user);

        $tampered = $token . 'X';
        $result = $this->auth->validateToken($tampered);

        $this->assertNull($result);
    }

    public function testValidateTokenFailsWithGibberish(): void
    {
        $result = $this->auth->validateToken('not.a.valid.jwt.token');
        $this->assertNull($result);
    }

    public function testValidateTokenFailsWithInvalidSignature(): void
    {
        $user = ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com'];
        $token = $this->auth->generateToken($user);

        // Tamper with payload segment
        $parts = explode('.', $token);
        $parts[1] = base64_encode(json_encode(['sub' => 999, 'exp' => time() + 999]));
        $tampered = implode('.', $parts);

        $result = $this->auth->validateToken($tampered);
        $this->assertNull($result);
    }

    public function testTokenContainsExpiry(): void
    {
        $user = ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com'];
        $token = $this->auth->generateToken($user);
        $payload = $this->auth->validateToken($token);

        $this->assertArrayHasKey('exp', $payload);
        $this->assertGreaterThan(time(), $payload['exp']);
    }
}
