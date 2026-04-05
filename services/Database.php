<?php
require_once __DIR__ . '/../config/config.php';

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
        $stmt = self::getConnection()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public static function getUserById(int $id): ?array
    {
        $stmt = self::getConnection()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function getAlisFaturalari(array $filters = []): array
    {
        $sql = 'SELECT * FROM alis_faturalari WHERE 1=1';
        $params = [];

        if (!empty($filters['durum'])) {
            $sql .= ' AND durum = :durum';
            $params['durum'] = strtoupper($filters['durum']);
        }
        if (!empty($filters['tarih_baslangic'])) {
            $sql .= ' AND fatura_tarihi >= :tarih_baslangic';
            $params['tarih_baslangic'] = $filters['tarih_baslangic'];
        }
        if (!empty($filters['tarih_bitis'])) {
            $sql .= ' AND fatura_tarihi <= :tarih_bitis';
            $params['tarih_bitis'] = $filters['tarih_bitis'];
        }
        if (!empty($filters['arama'])) {
            $sql .= ' AND (LOWER(satici_unvan) LIKE :arama OR LOWER(fatura_no) LIKE :arama)';
            $params['arama'] = '%' . mb_strtolower($filters['arama']) . '%';
        }

        $sql .= ' ORDER BY fatura_tarihi DESC, olusturma_tarihi DESC';
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'normalizeFaturaRow'], $stmt->fetchAll());
    }

    public static function getAlisFaturasiById(string $id): ?array
    {
        $stmt = self::getConnection()->prepare('SELECT * FROM alis_faturalari WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $fatura = $stmt->fetch();
        return $fatura ? self::normalizeFaturaRow($fatura) : null;
    }

    public static function getSatisFaturalari(array $filters = []): array
    {
        $sql = 'SELECT * FROM satis_faturalari WHERE 1=1';
        $params = [];

        if (!empty($filters['durum'])) {
            $sql .= ' AND durum = :durum';
            $params['durum'] = strtoupper($filters['durum']);
        }
        if (!empty($filters['tarih_baslangic'])) {
            $sql .= ' AND fatura_tarihi >= :tarih_baslangic';
            $params['tarih_baslangic'] = $filters['tarih_baslangic'];
        }
        if (!empty($filters['tarih_bitis'])) {
            $sql .= ' AND fatura_tarihi <= :tarih_bitis';
            $params['tarih_bitis'] = $filters['tarih_bitis'];
        }
        if (!empty($filters['arama'])) {
            $sql .= ' AND (LOWER(alici_unvan) LIKE :arama OR LOWER(fatura_no) LIKE :arama)';
            $params['arama'] = '%' . mb_strtolower($filters['arama']) . '%';
        }

        $sql .= ' ORDER BY fatura_tarihi DESC, olusturma_tarihi DESC';
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'normalizeFaturaRow'], $stmt->fetchAll());
    }

    public static function getSatisFaturasiById(string $id): ?array
    {
        $stmt = self::getConnection()->prepare('SELECT * FROM satis_faturalari WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $fatura = $stmt->fetch();
        return $fatura ? self::normalizeFaturaRow($fatura) : null;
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

    private static function normalizeFaturaRow(array $row): array
    {
        if (isset($row['kalemler']) && is_string($row['kalemler'])) {
            $decoded = json_decode($row['kalemler'], true);
            $row['kalemler'] = $decoded !== null ? $decoded : [];
        }
        return $row;
    }
}
