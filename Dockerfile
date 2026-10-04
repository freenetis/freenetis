FROM php:8.1.16-apache

# Debian 11 (bullseye) is past end of life. deb.debian.org still answers for the
# bullseye-security indices, but its pool no longer carries the .deb files, so
# every package the install below pulls from -security came back 404 and the
# build died on its first layer. The base image ships snapshot.debian.org lines
# for exactly this situation, commented out next to the live ones - switch over
# to them, which also pins apt to the package versions this image was published
# with. Staying on bullseye is deliberate: the imap extension needs
# libc-client-dev (a virtual package of uw-imap), and Debian dropped uw-imap in
# bookworm, so a newer base image would mean dropping imap from the app.
# Snapshot indices are older than apt's freshness window, hence Check-Valid-Until.
RUN sed -i \
		-e 's|^deb http://deb.debian.org|# deb http://deb.debian.org|' \
		-e 's|^# deb http://snapshot.debian.org|deb http://snapshot.debian.org|' \
		/etc/apt/sources.list && \
	printf 'Acquire::Check-Valid-Until "false";\nAcquire::Retries "5";\n' \
		> /etc/apt/apt.conf.d/10-snapshot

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
    docker-php-ext-configure imap --with-kerberos --with-imap-ssl && \
	docker-php-ext-install mysqli zip gd snmp imap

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
