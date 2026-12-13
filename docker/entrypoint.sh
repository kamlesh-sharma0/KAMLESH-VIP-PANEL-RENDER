#!/bin/sh
set -e

# Write CodeIgniter's .env from the Render/Neon environment.
php /usr/local/bin/render-env.php

# Render routes traffic to $PORT (default 10000).
PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
