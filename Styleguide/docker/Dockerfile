# syntax=docker/dockerfile:1
FROM dunglas/frankenphp:1.13.4-php8.3-bookworm@sha256:12e0098404972ba606b3f8a15540ef2fe91e38a3cf4ef2ed0def1ba58205a796 AS php
# Required by the root lock (freshleafmedia/autofocus).
RUN install-php-extensions imagick
WORKDIR /app

FROM php AS dependencies
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
COPY ComponentLibrary/source/php ./ComponentLibrary/source/php
COPY Styleguide/source/php ./Styleguide/source/php
RUN --mount=type=secret,id=github_token,required=true \
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_AUTH="{\"github-oauth\":{\"github.com\":\"$(cat /run/secrets/github_token)\"}}" \
    composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader

FROM node:24-bookworm-slim AS frontend
WORKDIR /app/Styleguide
COPY Styleguide/package.json Styleguide/package-lock.json ./
RUN --mount=type=secret,id=github_token,required=true \
    printf '//npm.pkg.github.com/:_authToken=%s\n@helsingborg-stad:registry=https://npm.pkg.github.com\n' \
        "$(cat /run/secrets/github_token)" > .npmrc \
    && npm ci --ignore-scripts --no-audit --no-progress \
    && rm .npmrc
COPY --from=dependencies /app/vendor /app/vendor
COPY build/materialSymbols.mjs /app/build/
COPY Styleguide/assets ./assets
COPY Styleguide/source ./source
COPY Styleguide/build-design-tokens.mjs Styleguide/component-design-tokens.json Styleguide/postcss.config.js Styleguide/vite.config.mjs ./
# Keep runtime docs data and Blade examples, not frontend build inputs.
RUN npm run build \
    && find source -type f \( -name '*.ts' -o -name '*.js' -o -name '*.scss' \) -delete

FROM php
LABEL org.opencontainers.image.source="https://github.com/helsingborg-stad/municipio"
COPY --from=dependencies /app/vendor ./vendor
COPY --from=dependencies /app/ComponentLibrary ./ComponentLibrary
WORKDIR /app/Styleguide
COPY --from=frontend /app/Styleguide/source ./source
COPY --from=frontend /app/Styleguide/assets ./public/assets
COPY --from=frontend /app/Styleguide/component-design-tokens.json ./
COPY Styleguide/views ./views
COPY Styleguide/config.php Styleguide/index.php Styleguide/Public.php ./
COPY Styleguide/favicon.ico ./public/
COPY Styleguide/docker/public/ ./public/
COPY Styleguide/docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 Styleguide/docker/docker-entrypoint.sh /usr/local/bin/styleguide-entrypoint
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && ln -s public/assets assets \
    && mkdir -p cache \
    && chown www-data:www-data cache \
    && chown -R www-data:www-data /config/caddy /data/caddy \
    && setcap -r /usr/local/bin/frankenphp
USER www-data
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/styleguide-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
