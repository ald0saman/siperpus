FROM php:8.3-apache

# Dependency sistem untuk ekstensi GD, Zip, Intl, XML (kebutuhan Dompdf)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        intl \
        mbstring \
        pdo_mysql \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan modul Apache yang diperlukan
RUN a2enmod rewrite headers

# Arahkan DocumentRoot langsung ke folder public/ agar config/, includes/, reports/, vendor/ di luar web root
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '%s\n' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        '<Directory /var/www/html/public>' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/siperpus-security.conf \
    && a2enconf siperpus-security

# Konfigurasi PHP produksi
RUN printf '%s\n' \
    'display_errors = Off' \
    'display_startup_errors = Off' \
    'log_errors = On' \
    'expose_php = Off' \
    'memory_limit = 256M' \
    'date.timezone = Asia/Makassar' \
    > /usr/local/etc/php/conf.d/siperpus.ini

WORKDIR /var/www/html

# Install dependency Composer (Dompdf) tanpa dev package
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Salin kode aplikasi
COPY config/ ./config/
COPY includes/ ./includes/
COPY public/ ./public/
COPY reports/ ./reports/

RUN chown -R www-data:www-data /var/www/html
