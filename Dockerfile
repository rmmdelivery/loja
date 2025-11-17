##############################
# 1) Builder (Composer)
##############################
FROM public.ecr.aws/docker/library/composer:2 AS builder

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

# Copia os arquivos do Composer
COPY composer.json composer.lock ./

# Instala as dependências PHP (sem dev)
# Ignoramos os checks de extensão aqui porque o runtime final
# (imagem PHP) é que precisa ter as extensões instaladas.
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_mysql \
    --ignore-platform-req=ext-gd

# Copia o restante do código para o builder (se precisar de autoload de classes custom)
COPY . .

##############################
# 2) Runtime (PHP + Apache)
##############################
FROM public.ecr.aws/docker/library/php:8.2-apache

# Instala extensões necessárias: GD e PDO MySQL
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
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Diretório de trabalho da aplicação
WORKDIR /var/www/html

# Copia o código da aplicação (incluindo public, app, etc.)
COPY . .

# Copia o vendor gerado no estágio builder
COPY --from=builder /app/vendor ./vendor

# Permissões para storage e cache do Laravel
RUN chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]
