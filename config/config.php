<?php
class Config
{
    private static ?array $settings = null;

    private static array $defaults = [
        'DB_HOST'           => 'localhost',
        'DB_PORT'           => '5432',
        'DB_CHARSET'        => 'UTF8',
        'JWT_ALGORITHM'     => 'HS256',
        'JWT_ACCESS_EXPIRE' => '3600',
        'JWT_REFRESH_EXPIRE'=> '604800',
        'APP_DEBUG'         => 'false',
        'USE_SAMPLE_DATA'   => 'true',
    ];

    public static function load(): void
    {
        if (self::$settings !== null) {
            return;
        }

        self::$settings = self::$defaults;

        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || strpos($line, '=') === false) {
                    continue;
                }

                [$key, $value] = explode('=', $line, 2);
                self::$settings[trim($key)] = trim($value);
            }
        }

        foreach ($_ENV as $key => $value) {
            self::$settings[$key] = $value;
        }
    }

    public static function get(string $key, $default = null)
    {
        self::load();
        return self::$settings[$key] ?? $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default ? 'true' : 'false');
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public static function all(): array
    {
        self::load();
        return self::$settings;
    }
}
