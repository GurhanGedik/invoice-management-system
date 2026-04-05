<?php
/**
 * Veritabanı Kurulum ve Başlatma Dosyası
 * İlk çalışmada tabloları oluşturur ve örnek veriler ekler
 */

class DatabaseInit
{
    private static PDO $pdo;
    private static bool $isInitialized = false;

    /**
     * Başlangıç kontrolünü ve kurulumunu yap
     */
    public static function initialize(): void
    {
        if (self::$isInitialized) {
            return;
        }

        try {
            // Ortam değişkenlerini yükle
            self::loadEnv();

            // PostgreSQL admin bağlantısı yap (veritabanı oluşturmak için gerekli)
            $adminPdo = self::getAdminConnection();

            // Veritabanı var mı kontrol et
            if (!self::databaseExists($adminPdo)) {
                error_log("DatabaseInit: Veritabanı oluşturuluyor...");
                self::createDatabase($adminPdo);
            }

            // Ana bağlantı yap
            self::$pdo = self::getMainConnection();

            // Tabloların varlığını kontrol et
            if (!self::tableExists('users')) {
                error_log("DatabaseInit: Tablolar oluşturuluyor...");
                self::createTables();
            }

            // Örnek verisi var mı kontrol et
            if (!self::dataExists()) {
                error_log("DatabaseInit: Örnek veriler ekleniyor...");
                self::insertSampleData();
            }

            self::$isInitialized = true;
            error_log("DatabaseInit: Veritabanı kurulumu tamamlandı!");

        } catch (Exception $e) {
            error_log("Database init error: " . $e->getMessage());
            throw new Exception("Veritabanı kurulumu başarısız: " . $e->getMessage());
        }
    }

