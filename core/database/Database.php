<?php
require_once __DIR__ . '/../../config/config.php';

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = Config::get('DB_HOST', 'localhost');
            $port = Config::get('DB_PORT', '5432');
            $name = Config::get('DB_NAME', 'mydb');
            $user = Config::get('DB_USER', 'postgres');
            $pass = Config::get('DB_PASS', 'postgres');

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $name);
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$instance;
    }

    public static function getUserByEmail(string $email): ?array
    {
        require_once __DIR__ . '/../../repositories/UserRepository.php';
        return UserRepository::getByEmail($email);
    }

    public static function getUserById(int $id): ?array
    {
        require_once __DIR__ . '/../../repositories/UserRepository.php';
        return UserRepository::getById($id);
    }

    public static function getAlisFaturalari(array $filters = []): array
    {
        require_once __DIR__ . '/../../repositories/InvoiceRepository.php';
        return InvoiceRepository::getAlisFaturalari($filters);
    }

    public static function getAlisFaturasiById(string $id): ?array
    {
        require_once __DIR__ . '/../../repositories/InvoiceRepository.php';
        return InvoiceRepository::getAlisFaturasiById($id);
    }

    public static function getSatisFaturalari(array $filters = []): array
    {
        require_once __DIR__ . '/../../repositories/InvoiceRepository.php';
        return InvoiceRepository::getSatisFaturalari($filters);
    }

    public static function getSatisFaturasiById(string $id): ?array
    {
        require_once __DIR__ . '/../../repositories/InvoiceRepository.php';
        return InvoiceRepository::getSatisFaturasiById($id);
    }

    public static function getOzetIstatistikler(): array
    {
        $alisStmt = self::getConnection()->query(
            "SELECT
                COUNT(*) AS toplam_adet,
                COALESCE(SUM(toplam_tutar), 0) AS toplam_tutar,
                COUNT(*) FILTER (WHERE durum = 'ODENDI') AS odendi_adet,
                COUNT(*) FILTER (WHERE durum = 'BEKLIYOR') AS bekliyor_adet,
                COUNT(*) FILTER (WHERE durum = 'IPTAL') AS iptal_adet
            FROM alis_faturalari"
        );
        $satisStmt = self::getConnection()->query(
            "SELECT
                COUNT(*) AS toplam_adet,
                COALESCE(SUM(toplam_tutar), 0) AS toplam_tutar,
                COUNT(*) FILTER (WHERE durum = 'ODENDI') AS odendi_adet,
                COUNT(*) FILTER (WHERE durum = 'BEKLIYOR') AS bekliyor_adet,
                COUNT(*) FILTER (WHERE durum = 'IPTAL') AS iptal_adet
            FROM satis_faturalari"
        );

        return [
            'alis'  => $alisStmt->fetch(),
            'satis' => $satisStmt->fetch(),
        ];
    }
}