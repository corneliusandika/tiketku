#!/bin/sh
# Dijalankan setiap container "app" menyala: siapkan port, folder, buat/ubah tabel, isi data awal.
set -e

cd /var/www/html
mkdir -p writable/backups writable/cache writable/logs writable/session writable/uploads public/uploads/posters

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data writable public/uploads
fi

# Sesuaikan port Apache dengan $PORT (default 7860 untuk Hugging Face Spaces)
APP_PORT="${PORT:-7860}"
if ! grep -q "^Listen ${APP_PORT}\$" /etc/apache2/ports.conf; then
    if [ -w /etc/apache2/ports.conf ] && [ -w /etc/apache2/sites-available/000-default.conf ]; then
        sed -r "s/^Listen .*/Listen ${APP_PORT}/" /etc/apache2/ports.conf > /tmp/ports.conf
        cat /tmp/ports.conf > /etc/apache2/ports.conf
        sed -r "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf > /tmp/000-default.conf
        cat /tmp/000-default.conf > /etc/apache2/sites-available/000-default.conf
        rm -f /tmp/ports.conf /tmp/000-default.conf
    fi
fi

if [ "$1" = "apache2-foreground" ]; then
    # Tunggu database siap (maksimal 2 menit).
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

    if [ "$(id -u)" = "0" ]; then
        su -s /bin/sh www-data -c "php spark migrate --all"
        su -s /bin/sh www-data -c "php spark tiketin:seed-awal"
        if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
            su -s /bin/sh www-data -c "php spark tiketin:admin --name=\"${ADMIN_NAME:-Super Admin}\" --email=\"${ADMIN_EMAIL}\""
        fi
    else
        php spark migrate --all
        php spark tiketin:seed-awal
        if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
            php spark tiketin:admin --name="${ADMIN_NAME:-Super Admin}" --email="${ADMIN_EMAIL}"
        fi
    fi
fi

exec docker-php-entrypoint "$@"
