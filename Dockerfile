FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install mysqli gd curl \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers expires

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY . /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/inosakti-entrypoint

RUN chmod 0755 /usr/local/bin/inosakti-entrypoint \
    && mkdir -p /var/www/html/assets/uploads/products/agent

EXPOSE 80

ENTRYPOINT ["inosakti-entrypoint"]
CMD ["apache2-foreground"]
