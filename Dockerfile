FROM php:8.3-apache-bookworm
LABEL org.opencontainers.image.source="https://github.com/zeon1001/Business-Contact-Search"

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libpng-dev libjpeg62-turbo-dev \
        libwebp-dev libfreetype6-dev default-mysql-client \
        ca-certificates curl gzip procps iproute2 \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql pdo_pgsql gd \
    && a2enmod rewrite proxy proxy_http headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
# Explicit allowlist prevents local credentials, archives and legacy scripts entering the image.
COPY index.php ./
COPY app/ ./app/
COPY config/bootstrap.php ./config/bootstrap.php
COPY css/ ./css/
COPY js/ ./js/
COPY images/ ./images/
COPY public/ ./public/
COPY database/schema_application.sql database/schema_business_matches.sql database/schema_page_sessions.sql database/schema_managed_businesses.sql database/schema_business_social_media.sql ./database/
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY docker/init-schema.php /usr/local/bin/init-schema.php
RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p data uploads database/schema-exports /var/lib/business-contact-search

ENV APP_CONTAINER=1
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s \
    CMD curl --fail --silent http://localhost/healthz || exit 1
ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
