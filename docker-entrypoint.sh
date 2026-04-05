#!/bin/bash

# .env dosyasını kontrol et
if [ ! -f /var/www/html/.env ]; then
    echo "⚠️  .env dosyası bulunamadı!"
    exit 1
fi

# Environment değişkenlerini yükle
export $(cat /var/www/html/.env | grep -v '#' | xargs)

# PostgreSQL'i bekleme (önemli!)
echo "⏳ PostgreSQL'i bekleniyor..."
sleep 10

# Apache başlat
echo "🚀 Apache başlatılıyor..."
exec apache2-foreground
