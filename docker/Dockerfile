# Image SIMONKEB: Apache + PHP 8.3. Satu image dipakai tiga layanan (web, antrean, jadwal); lihat docker-compose.yml.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# COMPOSER_DEV=1 hanya untuk data contoh (butuh Faker). Bawaan: tanpa paket pengembangan.
ARG COMPOSER_DEV=0
RUN if [ "$COMPOSER_DEV" = 1 ]; then F=; else F=--no-dev; fi; \
    composer install $F --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN if [ "$COMPOSER_DEV" = 1 ]; then F=; else F=--no-dev; fi; composer dump-autoload $F --optimize --no-scripts --ignore-platform-reqs

FROM ubuntu:24.04
RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        apache2 libapache2-mod-php8.3 php8.3-cli php8.3-bcmath php8.3-curl php8.3-gd php8.3-intl php8.3-mbstring php8.3-mysql \
        php8.3-opcache php8.3-sqlite3 php8.3-xml php8.3-zip ca-certificates curl tzdata \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
# Galat PHP dan Laravel di web ikut tampil di `docker compose logs`.
RUN ln -sf /dev/stderr /var/log/apache2/error.log
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /etc/php/8.3/apache2/conf.d/99-aplikasi.ini
WORKDIR /app
COPY --from=vendor /app ./
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && runuser -u www-data -- php artisan package:discover
# Riwayat `php artisan tinker` tidak bisa ditulis di rumah www-data.
ENV XDG_CONFIG_HOME=/tmp
EXPOSE 80
ENTRYPOINT ["sh", "/app/docker/mulai.sh"]
