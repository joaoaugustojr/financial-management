# Production image: `docker build -t financial-management:<tag> .`
# Run it with deploy/compose.production.yaml.

FROM node:24-slim AS node

# Assets need PHP too: the Wayfinder Vite plugin runs `php artisan wayfinder:generate` during the build.
FROM serversideup/php:8.5-cli AS build
USER root
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack && corepack enable

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN COREPACK_ENABLE_DOWNLOAD_PROMPT=0 pnpm install --frozen-lockfile

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && pnpm run build \
    && rm -rf node_modules

FROM serversideup/php:8.5-fpm-nginx
USER root
# intl backs Number::currency (pt_BR money in validation messages).
RUN install-php-extensions intl
USER www-data

ENV PHP_OPCACHE_ENABLE=1

COPY --chown=www-data:www-data --from=build /var/www/html /var/www/html
