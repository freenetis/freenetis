FROM php:5.6-apache

RUN sed -i 's/deb.debian.org/archive.debian.org/g;s|security.debian.org|archive.debian.org/|g;/stretch-updates/d' /etc/apt/sources.list && \
	apt-get --allow-unauthenticated update && \
	apt-get --allow-unauthenticated install -y --no-install-recommends locales libzip-dev zip libjpeg-dev libpng-dev libsnmp-dev

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && locale-gen

RUN docker-php-ext-configure gd --with-jpeg-dir && docker-php-ext-install mysqli zip gd snmp

WORKDIR /var/www/html

COPY .htaccess-sample .htaccess
RUN echo "RemoteIPHeader X-Real-IP\nRemoteIPInternalProxy 172.0.0.0/8" > /etc/apache2/conf-enabled/remoteip.conf && a2enmod rewrite remoteip

COPY . .
RUN mkdir -m ugo+w upload logs media/upload

VOLUME /var/www/html/upload
VOLUME /var/www/html/logs
VOLUME /var/www/html/media/upload

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

EXPOSE 80

CMD ["apache2-foreground"]
