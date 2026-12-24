#!/bin/sh
# Buat .env.docker sekali, dengan APP_KEY dan sandi basis data acak. Berkas yang sudah ada tidak ditimpa.
set -e
cd "$(dirname "$0")/.."
[ -f .env.docker ] && { echo ".env.docker sudah ada, tidak diubah."; exit 0; }
acak() { head -c "$1" /dev/urandom | base64 | tr -d '\n'; }
sandi=$(acak 24 | tr -d '/+=')
umask 077
sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(acak 32)|" -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$sandi|" docker/env.contoh > .env.docker
{
    grep -E '^DB_(DATABASE|USERNAME|PASSWORD)=' .env.docker | sed 's/^DB_DATABASE/MARIADB_DATABASE/; s/^DB_USERNAME/MARIADB_USER/; s/^DB_PASSWORD/MARIADB_PASSWORD/'
    echo 'MARIADB_RANDOM_ROOT_PASSWORD=1'
} > .env.docker.db
echo ".env.docker dan .env.docker.db dibuat."
