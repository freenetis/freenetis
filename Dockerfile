FROM php:5.6-apache

RUN sed -i 's/deb.debian.org/archive.debian.org/g;s|security.debian.org|archive.debian.org/|g;/stretch-updates/d' /etc/apt/sources.list && \
	apt-get update && \
	apt-get install -y --no-install-recommends locales libzip-dev zip libjpeg-dev libpng-dev libsnmp-dev

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && locale-gen

RUN docker-php-ext-configure gd --with-jpeg-dir && docker-php-ext-install mysql zip gd snmp

COPY --from=composer/composer:2.2-bin /composer /usr/bin/composer

WORKDIR /var/www/html

COPY .htaccess-sample .htaccess
RUN a2enmod rewrite remoteip

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

COPY . .
RUN mkdir -m ugo+w upload logs

VOLUME /var/www/html/upload
VOLUME /var/www/html/logs

EXPOSE 80

CMD ["apache2-foreground"]
