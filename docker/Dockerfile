# Beschwerdeportal – ein Dockerfile, zwei Images:
#   --target intern   interner Bereich (Betriebsrat), Migrationen, Hintergrunddienst
#   --target extern   nur das öffentliche Formular (ohne privaten Schlüssel, ohne Lesezugriff auf die Datenbank)
# Beide laufen als www-data auf Port 8080, mit schreibgeschütztem Dateisystem (siehe docker-compose.yml).

FROM composer:2 AS vendor
WORKDIR /build
COPY intern/composer.json intern/composer.lock ./
COPY intern/src ./src
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader --classmap-authoritative

FROM php:8.3-apache AS basis
# apt-get upgrade holt die Sicherheits-Updates der Debian-Pakete beim Bau (deploy.sh baut mit --pull)
RUN apt-get update \
 && apt-get upgrade -y \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql opcache \
 && a2enmod rewrite headers remoteip \
 && a2dismod -f status autoindex negotiation \
 && a2disconf other-vhosts-access-log serve-cgi-bin localized-error-pages \
 && rm -rf /var/lib/apt/lists/*
# Apache ohne root: Laufzeitdateien nach /tmp (tmpfs), Port 8080
ENV APACHE_RUN_DIR=/tmp/apache2 APACHE_LOCK_DIR=/tmp/apache2 APACHE_PID_FILE=/tmp/apache2/apache2.pid
RUN echo 'Listen 8080' > /etc/apache2/ports.conf \
 && rm -f /etc/apache2/sites-enabled/*
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-beschwerdeportal.ini
COPY docker/apache-sicherheit.conf /etc/apache2/conf-enabled/zz-sicherheit.conf

# --- externer Bereich ---------------------------------------------------------------------------
FROM basis AS extern
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libfreetype-dev fonts-dejavu-core \
 && docker-php-ext-configure gd --with-freetype \
 && docker-php-ext-install gd \
 && rm -rf /var/lib/apt/lists/*
COPY docker/apache-extern.conf /etc/apache2/sites-enabled/extern.conf
COPY docker/php-extern.ini /usr/local/etc/php/conf.d/zz-extern.ini
COPY extern/ /var/www/extern/
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s CMD curl -fsS -o /dev/null http://127.0.0.1:8080/gesund || exit 1
CMD ["apache2-foreground"]

# --- interner Bereich ---------------------------------------------------------------------------
FROM basis AS intern
COPY docker/apache-intern.conf /etc/apache2/sites-enabled/intern.conf
COPY docker/entrypoint-intern.sh /usr/local/bin/entrypoint-intern.sh
COPY intern/ /var/www/intern/
COPY --from=vendor /build/vendor /var/www/intern/vendor
COPY db/ /var/www/db/
RUN chmod 755 /usr/local/bin/entrypoint-intern.sh && rm -rf /var/www/intern/tests
WORKDIR /var/www/intern
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s CMD curl -fsS -o /dev/null http://127.0.0.1:8080/gesund || exit 1
ENTRYPOINT ["entrypoint-intern.sh"]
CMD ["apache2-foreground"]
