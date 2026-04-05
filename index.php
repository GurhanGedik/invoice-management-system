<?php
/**
 * e-Belge API - Ana Router
 * Tüm istekler bu dosya üzerinden yönlendirilir.
 * 
 * Kullanım: /api/v1/{kaynak}/{id?}
 */

// ─── Hata Raporlama (production'da kapatılmalı) ────────────────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0); // Hataları response'a yansıtma, logla
ini_set('log_errors', 1);

// ─── CORS Başlıkları ────────────────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// OPTIONS (preflight) isteğini hemen yanıtla
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ─── Veritabanı Kurulumunu Kontrol Et ────────────────────────────────────
// İlk açılışta tabloları oluşturur ve örnek verileri ekler
require_once __DIR__ . '/init.php';

// ─── Gerekli Dosyaları Yükle ────────────────────────────────────────────────
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/ExceptionHandler.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RateLimiter.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FaturaController.php';
require_once __DIR__ . '/helpers/Response.php';

// ─── URL Parsing ────────────────────────────────────────────────────────────
// Örnek URL: /api/v1/faturalar/alis
$requestUri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri  = rtrim($requestUri, '/');
$method      = $_SERVER['REQUEST_METHOD'];

// URL'yi parçalara ayır: ["", "api", "v1", "faturalar", "alis"]
$segments = explode('/', $requestUri);

// Segment indeksleri (base path /api/v1 sonrası)
// segments[0] = ""  segments[1] = "api"  segments[2] = "v1"
$resource = $segments[3] ?? null;   // faturalar | auth
$sub      = $segments[4] ?? null;   // alis | satis | {id}
$id       = $segments[5] ?? null;   // belirli kayıt id'si

if ($resource === null || $resource === '') {
    header('Location: /index.html');
    exit;
}

// ─── Rate Limiting ──────────────────────────────────────────────────────────
// IP başına 60 istek/dakika
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
RateLimiter::check($ip, limit: 60, window: 60);

// ─── Router ─────────────────────────────────────────────────────────────────
try {

    // === AUTH ENDPOINT'LERİ ===
    // POST /api/v1/auth/login  → Giriş yap, JWT al
    // POST /api/v1/auth/refresh → Token yenile
    // POST /api/v1/auth/logout  → Çıkış yap
    if ($resource === 'auth') {
        $controller = new AuthController();

        match (true) {
            ($sub === 'login'   && $method === 'POST') => $controller->login(),
            ($sub === 'refresh' && $method === 'POST') => $controller->refresh(),
            ($sub === 'logout'  && $method === 'POST') => $controller->logout(),
            default => Response::error('Endpoint bulunamadı', 404)
        };

    // === FATURA ENDPOINT'LERİ ===
    } elseif ($resource === 'faturalar') {

        // Bu noktadan itibaren tüm istekler için JWT doğrulaması zorunlu
        $authUser = AuthMiddleware::authenticate();

        $controller = new FaturaController($authUser);

        match (true) {
            // GET /api/v1/faturalar/alis              → Alış faturası listesi
            ($sub === 'alis' && $id === null && $method === 'GET')
                => $controller->getAlisFaturalari(),

            // GET /api/v1/faturalar/alis/{id}         → Tekil alış faturası
            ($sub === 'alis' && $id !== null && $method === 'GET')
                => $controller->getAlisFaturasiById($id),

            // POST /api/v1/faturalar/alis             → Yeni alış faturası oluştur
            ($sub === 'alis' && $id === null && $method === 'POST')
                => $controller->createAlisFaturasi(),

            // PUT /api/v1/faturalar/alis/{id}         → Alış faturası güncelle
            ($sub === 'alis' && $id !== null && $method === 'PUT')
                => $controller->updateAlisFaturasi($id),

            // DELETE /api/v1/faturalar/alis/{id}      → Alış faturası sil (iptal)
            ($sub === 'alis' && $id !== null && $method === 'DELETE')
                => $controller->deleteAlisFaturasi($id),

            // GET /api/v1/faturalar/satis             → Satış faturası listesi
            ($sub === 'satis' && $id === null && $method === 'GET')
                => $controller->getSatisFaturalari(),

            // GET /api/v1/faturalar/satis/{id}        → Tekil satış faturası
            ($sub === 'satis' && $id !== null && $method === 'GET')
                => $controller->getSatisFaturasiById($id),

            // POST /api/v1/faturalar/satis            → Yeni satış faturası oluştur
            ($sub === 'satis' && $id === null && $method === 'POST')
                => $controller->createSatisFaturasi(),

            // PUT /api/v1/faturalar/satis/{id}        → Satış faturası güncelle
            ($sub === 'satis' && $id !== null && $method === 'PUT')
                => $controller->updateSatisFaturasi($id),

            // DELETE /api/v1/faturalar/satis/{id}     → Satış faturası sil (iptal)
            ($sub === 'satis' && $id !== null && $method === 'DELETE')
                => $controller->deleteSatisFaturasi($id),

            // GET /api/v1/faturalar/ozet              → Toplam istatistikler
            ($sub === 'ozet' && $method === 'GET')
                => $controller->getOzet(),

            // POST /api/v1/faturalar/satis/{id}/iptal → Fatura iptal et
            ($sub === 'satis' && $id !== null && $method === 'POST' && isset($segments[6]) && $segments[6] === 'iptal')
                => $controller->iptalEt('satis', $id),

            ($sub === 'alis' && $id !== null && $method === 'POST' && isset($segments[6]) && $segments[6] === 'iptal')
                => $controller->iptalEt('alis', $id),

            default => Response::error('Endpoint bulunamadı', 404)
        };

    } else {
        // Tanımsız kaynak
        Response::error('API endpoint bulunamadı. Lütfen dokümantasyona bakın.', 404);
    }

} catch (Exception $e) {
    // Beklenmedik hatalar için genel hata yakalayıcı
    error_log('[e-Belge API Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    Response::error('Sunucu hatası oluştu', 500);
}
