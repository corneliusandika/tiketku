#!/bin/sh
# Dijalankan setiap container "app" menyala: siapkan folder, buat/ubah tabel, isi data awal.
set -e

cd /var/www/html
chown -R www-data:www-data writable public/uploads

if [ "$1" = "apache2-foreground" ]; then
    # Setelah server reboot, database bisa menyala lebih lambat. Tunggu sampai maksimal 2 menit.
    tries=0
    until php -r '
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @mysqli_connect(getenv("database_default_hostname"), getenv("database_default_username"),
            getenv("database_default_password"), getenv("database_default_database"));
        exit($db ? 0 : 1);'; do
        tries=$((tries + 1))
        if [ "$tries" -ge 60 ]; then
            echo "Database tidak bisa dihubungi. Cek: docker compose logs db" >&2
            exit 1
        fi
        echo "Menunggu database siap..."
        sleep 2
    done

    su -s /bin/sh www-data -c "php spark migrate --all"
    su -s /bin/sh www-data -c "php spark tiketin:seed-awal"
fi

exec docker-php-entrypoint "$@"
