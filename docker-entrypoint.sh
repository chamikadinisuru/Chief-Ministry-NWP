#!/bin/bash
set -e

# Ensure upload directories exist and are writable even when a volume is mounted
UPLOAD_DIRS=(
    "/var/www/html/uploads"
    "/var/www/html/uploads/sliders"
    "/var/www/html/uploads/news"
    "/var/www/html/uploads/gallery"
    "/var/www/html/uploads/downloads"
    "/var/www/html/uploads/procurement"
    "/var/www/html/uploads/officials"
    "/var/www/html/uploads/pages"
    "/var/www/html/uploads/profile"
    "/var/www/html/uploads/site"
    "/var/www/html/uploads/qr"
)

for dir in "${UPLOAD_DIRS[@]}"; do
    mkdir -p "$dir"
done

chown -R www-data:www-data /var/www/html/uploads
chmod -R 775 /var/www/html/uploads

exec "$@"
