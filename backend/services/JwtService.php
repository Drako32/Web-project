<?php
declare(strict_types=1);

class JwtService
{
    private string $secret;
    public function __construct(string $secret)
    {
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET must contain at least 32 characters.');
        }
        $this->secret = $secret;
    }
    private function encode(array $data): string
    {
        return rtrim(strtr(base64_encode(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }
    public function issue(array $user, int $expiresIn = 28800): string
    {
        $now = time();
        $header = $this->encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = $this->encode([
            'iss' => 'TravelExplore', 'sub' => (int)$user['user_id'],
            'email' => $user['email'], 'name' => $user['full_name'],
            'role' => $user['role'] ?? 'user', 'iat' => $now, 'exp' => $now + $expiresIn
        ]);
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$payload", $this->secret, true)), '+/', '-_'), '=');
        return "$header.$payload.$signature";
    }
    public function verify(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) throw new ApiException('Invalid authentication token.', 401);
        [$header, $payload, $signature] = $parts;
        $headerJson = base64_decode(strtr($header, '-_', '+/'), true);
        $headerData = $headerJson === false ? null : json_decode($headerJson, true);
        if (!is_array($headerData) || ($headerData['alg'] ?? '') !== 'HS256' || ($headerData['typ'] ?? '') !== 'JWT') {
            throw new ApiException('Invalid authentication token.', 401);
        }

        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$payload", $this->secret, true)), '+/', '-_'), '=');
        if (!hash_equals($expected, $signature)) throw new ApiException('Invalid authentication token.', 401);

        $payloadJson = base64_decode(strtr($payload, '-_', '+/'), true);
        $decoded = $payloadJson === false ? null : json_decode($payloadJson, true);
        if (!is_array($decoded)
            || ($decoded['iss'] ?? '') !== 'TravelExplore'
            || (int)($decoded['sub'] ?? 0) < 1
            || (int)($decoded['exp'] ?? 0) <= time()
            || !in_array(($decoded['role'] ?? 'user'), ['user', 'admin'], true)) {
            throw new ApiException('Authentication token has expired or is invalid.', 401);
        }
        return $decoded;
    }
}
