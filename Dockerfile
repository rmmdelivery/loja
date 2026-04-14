##############################
# 1) Builder PHP (Composer)
##############################
FROM public.ecr.aws/docker/library/composer:2 AS builder
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

# Instala dependências PHP (sem dev)
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_mysql \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-pdo_pgsql

# Copia restante do projeto
COPY . .

##############################
# 2) Builder FRONT (Vite / Node)
##############################
FROM node:22-alpine AS asset_builder
WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm install

COPY . .
RUN npm run build

##############################
# 3) Runtime (PHP + Apache)
##############################
FROM public.ecr.aws/docker/library/php:8.2-apache

# Instala extensões necessárias
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        mariadb-client \
        git \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/* \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copia aplicação
COPY . .

# Copia vendor do builder
COPY --from=builder /app/vendor ./vendor

# Copia build do frontend
COPY --from=asset_builder /app/public/build ./public/build

# Permissões
RUN chown -R www-data:www-data storage bootstrap/cache public/build

EXPOSE 80

##############################
# START CORRIGIDO
##############################
CMD ["sh", "-c", "\
echo 'Iniciando aplicação...' && \
php artisan key:generate --force || true && \
sleep 5 && \
echo 'Rodando migrations...' && \
php artisan migrate --force || echo 'Erro ao rodar migrations' && \
echo 'Subindo Apache...' && \
exec apache2-foreground \
"]


