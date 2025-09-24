# ---------- estágio 1: vendors (Composer) ----------
FROM composer:2 AS vendor
WORKDIR /app

# Copia manifestos para cache mais eficiente
COPY composer.json composer.lock ./

# Instala vendors sem dev; ignora ext que não existem neste estágio
# (no runtime as extensões serão instaladas de verdade)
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

# Pacotes para GD e MySQL
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    default-mysql-client \
    zip unzip git \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install gd pdo_mysql \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copia código da aplicação
COPY . .

# Copia vendors do estágio anterior
COPY --from=vendor /app/vendor ./vendor

# Apache servindo a pasta public/
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Permissões mínimas
RUN chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
CMD ["apache2-foreground"]
