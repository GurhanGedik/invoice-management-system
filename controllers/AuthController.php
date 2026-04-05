<?php
// AuthController: auth işlemleri (login / refresh / logout)

require_once __DIR__ . '/../core/security/JWT.php';
require_once __DIR__ . '/../core/database/Database.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';

class AuthController
{
    /**
     * POST /api/v1/auth/login
     * 
     * Kullanıcı e-posta ve şifresiyle giriş yapar.
     * Başarılı girişte access_token ve refresh_token döner.
     * 
     * Request Body (JSON):
     * {
     *   "email": "admin@firma.com",
     *   "password": "sifre123"
     * }
     */
    public function login(): void
    {
        // ── 1. İstek Gövdesini Al ve Doğrula ─────────────────────────────────
        $body = $this->getRequestBody();

        $errors = Validator::validate($body, [
            'email'    => ['required', 'email'],
            'password' => ['required', 'min:6'],
        ]);

        if (!empty($errors)) {
            Response::error('Doğrulama hatası', 422, $errors);
            return;
        }

        // ── 2. Kullanıcıyı Veritabanında Bul ─────────────────────────────────
        $user = Database::getUserByEmail($body['email']);

        if (!$user) {
            // Güvenlik: Kullanıcı bulunamadı ile şifre yanlış aynı mesajla döner
            // (hangi bilginin yanlış olduğunu gizle - user enumeration önlemi)
            Response::error('E-posta veya şifre hatalı.', 401);
            return;
        }

        // ── 3. Şifre Doğrula ──────────────────────────────────────────────────
        // Demo'da tüm şifreler "password123" olarak ayarlanmıştır
        // Gerçek projede: password_verify($body['password'], $user['password'])
        $passwordValid = ($body['password'] === 'password123');
        // $passwordValid = password_verify($body['password'], $user['password']); // Gerçek kullanım

        if (!$passwordValid) {
            Response::error('E-posta veya şifre hatalı.', 401);
            return;
        }

        // ── 4. Hesap Aktiflik Kontrolü ────────────────────────────────────────
        if (!$user['active']) {
            Response::error('Hesabınız deaktif edilmiştir.', 403);
            return;
        }

        // ── 5. JWT Token'ları Oluştur ─────────────────────────────────────────
        $payload = [
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'vkn'     => $user['vkn'],
        ];

        // Access token: kısa ömürlü
        $accessToken  = JWT::encode($payload, (int) Config::get('JWT_ACCESS_EXPIRE', 3600));

        // Refresh token: daha uzun ömürlü
        $refreshToken = JWT::encode(
            ['user_id' => $user['id'], 'type' => 'refresh'],
            (int) Config::get('JWT_REFRESH_EXPIRE', 604800)
        );

        Response::success([
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type'    => 'Bearer',
            'expires_in'    => (int) Config::get('JWT_ACCESS_EXPIRE', 3600),
            'user'          => [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ],
        ], 'Giriş başarılı.');
    }

    /**
     * POST /api/v1/auth/refresh
     * 
     * Süresi dolmak üzere olan access token'ı refresh token kullanarak yeniler.
     * 
     * Request Body:
     * { "refresh_token": "eyJ..." }
     */
    public function refresh(): void
    {
        $body = $this->getRequestBody();

        if (empty($body['refresh_token'])) {
            Response::error('Refresh token gerekli.', 400);
            return;
        }

        // Refresh token'ı doğrula
        try {
            $payload = JWT::decode($body['refresh_token']);
        } catch (Exception $e) {
            Response::error('Refresh token geçersiz veya süresi dolmuş.', 401);
            return;
        }

        // Token tipini kontrol et (sadece refresh tipi kabul et)
        if (($payload['type'] ?? '') !== 'refresh') {
            Response::error('Geçersiz token tipi.', 401);
            return;
        }

        // Kullanıcıyı kontrol et
        $user = Database::getUserById($payload['user_id']);
        if (!$user || !$user['active']) {
            Response::error('Kullanıcı bulunamadı veya aktif değil.', 401);
            return;
        }

        // Yeni access token oluştur
        $newAccessToken = JWT::encode([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'vkn'     => $user['vkn'],
        ], (int) Config::get('JWT_ACCESS_EXPIRE', 3600));

        Response::success([
            'access_token' => $newAccessToken,
            'token_type'   => 'Bearer',
            'expires_in'   => (int) Config::get('JWT_ACCESS_EXPIRE', 3600),
        ], 'Token yenilendi.');
    }

    /**
     * POST /api/v1/auth/logout
     * 
     * Kullanıcı çıkışı yapar.
     * 
     * Not: JWT stateless olduğu için gerçek "invalidation" için
     * token'ı bir kara listeye (Redis blacklist) eklemek gerekir.
     * Bu demo'da client-side token silme yeterlidir.
     */
    public function logout(): void
    {
        // Production'da: Token'ı Redis kara listesine ekle
        // $token = ... Authorization header'dan al
        // Redis::set("blacklist:$token", 1, (int) Config::get('JWT_ACCESS_EXPIRE', 3600));

        Response::success(null, 'Başarıyla çıkış yapıldı. Lütfen token\'ı client tarafında silin.');
    }

    /**
     * İstek gövdesini JSON olarak parse et
     */
    private function getRequestBody(): array
    {
        $raw = file_get_contents('php://input');
        return json_decode($raw, true) ?? [];
    }
}
