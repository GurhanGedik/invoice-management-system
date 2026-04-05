<?php
/**
 * Merkezi Hata Yönetimi
 */

require_once __DIR__ . '/Logger.php';

class ExceptionHandler
{
    public static function handle(Exception $e): void
    {
        // Loglama
        Logger::error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        // Response
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Sunucu hatası',
            'error'   => getenv('APP_ENV') === 'development' ? $e->getMessage() : null
        ]);
        exit;
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): void
    {
        Logger::error("PHP Error [$errno]: $errstr", [
            'file' => $errfile,
            'line' => $errline
        ]);

        // Kritik hatalarda durdur
        if ($errno & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR)) {
            exit(1);
        }
    }
}

// Global exception handler
set_exception_handler([ExceptionHandler::class, 'handle']);
set_error_handler([ExceptionHandler::class, 'handleError']);