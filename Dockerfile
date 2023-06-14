FROM php:8.1.16-apache

RUN apt-get update && apt-get install -y --no-install-recommends locales \ 
    libzip-dev \ 
    zip  \
    libpng-dev \
    libsnmp-dev

# IMAP 
RUN apt-get install -y libc-client-dev \
    libkrb5-dev && rm -r /var/lib/apt/lists/*

RUN docker-php-ext-configure imap --with-kerberos --with-imap-ssl
RUN docker-php-ext-install mysqli zip gd snmp imap

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && locale-gen

WORKDIR /var/www/html

COPY .htaccess-sample .htaccess
RUN a2enmod rewrite

COPY . .
RUN mkdir -p -m ugo+w upload 
RUN mkdir -p -m ugo+w logs 
RUN mkdir -p -m ugo+w media/upload

RUN chmod ugo+w application/cache
RUN chmod ugo+w media/upload

VOLUME /var/www/html/upload
VOLUME /var/www/html/logs
VOLUME /var/www/html/media/upload

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

CMD ["apache2-foreground"]
