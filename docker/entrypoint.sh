#!/bin/sh
set -eu
umask 027
for directory in \
    /var/lib/business-contact-search \
    /var/www/html/data /var/www/html/data/website-downloads \
    /var/www/html/data/website-media /var/www/html/data/database-backups \
    /var/www/html/data/managed-businesses \
    /var/www/html/data/managed-businesses/logos \
    /var/www/html/data/managed-businesses/favicons \
    /var/www/html/data/managed-businesses/attachments \
    /var/www/html/uploads /var/www/html/uploads/kml \
    /var/www/html/uploads/logos /var/www/html/uploads/boundaries \
    /var/www/html/database/schema-exports; do
    mkdir -p "$directory"
    chown www-data:www-data "$directory"
    chmod 0750 "$directory"
done
exec docker-php-entrypoint "$@"
