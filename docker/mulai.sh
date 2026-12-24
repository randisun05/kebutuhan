#!/bin/sh
# PERAN: web (bawaan) | antrean | jadwal. Hanya web yang menjalankan migrasi; antrean dan jadwal menunggu web sehat (docker-compose.yml).
set -e
cd /app
sebagai() { exec runuser -u www-data -- "$@"; }
[ -n "$APP_KEY" ] || { echo "APP_KEY kosong. Jalankan: sh docker/buat-env.sh"; exit 1; }
case "${PERAN:-web}" in
    web)
        runuser -u www-data -- php artisan migrate --force
        [ -e public/storage ] || ln -s /app/storage/app/public public/storage
        . /etc/apache2/envvars
        rm -f "$APACHE_PID_FILE"
        exec apache2 -DFOREGROUND ;;
    antrean) sebagai php artisan queue:work --tries=3 --timeout=300 --max-time=3600 ;;
    jadwal) sebagai php artisan schedule:work ;;
    *) echo "PERAN tidak dikenal: $PERAN"; exit 1 ;;
esac
