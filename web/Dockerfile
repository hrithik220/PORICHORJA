# Porichorja web service — Laravel 13 + Inertia/React
#
# Build from the repository root:
#   docker build -f web/Dockerfile -t porichorja-web .
# Run:
#   docker run -p 8000:8000 --env-file web/.env porichorja-web

# ---- Stage 1: build the frontend assets -----------------------------------
FROM node:22-alpine AS assets

WORKDIR /app

# Install dependencies first so the layer is cached.
COPY web/package.json web/package-lock.json ./
RUN npm ci

COPY web/ ./

RUN npm run build


# ---- Stage 2: install PHP dependencies -------------------------------------
FROM php:8.3-fpm-alpine AS vendor

RUN apk add --no-cache \
        git \
        unzip \
        icu-dev \
        postgresql-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY web/composer.json web/composer.lock ./

# Install without running scripts so the image stays buildable without a
# database. The scripts run during the deploy step.
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

COPY web/ ./

RUN composer dump-autoload --optimize --no-dev --no-scripts


# ---- Stage 3: the runtime image --------------------------------------------
# The fpm variant is required: the container runs php-fpm behind nginx.
FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache \
        nginx \
        supervisor \
        libpq \
        icu-libs \
        libzip \
        oniguruma \
        postgresql-client \
    && docker-php-ext-install pdo_pgsql \
    # php-fpm ships with a www-data user; nginx runs its workers as it too.
    && mkdir -p /run/nginx /var/lib/nginx \
    && chown -R www-data:www-data /run/nginx /var/lib/nginx \
    && rm -rf /var/cache/apk/*

WORKDIR /app

# PHP configuration for production.
COPY docker/php-production.ini /usr/local/etc/php/conf.d/porichorja.ini

# Nginx serves the public directory and forwards PHP to FPM.
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf

COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

# Run as a non-root user.
RUN addgroup -g 1000 porichorja \
    && adduser -u 1000 -G porichorja -h /var/www/html -s /bin/sh porichorja \
    && chown -R porichorja:porichorja /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# The deploy step runs migrations and clears the caches.
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

# The application directory has to stay writable by the application user:
# the deploy step writes the compiled config, route and view caches.
RUN chown -R porichorja:porichorja /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

USER porichorja

EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8000/up || exit 1

CMD ["supervisord", "-c", "/etc/supervisord.conf"]
