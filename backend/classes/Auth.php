<?php

namespace DevShowcase\Classes;

class Auth
{
    private string $secret;
    private int $expiresIn;

    public function __construct()
    {
        $this->secret    = $_ENV['JWT_SECRET'] ?? 'devshowcase_secret_change_in_prod';
        $this->expiresIn = (int) ($_ENV['JWT_EXPIRES'] ?? 86400); // 24 hours
    }

    /**
     * Generate a JWT token for a user
     */
    public function generateToken(array $user): string
    {
        $header  = $this->base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64url(json_encode([
            'sub' => $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'iat' => time(),
            'exp' => time() + $this->expiresIn,
        ]));

        $signature = $this->base64url(
            hash_hmac('sha256', "{$header}.{$payload}", $this->secret, true)
        );

        return "{$header}.{$payload}.{$signature}";
    }

    /**
     * Validate a JWT token and return the payload
     */
    public function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $signature] = $parts;

        $expectedSig = $this->base64url(
            hash_hmac('sha256', "{$header}.{$payload}", $this->secret, true)
        );

        if (!hash_equals($expectedSig, $signature)) return null;

        $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);

        if (!$data || $data['exp'] < time()) return null;

        return $data;
    }

    /**
     * Extract token from Authorization header
     */
    public function getTokenFromHeader(): ?string
    {
        $headers = getallheaders();
        $auth    = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }

        return null;
    }

    /**
     * Get authenticated user from request, or null
     */
    public function getCurrentUser(): ?array
    {
        $token = $this->getTokenFromHeader();
        if (!$token) return null;
        return $this->validateToken($token);
    }

    /**
     * Require authentication - dies with 401 if not authed
     */
    public function requireAuth(): array
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized. Please log in.']);
            exit;
        }
        return $user;
    }

    private function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
