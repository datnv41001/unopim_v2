#!/bin/bash

LOCK_FILE="/var/lock/unopim.lock"

if [ ! -f "$LOCK_FILE" ]; then
    composer install
    npm install
    php artisan unopim:install -n
    
    touch "$LOCK_FILE"
fi

# chown -R 1000:1000 /var/www/html

chmod -R 755 /var/www/html
chmod -R 777 /var/www/html/storage
chmod -R 777 /var/www/html/bootstrap/cache

# Hand back control to the default entrypoint
apache2-foreground
