#!/usr/bin/env bash
set -euo pipefail

# Skrip Setup Otomatis Monitoring CCTV di VPS Ubuntu (22.04 / 24.04 LTS)
# Jalankan sebagai root: bash deploy/setup-ubuntu.sh

APP_DIR="/var/www/MonitoringCCTV"
HLS_DIR="${APP_DIR}/public/hls"

echo "============================================================"
echo "  SETUP VPS LINUX - MONITORING CCTV PTPN IV"
echo "============================================================"

if [ ! -d "$APP_DIR" ]; then
    echo "ERROR: Folder $APP_DIR tidak ditemukan."
    echo "Pastikan proyek sudah diletakkan di $APP_DIR terlebih dahulu."
    exit 1
fi

echo "[1/6] Memperbarui paket Ubuntu & menginstall Nginx, PHP-FPM, FFmpeg..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx ffmpeg git unzip curl sqlite3 \
    php-fpm php-cli php-sqlite3 php-mbstring php-xml php-curl php-zip php-gd

# Pastikan symlink /run/php/php-fpm.sock mengarah ke socket versi PHP yang terinstall
PHP_SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | head -n 1 || true)
if [ -n "$PHP_SOCK" ] && [ "$PHP_SOCK" != "/run/php/php-fpm.sock" ]; then
    sed -i "s|/run/php/php-fpm.sock|${PHP_SOCK}|g" "${APP_DIR}/deploy/nginx-ubuntu.conf"
fi

echo "[2/6] Menginstall Composer (jika belum ada)..."
if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo "[3/6] Menyiapkan aplikasi Laravel & dependensi..."
cd "$APP_DIR"
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# Pastikan format baris .env kompatibel Linux (LF) & FFMPEG_PATH mengarah ke FFmpeg Linux
sed -i 's/\r$//' .env
sed -i 's|^FFMPEG_PATH=.*|FFMPEG_PATH=/usr/bin/ffmpeg|' .env
sed -i 's|^APP_ENV=.*|APP_ENV=production|' .env
sed -i 's|^APP_DEBUG=.*|APP_DEBUG=false|' .env

composer install --no-dev --optimize-autoloader --no-interaction

mkdir -p database storage/app/hls storage/framework/sessions storage/framework/views storage/framework/cache "$HLS_DIR"
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    php artisan migrate --seed --force
fi

echo "[4/6] Memasang RAM Disk (tmpfs 1 GB) untuk folder /public/hls..."
if ! mountpoint -q "$HLS_DIR"; then
    mount -t tmpfs -o size=1G,mode=0775 tmpfs "$HLS_DIR"
fi
if ! grep -q "$HLS_DIR" /etc/fstab; then
    echo "tmpfs ${HLS_DIR} tmpfs defaults,noatime,nosuid,nodev,size=1G,mode=0775 0 0" >> /etc/fstab
fi

echo "[5/6] Mengatur hak akses folder & optimasi cache Laravel..."
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database" "$HLS_DIR"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database" "$HLS_DIR"

su -s /bin/bash www-data -c "php artisan config:cache"
su -s /bin/bash www-data -c "php artisan route:cache"
su -s /bin/bash www-data -c "php artisan view:cache"

echo "[6/6] Mengaktifkan Nginx..."
cp "${APP_DIR}/deploy/nginx-ubuntu.conf" /etc/nginx/sites-available/cctv
rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/cctv /etc/nginx/sites-enabled/cctv
nginx -t
systemctl restart nginx
systemctl enable nginx

echo "============================================================"
echo "  SELESAI! Monitoring CCTV siap diakses di IP Server Anda."
echo "  Tips: Gunakan Cloudflare Tunnel / Cloudflare Proxy untuk HTTPS + Cache .ts."
echo "============================================================"
