# ---------- estágio 1: vendors (Composer) ----------
FROM composer:2 AS vendor
WORKDIR /app

# Copia somente os manifests para cache eficiente
COPY composer.json composer.lock ./

# Instala vendors sem dev e ignora ext. ausentes no estágio de build
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_mysql \
    --ignore-platform-req=ext-gd

# ---------- estágio 2: runtime (PHP + Apache) ----------
FROM php:8.2-apache

# Pacotes necessários p/ GD e ferramentas básicas
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    git \
    unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copia código
COPY . .

# Copia vendors do estágio anterior
COPY --from=vendor /app/vendor ./vendor

# Apache servindo a pasta public/
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Permissões mínimas
RUN chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
CMD ["apache2-foreground"]
