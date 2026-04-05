<?php
// Response: API için standart JSON yanıt üretir
class Response
{
    /**
     * Başarılı yanıt gönder
     * 
     * @param mixed  $data     Gönderilecek veri
     * @param string $message  Kullanıcıya gösterilecek mesaj
     * @param int    $code     HTTP durum kodu (200, 201 vb.)
     */
    public static function success(mixed $data = null, string $message = 'İşlem başarılı.', int $code = 200): void
    {
        http_response_code($code);
        echo json_encode([
            'basarili'       => true,
            'mesaj'          => $message,
            'veri'           => $data,
            'zaman_damgasi'  => date('c'), // ISO 8601 format
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Hata yanıtı gönder
     * 
     * @param string $message  Hata mesajı
     * @param int    $code     HTTP hata kodu (400, 401, 403, 404, 422, 500 vb.)
     * @param array  $errors   Alan bazlı hata detayları (validasyon hataları için)
     */
    public static function error(string $message, int $code = 400, array $errors = []): void
    {
        http_response_code($code);
        $response = [
            'basarili'      => false,
            'mesaj'         => $message,
            'zaman_damgasi' => date('c'),
        ];

        if (!empty($errors)) {
            $response['hatalar'] = $errors;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
