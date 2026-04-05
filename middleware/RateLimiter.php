<?php
// RateLimiter: IP bazlı basit istek sınırlayıcı
// Bu demo için session yerine dosya depolaması kullanıyoruz.
// Böylece API isteklerinde cookie gerekmez.

require_once __DIR__ . '/../helpers/Response.php';

class RateLimiter
{
    /**
     * İstek sayısını kontrol et
     *
     * @param string $key     Takip edilecek anahtar (genellikle IP adresi)
     * @param int    $limit   Zaman diliminde izin verilen maksimum istek
     * @param int    $window  Zaman dilimi (saniye)
     */
    public static function check(string $key, int $limit = 60, int $window = 60): void
    {
        $now = time();
        $file = self::getStorageFile($key);
        $record = ['count' => 0, 'reset_at' => $now + $window];

        if (file_exists($file)) {
            $data = @file_get_contents($file);
            $stored = json_decode($data, true);
            if (is_array($stored) && isset($stored['count'], $stored['reset_at'])) {
                $record = $stored;
            }
        }

        if ($now > $record['reset_at']) {
            $record = ['count' => 0, 'reset_at' => $now + $window];
        }

        $record['count']++;

        @file_put_contents($file, json_encode($record), LOCK_EX);

        if ($record['count'] > $limit) {
            header('Retry-After: ' . ($record['reset_at'] - $now));
            Response::error(
                sprintf('Çok fazla istek gönderildi. %d saniye sonra tekrar deneyin.', $record['reset_at'] - $now),
                429
            );
            exit;
        }

        header('X-RateLimit-Limit: '     . $limit);
        header('X-RateLimit-Remaining: ' . max(0, $limit - $record['count']));
        header('X-RateLimit-Reset: '     . $record['reset_at']);
    }

    private static function getStorageFile(string $key): string
    {
        $dir = sys_get_temp_dir();
        return $dir . '/php_rate_limit_' . md5($key) . '.json';
    }
}
