<?php
// AuthMiddleware: korumalı endpoint'ler için JWT doğrulaması ve kullanıcı kontrolü

require_once __DIR__ . '/../core/security/JWT.php';
require_once __DIR__ . '/../core/database/Database.php';
require_once __DIR__ . '/../helpers/Response.php';

class AuthMiddleware
{
    /**
     * Token'ı doğrula ve kullanıcıyı döndür
     * 
     * @return array  Kimliği doğrulanmış kullanıcı verisi
     */
    public static function authenticate(): array
    {
        // ── 1. Authorization Header'ı Al ─────────────────────────────────────
        // HTTP isteğinin Authorization başlığı okunur
        // Örnek değer: "Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? getallheaders()['Authorization']
            ?? null;

        if (!$authHeader) {
            Response::error('Yetkilendirme başlığı eksik. Lütfen Bearer token gönderin.', 401);
            exit;
        }

        // ── 2. "Bearer " Ön Ekini Ayır ────────────────────────────────────────
        // Header değeri: "Bearer <token>" formatında olmalıdır
        if (!str_starts_with($authHeader, 'Bearer ')) {
            Response::error('Geçersiz token formatı. "Bearer <token>" formatı kullanın.', 401);
            exit;
        }

        $token = substr($authHeader, 7); // "Bearer " (7 karakter) sonrasını al

        if (empty($token)) {
            Response::error('Token boş olamaz.', 401);
            exit;
        }

        // ── 3. JWT'yi Çöz ve Doğrula ─────────────────────────────────────────
        try {
            $payload = JWT::decode($token);
        } catch (Exception $e) {
            // JWT::decode geçersiz/süresi dolmuş token için Exception fırlatır
            Response::error('Token geçersiz: ' . $e->getMessage(), 401);
            exit;
        }

        // ── 4. Kullanıcıyı Veritabanından Doğrula ────────────────────────────
        // Token'daki user_id ile veritabanındaki kullanıcıyı kontrol et
        // Bu adım; silinmiş veya deaktif edilmiş hesapları engeller
        $userId = $payload['user_id'] ?? null;
        if (!$userId) {
            Response::error('Token içinde kullanıcı bilgisi bulunamadı.', 401);
            exit;
        }

        $user = Database::getUserById((int)$userId);

        if (!$user) {
            Response::error('Kullanıcı bulunamadı.', 401);
            exit;
        }

        if (!$user['active']) {
            Response::error('Hesabınız deaktif edilmiştir. Yönetici ile iletişime geçin.', 403);
            exit;
        }

        // ── 5. Başarılı: Kullanıcı bilgisini döndür ──────────────────────────
        // Şifreyi payload'dan temizle (güvenlik)
        unset($user['password']);

        return $user;
    }

    /**
     * Rol Tabanlı Yetki Kontrolü (RBAC)
     * 
     * Belirli rollere sahip olmayan kullanıcıları engeller.
     * 
     * Rol hiyerarşisi:
     * - admin    → Tüm işlemler
     * - muhasebe → Okuma + Oluşturma
     * - viewer   → Sadece okuma
     * 
     * @param array  $user          Kimliği doğrulanmış kullanıcı
     * @param array  $allowedRoles  İzin verilen roller listesi
     */
    public static function authorize(array $user, array $allowedRoles): void
    {
        if (!in_array($user['role'], $allowedRoles, strict: true)) {
            Response::error(
                sprintf(
                    'Bu işlem için yetkiniz yok. Gerekli roller: %s. Sizin rolünüz: %s',
                    implode(', ', $allowedRoles),
                    $user['role']
                ),
                403
            );
            exit;
        }
    }
}