    /**
     * .env dosyasını yükle (eğer Docker değilse)
     * Docker ortamında environment değişkenleri docker-compose.yml'den gelir
     */
    private static function loadEnv(): void
    {
        // Docker'da ortam değişkenleri zaten set olmuştur
        if (!empty($_ENV['DB_HOST'] ?? null)) {
            return;
        }

        $envFile = __DIR__ . '/.env';
        if (!file_exists($envFile)) {
            // Docker ortamı olabilir, hata verme
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') === false || strpos($line, '#') === 0) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }

    /**
     * Admin (postgres) kullanıcısı ile bağlantı yap - DB oluşturmak için
     */
    private static function getAdminConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? 5432;
        $user = $_ENV['DB_USER'] ?? 'admin';
        $pass = $_ENV['DB_PASS'] ?? '1234';

        $dsn = "pgsql:host=$host;port=$port;dbname=postgres";

        try {
            return new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new Exception("PostgreSQL bağlantısı başarısız. Sunucunuzun çalışıp çalışmadığını kontrol edin. Hata: " . $e->getMessage());
        }
    }

    /**
     * Ana bağlantıyı yap
     */
    private static function getMainConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? 5432;
        $dbName = $_ENV['DB_NAME'] ?? 'mydb';
        $user = $_ENV['DB_USER'] ?? 'postgres';
        $pass = $_ENV['DB_PASS'] ?? 'postgres';

        $dsn = "pgsql:host=$host;port=$port;dbname=$dbName";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /**
     * Veritabanının varlığını kontrol et
     */
    private static function databaseExists(PDO $adminPdo): bool
    {
        $dbName = $_ENV['DB_NAME'] ?? 'mydb';
        $stmt = $adminPdo->prepare("SELECT 1 FROM pg_database WHERE datname = ?");
        $stmt->execute([$dbName]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Veritabanını oluştur
     */
    private static function createDatabase(PDO $adminPdo): void
    {
        $dbName = $_ENV['DB_NAME'] ?? 'fatura_db';
        $adminPdo->exec("CREATE DATABASE \"$dbName\" ENCODING 'UTF8'");
    }

    /**
     * Tablonun varlığını kontrol et
     */
    private static function tableExists(string $tableName): bool
    {
        try {
            $stmt = self::$pdo->prepare("
                SELECT 1 FROM information_schema.tables 
                WHERE table_schema = 'public' AND table_name = ?
            ");
            $stmt->execute([$tableName]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Tabloları oluştur
     */
    private static function createTables(): void
    {
        // Kullanıcı tablosu
        self::$pdo->exec("
            CREATE TABLE users (
                id SERIAL PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL,
                vkn VARCHAR(11) NOT NULL,
                active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Alış faturaları
        self::$pdo->exec("
            CREATE TABLE alis_faturalari (
                id VARCHAR(50) PRIMARY KEY,
                ettn UUID,
                fatura_no VARCHAR(50) UNIQUE NOT NULL,
                fatura_tarihi DATE NOT NULL,
                vade_tarihi DATE,
                satici_vkn VARCHAR(11),
                satici_unvan VARCHAR(255),
                satici_adres TEXT,
                kalemler JSON,
                kdv_haric_tutar DECIMAL(12,2),
                kdv_tutari DECIMAL(12,2),
                toplam_tutar DECIMAL(12,2),
                para_birimi VARCHAR(3) DEFAULT 'TRY',
                fatura_tipi VARCHAR(50),
                belge_turu VARCHAR(50),
                durum VARCHAR(50),
                notlar TEXT,
                olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Satış faturaları
        self::$pdo->exec("
            CREATE TABLE satis_faturalari (
                id VARCHAR(50) PRIMARY KEY,
                ettn UUID,
                fatura_no VARCHAR(50) UNIQUE NOT NULL,
                fatura_tarihi DATE NOT NULL,
                vade_tarihi DATE,
                alici_vkn VARCHAR(11),
                alici_unvan VARCHAR(255),
                alici_adres TEXT,
                alici_eposta VARCHAR(255),
                kalemler JSON,
                kdv_haric_tutar DECIMAL(12,2),
                kdv_tutari DECIMAL(12,2),
                toplam_tutar DECIMAL(12,2),
                para_birimi VARCHAR(3) DEFAULT 'TRY',
                fatura_tipi VARCHAR(50),
                belge_turu VARCHAR(50),
                gonderim_durumu VARCHAR(50),
                durum VARCHAR(50),
                notlar TEXT,
                olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // İndeksleri ekle (performans için)
        self::$pdo->exec("CREATE INDEX idx_users_email ON users(email)");
        self::$pdo->exec("CREATE INDEX idx_alis_fatuara_no ON alis_faturalari(fatura_no)");
        self::$pdo->exec("CREATE INDEX idx_alis_durum ON alis_faturalari(durum)");
        self::$pdo->exec("CREATE INDEX idx_satis_fatura_no ON satis_faturalari(fatura_no)");
        self::$pdo->exec("CREATE INDEX idx_satis_durum ON satis_faturalari(durum)");
    }

    /**
     * Veri olup olmadığını kontrol et
     */
    private static function dataExists(): bool
    {
        try {
            $stmt = self::$pdo->query("SELECT COUNT(*) as cnt FROM users");
            $result = $stmt->fetch();
            return isset($result['cnt']) && $result['cnt'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Örnek verileri ekle
     */
    private static function insertSampleData(): void
    {
        // Kullanıcıları ekle
        $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
        $muhasebePass = password_hash('muhasebe123', PASSWORD_BCRYPT);

        self::$pdo->exec("
            INSERT INTO users (email, password, name, role, vkn, active) VALUES
            ('admin@firma.com', '$adminPass', 'Admin Kullanıcı', 'admin', '1234567890', TRUE),
            ('muhasebe@firma.com', '$muhasebePass', 'Muhasebe Kullanıcısı', 'muhasebe', '1234567890', TRUE)
        ");

        // Alış faturalarını ekle
        $alisFaturalari = [
            [
                'AF-2024-001',
                'e8f9a1b2-c3d4-5e6f-a7b8-c9d0e1f2a3b4',
                'GIB2024000000001',
                '2024-01-15',
                '2024-02-15',
                '9876543210',
                'ABC Tedarik A.Ş.',
                'Atatürk Cad. No:1, İstanbul',
                '[{"aciklama":"Ofis Malzemesi","miktar":10,"birim":"Adet","birim_fiyat":50.00,"kdv_orani":20},{"aciklama":"Yazıcı Kartuşu","miktar":5,"birim":"Adet","birim_fiyat":120.00,"kdv_orani":20}]',
                1100.00,
                220.00,
                1320.00,
                'ALIS',
                'EFATURA',
                'ODENDI',
                'Ocak ayı ofis alımları'
            ],
            [
                'AF-2024-002',
                'b2c3d4e5-f6a7-b8c9-d0e1-f2a3b4c5d6e7',
                'GIB2024000000045',
                '2024-02-01',
                '2024-03-01',
                '5432109876',
                'XYZ Bilişim Ltd. Şti.',
                'Teknokent, Ankara',
                '[{"aciklama":"Yazılım Lisansı (Yıllık)","miktar":1,"birim":"Adet","birim_fiyat":5000.00,"kdv_orani":20}]',
                5000.00,
                1000.00,
                6000.00,
                'ALIS',
                'EFATURA',
                'BEKLIYOR',
                ''
            ],
            [
                'AF-2024-003',
                'c4d5e6f7-a8b9-c0d1-e2f3-a4b5c6d7e8f9',
                'GIB2024000000078',
                '2024-02-20',
                '2024-03-20',
                '1122334455',
                'Kırtasiye Dünyası A.Ş.',
                'Bağcılar, İstanbul',
                '[{"aciklama":"A4 Kağıt (500 sayfa)","miktar":20,"birim":"Paket","birim_fiyat":45.00,"kdv_orani":20},{"aciklama":"Tükenmez Kalem","miktar":50,"birim":"Adet","birim_fiyat":8.00,"kdv_orani":20}]',
                1300.00,
                260.00,
                1560.00,
                'ALIS',
                'EARSIV',
                'IPTAL',
                'Hatalı ürün teslimatı nedeniyle iptal edildi'
            ]
        ];

        $stmt = self::$pdo->prepare("
            INSERT INTO alis_faturalari 
            (id, ettn, fatura_no, fatura_tarihi, vade_tarihi, satici_vkn, satici_unvan, 
             satici_adres, kalemler, kdv_haric_tutar, kdv_tutari, toplam_tutar, 
             fatura_tipi, belge_turu, durum, notlar) 
            VALUES (?, ?::uuid, ?, ?, ?, ?, ?, ?, ?::json, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($alisFaturalari as $f) {
            $stmt->execute($f);
        }

        // Satış faturalarını ekle
        $satisFaturalari = [
            [
                'SF-2024-001',
                'a1b2c3d4-e5f6-a7b8-c9d0-e1f2a3b4c5d6',
                'MSF2024000000001',
                '2024-01-20',
                '2024-02-20',
                '6677889900',
                'Müşteri Firma A.Ş.',
                'Kadıköy, İstanbul',
                'fatura@musterifirma.com',
                '[{"aciklama":"Web Geliştirme Hizmeti","miktar":1,"birim":"Adet","birim_fiyat":15000.00,"kdv_orani":20},{"aciklama":"Hosting (Aylık)","miktar":3,"birim":"Ay","birim_fiyat":500.00,"kdv_orani":20}]',
                16500.00,
                3300.00,
                19800.00,
                'SATIS',
                'EFATURA',
                'GONDERILDI',
                'ODENDI',
                'Q1 2024 web projesi'
            ],
            [
                'SF-2024-002',
                'd5e6f7a8-b9c0-d1e2-f3a4-b5c6d7e8f9a0',
                'MSF2024000000002',
                '2024-02-05',
                '2024-03-05',
                '3344556677',
                'Beta Ticaret Ltd. Şti.',
                'Alsancak, İzmir',
                'muhasebe@beta.com.tr',
                '[{"aciklama":"SEO Danışmanlık (Aylık)","miktar":2,"birim":"Ay","birim_fiyat":3000.00,"kdv_orani":20}]',
                6000.00,
                1200.00,
                7200.00,
                'SATIS',
                'EFATURA',
                'GONDERILDI',
                'BEKLIYOR',
                ''
            ],
            [
                'SF-2024-003',
                'e6f7a8b9-c0d1-e2f3-a4b5-c6d7e8f9a0b1',
                'MSF2024000000003',
                '2024-02-28',
                '2024-03-28',
                '99887766554',
                'Ahmet Yılmaz',
                'Çankaya, Ankara',
                'ahmet@gmail.com',
                '[{"aciklama":"Mobil Uygulama Geliştirme","miktar":1,"birim":"Proje","birim_fiyat":25000.00,"kdv_orani":20}]',
                25000.00,
                5000.00,
                30000.00,
                'SATIS',
                'EARSIV',
                'KUYRUKTA',
                'BEKLIYOR',
                'iOS ve Android uygulama paketi'
            ]
        ];

        $stmt = self::$pdo->prepare("
            INSERT INTO satis_faturalari 
            (id, ettn, fatura_no, fatura_tarihi, vade_tarihi, alici_vkn, alici_unvan, 
             alici_adres, alici_eposta, kalemler, kdv_haric_tutar, kdv_tutari, toplam_tutar, 
             fatura_tipi, belge_turu, gonderim_durumu, durum, notlar) 
            VALUES (?, ?::uuid, ?, ?, ?, ?, ?, ?, ?, ?::json, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($satisFaturalari as $f) {
            $stmt->execute($f);
        }
    }
}

// İlk kez çalıştığında kurulumu yap
try {
    DatabaseInit::initialize();
} catch (Exception $e) {
    // Sessiz başarısız (zaten kurulu olabilir)
}
