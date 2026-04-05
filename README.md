# e-Belge Yönetim Sistemi — Docker Destekli Kurulum

## 📁 Proje Yapısı

```
php case/
├── index.php                  ← Ana router (tüm API istekleri burada)
├── index.html                 ← Frontend arayüzü
├── .htaccess                  ← Apache yönlendirmesi
├── .env                       ← Gizli ayarlar ve veritabanı bilgileri
├── docker-compose.yml         ← PHP + PostgreSQL servisi
├── Dockerfile                 ← PHP/Apache görüntüsü için yapı
├── .dockerignore              ← Docker dosya hariç tutma
├── init.php                   ← DB başlangıç ve örnek veri ekleme
│
├── config/
│   └── config.php            ← Sadece konfigürasyon yükleyici
│
├── core/
│   ├── Container.php         ← Dependency Injection container
│   ├── ExceptionHandler.php  ← Merkezi hata yönetimi
│   ├── Logger.php            ← Loglama sistemi
│   ├── database/
│   │   └── Database.php      ← Veritabanı bağlantısı (Infrastructure)
│   └── security/
│       └── JWT.php           ← JWT işlemleri (Security utilities)
│
├── controllers/
│   ├── AuthController.php     ← Login / refresh / logout
│   └── FaturaController.php   ← Alış / satış fatura işlemleri
│
├── repositories/
│   ├── UserRepository.php     ← Kullanıcı veri erişimi
│   └── InvoiceRepository.php  ← Fatura veri erişimi
│
├── services/
│   ├── AuthService.php        ← Kimlik doğrulama iş mantığı
│   └── InvoiceService.php     ← Fatura iş mantığı
│
├── middleware/
│   ├── AuthMiddleware.php     ← JWT doğrulama + kullanıcı kontrolü
│   └── RateLimiter.php        ← Basit IP bazlı istek sınırlama
│
└── helpers/
    ├── Response.php           ← Standart JSON yanıt formatı
    └── Validator.php          ← API veri doğrulama
```

---

## 🚀 Docker Üzerinde Çalıştırma

### Gereksinimler
- Docker
- Docker Compose

### 1) Proje Köküne Git
```bash
cd "C:\path\to\your\project\directory"
```

### 2) `.env` Dosyasını Kontrol Et
Aşağıdaki değerlerin `.env` içinde bulunduğundan emin ol:

```env
DB_HOST=postgres
DB_PORT=5432
DB_NAME=mydb
DB_USER=admin
DB_PASS=1234
DB_CHARSET=UTF8

JWT_SECRET=super_gizli_jwt_anahtari
JWT_ALGORITHM=HS256
JWT_ACCESS_EXPIRE=3600
JWT_REFRESH_EXPIRE=604800
```

> Not: Docker Compose, `DB_HOST=postgres` kullanır çünkü PostgreSQL servisi bu isimle tanımlandı.

### 3) Docker Compose ile Başlat
```bash
docker compose up --build
```

- Bu komut PHP/Apache ve PostgreSQL servislerini başlatır.
- PostgreSQL içinde `mydb` veritabanı ve demo tablolar `init.php` tarafından otomatik oluşturulur.

### 4) Tarayıcıda Aç
```text
http://localhost
```

### 5) API Endpointlerini Kontrol Et
- Giriş: `POST /api/v1/auth/login`
- Fatura listeleme: `GET /api/v1/faturalar/alis`
- Özet: `GET /api/v1/faturalar/ozet`

---

## 🔐 .env ve Gizli Bilgiler

- `JWT_SECRET` ve `DB_PASS` gibi gerçek gizli veriler `.env` dosyasında tutulur.
- `config/config.php` yalnızca çevresel ayarları okur ve varsayılan değer sağlar.
- `APP_DEBUG` veya `USE_SAMPLE_DATA` gibi true/false değerler kod içinde varsayılan olabilir.

---

## 🔧 Docker Yapısı

### `docker-compose.yml`
- `php` servisi: PHP + Apache çalıştırır.
- `db` servisi: PostgreSQL veritabanı sağlar.
- `volumes`: kod değişiklikleri container içinde canlı takip edilir.
- `environment`: `.env` yerine Compose içindeki DB ayarları burada belirtilebilir.

### `Dockerfile`
- PHP Apache tabanlı bir image oluşturur.
- `pdo_pgsql` ve `pgsql` uzantılarını yükler.
- `.htaccess` için `mod_rewrite` etkinleştirir.

---

## 📋 API Özeti

### Auth
| Metod | Endpoint | Açıklama |
|-------|----------|----------|
| POST | `/api/v1/auth/login` | JWT token al |
| POST | `/api/v1/auth/refresh` | Token yenile |
| POST | `/api/v1/auth/logout` | Çıkış yap |

### Alış Faturaları
| Metod | Endpoint | Yetki |
|-------|----------|-------|
| GET | `/api/v1/faturalar/alis` | Tüm roller |
| GET | `/api/v1/faturalar/alis/{id}` | Tüm roller |
| POST | `/api/v1/faturalar/alis` | admin, muhasebe |
| PUT | `/api/v1/faturalar/alis/{id}` | admin, muhasebe |
| DELETE | `/api/v1/faturalar/alis/{id}` | admin |

### Satış Faturaları
| Metod | Endpoint | Yetki |
|-------|----------|-------|
| GET | `/api/v1/faturalar/satis` | Tüm roller |
| GET | `/api/v1/faturalar/satis/{id}` | Tüm roller |
| POST | `/api/v1/faturalar/satis` | admin, muhasebe |
| PUT | `/api/v1/faturalar/satis/{id}` | admin, muhasebe |
| DELETE | `/api/v1/faturalar/satis/{id}` | admin |
| POST | `/api/v1/faturalar/satis/{id}/iptal` | admin, muhasebe |

### Genel
| Metod | Endpoint |
|-------|----------|
| GET | `/api/v1/faturalar/ozet` | İstatistik özeti |

---

## 📝 Notlar
- Bu proje bir iş başvurusu için uygun bir demo sunar: frontend + API + Docker + JWT + PostgreSQL.
- `config/config.php` gizli olmayan ayarları tutar, gerçek gizli veriler `.env` içinde saklanır.
- `init.php` otomatik olarak gerekli tabloları ve örnek kullanıcı/fatura verilerini oluşturur.
