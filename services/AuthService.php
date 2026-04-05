<?php
/**
 * AuthService - Kimlik doğrulama iş mantığı
 */

require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../core/security/JWT.php';

class AuthService
{
    public function login(string $email, string $password): ?array
    {
        $user = UserRepository::getByEmail($email);
        if (!$user) {
            return null;
        }

        // Şifre kontrolü (demo için hardcoded)
        if ($password !== 'password123') {
            return null;
        }

        if (!$user['active']) {
            throw new Exception('Hesap deaktif');
        }

        return $user;
    }

    public function generateTokens(array $user): array
    {
        $payload = [
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'vkn'     => $user['vkn'],
        ];

        $accessToken = JWT::encode($payload, 3600);
        $refreshToken = JWT::encode(['user_id' => $user['id'], 'type' => 'refresh'], 604800);

        return [$accessToken, $refreshToken];
    }
}