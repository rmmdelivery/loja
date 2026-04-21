##############################
# 1) Builder PHP (Composer)
##############################
FROM public.ecr.aws/docker/library/composer:2 AS builder
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY . .

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_mysql \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-pdo_pgsql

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
# 3) Runtime (PHP CLI)
##############################
FROM public.ecr.aws/docker/library/php:8.2-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    git \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copia aplicação
COPY . .

# Copia vendor e build
COPY --from=builder /app/vendor ./vendor
COPY --from=asset_builder /app/public/build ./public/build

# Permissões
RUN chown -R www-data:www-data storage bootstrap/cache public/build

# Railway usa porta dinâmica
ENV PORT=8080

EXPOSE 8080

##############################
# START CORRETO PARA RAILWAY
##############################
CMD ["sh", "-c", "\
    echo 'Iniciando Laravel...'; \
    php artisan config:clear; \
    php artisan cache:clear; \
    php artisan route:clear; \
    php artisan view:clear; \
    echo 'Rodando migrations...'; \
    php artisan migrate --force; \
    echo 'Subindo servidor na porta $PORT'; \
    php artisan serve --host=0.0.0.0 --port=$PORT \
    "]
