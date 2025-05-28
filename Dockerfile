FROM php:8.1.16-apache

RUN a2enmod rewrite 

RUN apt-get update && \
	apt-get install -y --no-install-recommends locales libzip-dev zip libjpeg-dev libpng-dev libsnmp-dev

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && locale-gen

RUN docker-php-ext-configure gd --with-jpeg && docker-php-ext-install mysqli zip gd snmp

COPY --from=composer/composer:2.2-bin /composer /usr/bin/composer

WORKDIR /var/www/html

RUN a2enmod rewrite remoteip

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

COPY . .
RUN mkdir -m ugo+w upload logs

VOLUME /var/www/html/upload
VOLUME /var/www/html/logs

EXPOSE 80

CMD ["apache2-foreground"]
