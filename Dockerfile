FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions pdo_pgsql pdo_mysql bcmath gd intl zip opcache pcntl redis
WORKDIR /app

# PHP dependencies
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views \
 && composer dump-autoload --optimize --no-dev

# Frontend assets (Vite)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Final image
FROM base
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint
RUN setcap -r /usr/local/bin/frankenphp
EXPOSE 10000
CMD ["entrypoint"]
