##############################
# 1) Builder PHP (Composer)
##############################
FROM public.ecr.aws/docker/library/composer:2 AS builder
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

# Instala dependências PHP (sem dev, sem scripts do artisan)
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_mysql \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-pdo_pgsql

# Copia o resto do código para o builder (se precisar de autoload, etc.)
COPY . .

##############################
# 2) Builder FRONT (Vite / Node)
##############################
FROM node:22-alpine AS asset_builder
WORKDIR /app

# Dependências JS
COPY package.json ./
RUN npm install

# Copia o código (resources, vite.config.js, etc.) e gera o build
COPY . .
RUN npm run build

##############################
# 3) Runtime (PHP + Apache)
##############################
FROM public.ecr.aws/docker/library/php:8.2-apache

# Extensões do PHP e Apache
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
    && rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf \
    && rm -f /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf \
    && rm -f /etc/apache2/mods-enabled/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.conf \
    && a2enmod mpm_prefork rewrite \
    && rm -rf /var/lib/apt/lists/* \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Pasta da aplicação no container
WORKDIR /var/www/html

# Copia o código da aplicação
COPY . .

# Copia o vendor gerado pelo Composer
COPY --from=builder /app/vendor ./vendor

# Copia o build do Vite gerado pelo Node
COPY --from=asset_builder /app/public/build ./public/build

# Permissões (inclui public/build)
RUN chown -R www-data:www-data storage bootstrap/cache public/build

EXPOSE 80
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf; a2enmod mpm_prefork rewrite >/dev/null 2>&1 || true; echo 'Aguardando banco ficar pronto...'; until php artisan migrate:status >/dev/null 2>&1; do echo 'Banco ainda indisponível, tentando novamente...'; sleep 3; done; php artisan migrate --force || exit 1; exec apache2-foreground"]
