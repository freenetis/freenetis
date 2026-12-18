FROM debian:bookworm-slim

# PHP 5.6 is EOL upstream, security fixes are provided by deb.sury.org.
# Minimal package version with backported fixes from PHP 8.2.37
# (December 2026, CVE-2026-151113, CVE-2026-128988 and others). Raise it
# with each security release, it also invalidates the cached layer with
# older packages.
ARG PHP_MIN_VERSION=5.6.40-114
RUN apt-get update && \
	apt-get install -y --no-install-recommends ca-certificates curl lsb-release && \
	curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb && \
	dpkg -i /tmp/debsuryorg-archive-keyring.deb && \
	rm /tmp/debsuryorg-archive-keyring.deb && \
	echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php.list && \
	apt-get update && \
	apt-get install -y --no-install-recommends \
		locales \
		zip \
		apache2 \
		libapache2-mod-php5.6 \
		php5.6-cli \
		php5.6-curl \
		php5.6-gd \
		php5.6-mbstring \
		php5.6-mysql \
		php5.6-snmp \
		php5.6-sqlite3 \
		php5.6-xml \
		php5.6-zip && \
	rm -rf /var/lib/apt/lists/* && \
	PHP_VERSION=$(dpkg-query -W -f='${Version}' php5.6-common) && \
	echo "Installed php5.6 $PHP_VERSION, required at least $PHP_MIN_VERSION" && \
	dpkg --compare-versions "$PHP_VERSION" ge "$PHP_MIN_VERSION"

RUN sed -i 's/^# \(cs_CZ.UTF-8 UTF-8\|en_US.UTF-8 UTF-8\)/\1/' /etc/locale.gen && locale-gen

# Apache setup compatible with the former php:5.6-apache image
RUN printf '<Directory /var/www/>\n\tOptions -Indexes\n\tAllowOverride All\n</Directory>\nDirectoryIndex index.php index.html\n' > /etc/apache2/conf-available/freenetis.conf && \
	echo "RemoteIPHeader X-Real-IP\nRemoteIPInternalProxy 172.0.0.0/8" > /etc/apache2/conf-available/remoteip.conf && \
	a2enconf freenetis remoteip && \
	a2enmod rewrite remoteip && \
	ln -sfT /dev/stderr /var/log/apache2/error.log && \
	ln -sfT /dev/stdout /var/log/apache2/access.log && \
	ln -sfT /dev/stdout /var/log/apache2/other_vhosts_access.log && \
	rm -f /var/www/html/index.html

WORKDIR /var/www/html

COPY .htaccess-sample .htaccess

COPY . .
RUN mkdir -m ugo+w upload logs media/upload && \
	chmod ugo+w application/vendors/vendor/mpdf/mpdf/tmp

VOLUME /var/www/html/upload
VOLUME /var/www/html/logs
VOLUME /var/www/html/media/upload

COPY docker-entrypoint.sh /usr/local/bin/
ENTRYPOINT ["docker-entrypoint.sh"]

EXPOSE 80

STOPSIGNAL SIGWINCH

CMD ["apache2ctl", "-D", "FOREGROUND"]
