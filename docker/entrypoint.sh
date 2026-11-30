#!/bin/sh
set -e

mkdir -p \
  /var/www/html/blog_api/writable/cache \
  /var/www/html/blog_api/writable/logs \
  /var/www/html/blog_api/writable/session \
  /var/www/html/blog_api/writable/uploads \
  /var/www/html/blog_api/public/uploads/images \
  /var/www/html/blog_api/public/uploads/videos/thumbnails

chown -R www-data:www-data \
  /var/www/html/blog_api/writable \
  /var/www/html/blog_api/public/uploads

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  echo "Running CodeIgniter migrations..."
  php /var/www/html/blog_api/spark migrate --all --no-interaction || true
fi

exec "$@"
