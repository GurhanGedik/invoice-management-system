# 🐳 Docker ile PHP e-Fatura Projesi

Bu rehber Docker Compose kullanarak projeyi nasıl çalıştıracağını anlatıyor.

## 📋 Gereksinimler

- [Docker Desktop](https://www.docker.com/products/docker-desktop) (Windows, Mac) veya Docker CE (Linux)
- Docker Compose (Docker Desktop'ta dahil)

## 🚀 Başlangıç

### 1. Docker Desktop Yükle
Windows veya Mac için [Docker Desktop](https://www.docker.com/products/docker-desktop) indir ve kur.

### 2. Projeyi Başlat

Terminalda proje dizinine git:
```bash
cd "C:\Users\gurha\OneDrive\Masaüstü\php case"
```

Sonra şu komutu çalıştır:
```bash
docker-compose up --build
```

**İlk kez:** Biraz zaman alabilir (image download edilecek)

Başarıyla başlarsa şöyle yazacak:
```
✅ postgres_1  | "ready to accept connections"
✅ php_app_1   | AH00558: apache2: Could not reliably determine...
```

### 3. Uygulamaya Erişim

Tarayıcında aç:
```
http://localhost
```

Veya direkt:
```
http://localhost/index.php
```

### 4. PostgreSQL'e Erişim (opsiyonel)

psql CLI kullanmak istersen:
```bash
docker-compose exec postgres psql -U admin -d mydb
```

Veya pgAdmin:
```
https://pgadmin.io/download/
```
- Host: localhost
- Port: 5432
- User: admin
- Password: 1234

---

## 📁 Dosya Yapısı

```
.
├── docker-compose.yml    # Docker servisleri tanımı
├── Dockerfile            # PHP + Apache image
├── .env                  # Lokal geliştirme için (.env dosyası - localhost)
├── .env.docker           # Docker içinde kullanılır (postgres service name)
├── .dockerignore         # Docker'a yüklenmeyecek dosyalar
└── [PHP dosyaları]
```

---

## 🔄 İşlemler

### Uygulamayı Durdur
```bash
docker-compose down
```

### Logu Görmek
```bash
docker-compose logs -f php_app
```

### PostgreSQL Logları
```bash
docker-compose logs -f postgres
```

### Veritabanı Verilerini Sil (Temiz Başlangıç)
```bash
docker-compose down -v
docker-compose up --build
```

### Bir Container'da Komut Çalıştır
```bash
# PHP container'da
docker-compose exec php_app bash

# PostgreSQL container'da
docker-compose exec postgres bash
```

---

## ⚙️ Ayarlar

### Portu Değiştirmek
Docker Compose'ta (docker-compose.yml):

```yaml
php_app:
  ports:
    - "8080:80"  # Dışarıdan 8080, container içinde 80
```

Sonra: `http://localhost:8080`

### Veritabanı Bilgileri
[.env.docker](.env.docker) dosyasında:

```
DB_HOST=postgres      # ⚠️ Docker'ın service adı
DB_PORT=5432
DB_NAME=mydb
DB_USER=admin
DB_PASS=1234
```

---

## 🐛 Sorun Giderme

### "Connection refused" hatası
PostgreSQL hazır değil. Bekle:
```bash
docker-compose logs postgres
```

### "Port 80 zaten kullanımda"
Başka bir port kullan:
```yaml
ports:
  - "8080:80"  # 80 yerine 8080
```

### Veritabanı tabloları oluşturulmadı
init.php'de sorun olabilir. Container loglarını kontrol et:
```bash
docker-compose logs php_app
```

### Kod değişiklikleri görünmüyor
Projektin volume mapping var (live reload). Tarayıcıyı yenile (Ctrl+F5):
```bash
docker-compose down
docker-compose up
```

---

## 📚 Docker Komutları

```bash
# Hepsi birlikte
docker-compose up                 # Başlat
docker-compose down               # Durdur
docker-compose up -d              # Arka planda
docker-compose restart            # Restart
docker-compose logs -f            # Live loglar
docker-compose ps                 # Çalışan containerları göster
docker-compose exec [servis] bash # Container shell'ine gir
```

---

## 🎯 Geliştirme İşleri

**Kod değiştir** → Tarayıcıyı yenile → Değişiklikler görün ✅

Volume mapping sayesinde PHP dosyaları canlı olarak yüklenir.

---

## 📦 Production İçin

Production'da:
1. `docker-compose.yml`'i güvenlik için güncelleştir
2. Environment değişkenlerini rahasia manager'a taşı
3. PostgreSQL volume'ü externalize et
4. Reverse proxy (Nginx) ekle
5. SSL sertifikası ekle (Let's Encrypt)

---

Sorular? Bana sor! 🚀
