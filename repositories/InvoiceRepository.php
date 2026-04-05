<?php
/**
 * InvoiceRepository - Fatura veri erişimi
 */

require_once __DIR__ . '/../core/database/Database.php';

class InvoiceRepository
{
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
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'normalizeFaturaRow'], $stmt->fetchAll());
    }

    public static function getAlisFaturasiById(string $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM alis_faturalari WHERE id = :id');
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
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'normalizeFaturaRow'], $stmt->fetchAll());
    }

    public static function getSatisFaturasiById(string $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM satis_faturalari WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $fatura = $stmt->fetch();
        return $fatura ? self::normalizeFaturaRow($fatura) : null;
    }

    // Diğer CRUD metodları buraya eklenebilir

    private static function normalizeFaturaRow(array $row): array
    {
        if (isset($row['kalemler']) && is_string($row['kalemler'])) {
            $decoded = json_decode($row['kalemler'], true);
            $row['kalemler'] = $decoded !== null ? $decoded : [];
        }
        return $row;
    }
}