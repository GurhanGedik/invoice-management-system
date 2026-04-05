<?php
require_once __DIR__ . '/../../config/config.php';

class JWT
{
    private static function settings(): array
    {
        return [
            'secret'        => Config::get('JWT_SECRET', 'change-me'),
            'algorithm'     => Config::get('JWT_ALGORITHM', 'HS256'),
            'access_expire' => (int) Config::get('JWT_ACCESS_EXPIRE', 3600),
        ];
    }

    public static function encode(array $payload, int $expire = null): string
    {
        $config = self::settings();
        $expire = $expire ?? $config['access_expire'];

        $header = self::base64UrlEncode(json_encode([
            'alg' => $config['algorithm'], 'typ' => 'JWT'
        ]));

        $payload['iat'] = time();
        $payload['exp'] = time() + $expire;
        $payload['jti'] = bin2hex(random_bytes(8));

        $payload = self::base64UrlEncode(json_encode($payload));
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $config['secret'], true)
        );

        return "$header.$payload.$signature";
    }

    public static function decode(string $token): array
    {
        $config = self::settings();
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Ge�ersiz token format�', 401);
        }

        [$header, $payload, $signature] = $parts;
        $expected = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $config['secret'], true)
        );

        if (!hash_equals($expected, $signature)) {
            throw new Exception('Token imzas� ge�ersiz', 401);
        }

        $data = json_decode(self::base64UrlDecode($payload), true);
        if (!$data) {
            throw new Exception('Token verisi ��z�mlenemedi', 401);
        }
        if (isset($data['exp']) && $data['exp'] < time()) {
            throw new Exception('Token s�resi dolmu�', 401);
        }

        return $data;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}