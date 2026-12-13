FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpq-dev libicu-dev libonig-dev libzip-dev unzip \
 && docker-php-ext-install pgsql pdo_pgsql intl mbstring zip \
 && a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!<Directory /var/www/>!<Directory /var/www/html/public>!g' /etc/apache2/apache2.conf \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html
COPY docker/render-env.php /usr/local/bin/render-env.php
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
 && mkdir -p writable/cache writable/logs writable/session writable/debugbar writable/uploads \
 && chown -R www-data:www-data writable

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
