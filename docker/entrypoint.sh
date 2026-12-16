#!/bin/sh
# Dijalankan setiap container "app" menyala: siapkan port, folder, buat/ubah tabel, isi data awal.
set -e

cd /var/www/html
chown -R www-data:www-data writable public/uploads

# Sesuaikan port Apache dengan $PORT (Render memakai 10000, Docker Compose lokal memakai 80)
APP_PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${APP_PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ "$1" = "apache2-foreground" ]; then
    # Setelah server reboot, database bisa menyala lebih lambat. Tunggu sampai maksimal 2 menit.
    tries=0
    until php -r '
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = mysqli_init();
        $flags = 0;
        if (filter_var(getenv("DB_SSL") ?: false, FILTER_VALIDATE_BOOLEAN)) {
            $ca = getenv("DB_SSL_CA") ?: "/etc/ssl/certs/ca-certificates.crt";
            mysqli_ssl_set($db, null, null, $ca, null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }
        $port = (int) (getenv("database_default_port") ?: 3306);
        $ok = @mysqli_real_connect(
            $db,
            getenv("database_default_hostname"),
            getenv("database_default_username"),
            getenv("database_default_password"),
            getenv("database_default_database"),
            $port,
            null,
            $flags
        );
        exit($ok ? 0 : 1);'; do
        tries=$((tries + 1))
        if [ "$tries" -ge 60 ]; then
            echo "Database tidak bisa dihubungi. Cek konfigurasi database." >&2
            exit 1
        fi
        echo "Menunggu database siap..."
        sleep 2
    done

    su -s /bin/sh www-data -c "php spark migrate --all"
    su -s /bin/sh www-data -c "php spark tiketin:seed-awal"

    if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
        su -s /bin/sh www-data -c "php spark tiketin:admin --name=\"${ADMIN_NAME:-Super Admin}\" --email=\"${ADMIN_EMAIL}\""
    fi
fi

exec docker-php-entrypoint "$@"
