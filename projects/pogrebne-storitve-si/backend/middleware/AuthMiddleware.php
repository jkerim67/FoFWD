<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware
{
    public static function authenticate(array $config): array
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $authorization = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!preg_match('/Bearer\s+(.*)$/i', $authorization, $matches)) {
            return [];
        }
        try {
            $payload = JWT::decode($matches[1], new Key($config['jwt_secret'], 'HS256'));
            return (array) $payload;
        } catch (Throwable) {
            return [];
        }
    }
}
