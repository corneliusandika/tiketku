#!/bin/sh
# Pengganti cron: lepas stok booking kedaluwarsa tiap menit, backup database sekali sehari setelah jam 02.00.
cd /var/www/html
last_backup=""

while true; do
    php spark bookings:expire > /dev/null 2>&1 || true

    today="$(date +%F)"
    if [ "$(date +%H)" = "02" ] && [ "$last_backup" != "$today" ]; then
        php spark db:backup --keep 14 && last_backup="$today"
    fi

    sleep 60
done
