FROM php:8.4.28-apache-bookworm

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

WORKDIR /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

COPY . .

RUN mkdir -p upload logs && \
    chown -R www-data:www-data upload logs

VOLUME ["/var/www/html/upload", "/var/www/html/logs"]

EXPOSE 80

CMD ["apache2-foreground"]
