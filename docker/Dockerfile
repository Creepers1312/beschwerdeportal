# Beschwerdeportal – ein Dockerfile, zwei Images:
#   --target intern   interner Bereich (Betriebsrat), Migrationen, Hintergrunddienst
#   --target extern   nur das öffentliche Formular (ohne privaten Schlüssel, ohne Lesezugriff auf die Datenbank)
#   --target sicherung  Sicherungsdienst: wie intern, zusätzlich pg_dump und age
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
# Keine Bildbibliothek nötig: die Sicherheitsprüfung rechnet der Browser (pruefung.js)
COPY docker/apache-extern.conf /etc/apache2/sites-enabled/extern.conf
COPY docker/php-extern.ini /usr/local/etc/php/conf.d/zz-extern.ini
COPY extern/ /var/www/extern/
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s CMD curl -fsS -o /dev/null http://127.0.0.1:8080/gesund || exit 1
CMD ["apache2-foreground"]

# --- interner Bereich ---------------------------------------------------------------------------
FROM basis AS intern
# GD nur intern: hochgeladene Logos werden neu kodiert. Entwicklerpakete werden danach wieder entfernt,
# nur die von gd.so gebrauchten Laufzeitbibliotheken bleiben (Verfahren wie im offiziellen PHP-Image).
RUN gemerkt="$(apt-mark showmanual)" \
 && apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install gd \
 && apt-mark auto '.*' > /dev/null \
 && apt-mark manual $gemerkt > /dev/null \
 && find /usr/local/lib/php/extensions -name 'gd.so' -exec ldd '{}' ';' \
    | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) next; gsub("^/(usr/)?", "", so); print so }' \
    | sort -u | xargs -r dpkg-query --search | cut -d: -f1 | sort -u | xargs -r apt-mark manual > /dev/null \
 && apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php-intern.ini /usr/local/etc/php/conf.d/zz-intern.ini
COPY docker/apache-intern.conf /etc/apache2/sites-enabled/intern.conf
COPY docker/entrypoint-intern.sh /usr/local/bin/entrypoint-intern.sh
COPY intern/ /var/www/intern/
COPY --from=vendor /build/vendor /var/www/intern/vendor
COPY db/ /var/www/db/
# Anleitung mit Bildern und Videos (Hilfe)
COPY docs/anleitung/ /var/www/hilfe/
RUN chmod 755 /usr/local/bin/entrypoint-intern.sh && rm -rf /var/www/intern/tests
WORKDIR /var/www/intern
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s CMD curl -fsS -o /dev/null http://127.0.0.1:8080/gesund || exit 1
ENTRYPOINT ["entrypoint-intern.sh"]
CMD ["apache2-foreground"]

# --- Sicherungsdienst ---------------------------------------------------------------------------
# pg_dump in der Version des Datenbankservers (PostgreSQL 17) und age für verschlüsselte Sicherungen
FROM intern AS sicherung
USER root
RUN apt-get update \
 && apt-get install -y --no-install-recommends postgresql-client-17 age \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php-sicherung.ini /usr/local/etc/php/conf.d/zz-sicherung.ini
USER www-data
ENTRYPOINT []
HEALTHCHECK --interval=60s --timeout=10s --start-period=30s CMD php bin/sicherung.php --pruefen || exit 1
CMD ["php", "bin/sicherung.php"]
