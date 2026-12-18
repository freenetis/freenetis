FROM php:8.4.29-apache-bookworm

RUN apt-get update && \
	apt-get install -y --no-install-recommends \
	    locales \
		libzip-dev \
		zip \
		libjpeg-dev \
		libpng-dev \
		libsnmp-dev \
		libc-client-dev \
		libkrb5-dev && \
	apt-get clean && \
	rm -r /var/lib/apt/lists/*

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && \
	locale-gen

RUN docker-php-ext-configure gd --with-jpeg && \
	docker-php-ext-install mysqli zip gd snmp

# imap was moved from PHP core to PECL in PHP 8.4
RUN PHP_OPENSSL=yes pecl install --configureoptions 'with-kerberos="yes" with-imap-ssl="yes"' imap && \
	docker-php-ext-enable imap

COPY --from=composer/composer:2.2-bin /composer /usr/bin/composer

RUN a2enmod rewrite remoteip

# PHP: production defaults (no display_errors) plus what the 1.1 DEB package
# set in its Apache config (see docker/php.ini).
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/freenetis.ini"

WORKDIR /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

# The image carries the complete application: production dependencies are
# installed here, not when the container starts. Installed before the sources
# are copied, so the layer is reused until composer.lock changes.
COPY application/vendors/composer.json application/vendors/composer.lock application/vendors/
RUN composer install --no-dev --no-autoloader --no-scripts --no-interaction --no-progress -d application/vendors/

COPY . .

RUN composer dump-autoload --no-dev --optimize -d application/vendors/

# Uploaded files live outside the web root, so they are only served through
# the application's access checks (files/download).
ENV FREENETIS_FILES_BASEPATH=/var/www/files/

# Everything the application writes at runtime.
RUN mkdir -p upload logs media/files/emails application/cache /var/www/files && \
    chown -R www-data:www-data upload logs media/files/emails application/cache /var/www/files

VOLUME ["/var/www/html/upload", "/var/www/html/logs", "/var/www/html/media/files/emails", "/var/www/files"]

EXPOSE 80

CMD ["apache2-foreground"]
