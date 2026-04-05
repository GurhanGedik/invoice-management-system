FROM php:8.2-apache

# PostgreSQL ve gerekli PHP eklentilerini yükle
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && apt-get clean

# Apache mod_rewrite'ı etkinleştir
RUN a2enmod rewrite

# Apache yapılandırmasını güncelle
RUN sed -i 's/DocumentRoot \/var\/www\/html/DocumentRoot \/var\/www\/html/g' /etc/apache2/sites-available/000-default.conf

# AllowOverride'ı kapat (güvenlik)
RUN echo '<Directory /var/www/html>' >> /etc/apache2/apache2.conf && \
    echo '    AllowOverride All' >> /etc/apache2/apache2.conf && \
    echo '    Require all granted' >> /etc/apache2/apache2.conf && \
    echo '</Directory>' >> /etc/apache2/apache2.conf

# Çalışma dizini
WORKDIR /var/www/html

# Proje dosyalarını kopyala
COPY . .

# Apache'i başlat
CMD ["apache2-foreground"]
