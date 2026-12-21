<?php
require_once __DIR__ . '/../services/JwtService.php';
function authenticateRequest(array $config): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (!preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches)) {
        throw new ApiException('A Bearer JWT token is required.', 401);
    }
    return (new JwtService((string)$config['jwt_secret']))->verify(trim($matches[1]));
}
