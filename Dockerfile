# Production image for Coolify (PHP 8.4 + Horizon worker via start-production.sh).
# Build frontend assets locally or in CI, then commit public/build before deploy.

FROM php:8.4-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        pdo_pgsql \
        zip \
        bcmath \
        intl \
        opcache \
        pcntl \
        gd \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

COPY . .

RUN test -f public/build/manifest.json || test -f public/build/.vite/manifest.json \
    || (echo "Missing Vite build: run npm run build and commit public/build." >&2; exit 1)

RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi \
    && chmod +x scripts/start-production.sh \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache

ENV APP_ROOT=/app

EXPOSE 8000

CMD ["bash", "scripts/start-production.sh"]
