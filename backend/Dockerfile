# Image du backend : PHP 8.2 + Apache + extensions nécessaires à CodeIgniter 4
# (bcmath accélère le chiffrement des notifications push)
FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip git \
 && docker-php-ext-install intl mysqli zip opcache bcmath \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

# OPcache : garde le PHP compilé en mémoire. En développement, il revérifie
# les fichiers à chaque requête, donc les modifications sont prises en compte tout de suite.
RUN printf '%s\n' \
    'opcache.enable=1' \
    'opcache.validate_timestamps=1' \
    'opcache.revalidate_freq=0' \
    'opcache.memory_consumption=128' \
    'opcache.max_accelerated_files=20000' \
    'realpath_cache_size=4096K' \
    'realpath_cache_ttl=600' \
    > /usr/local/etc/php/conf.d/dev-performance.ini

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# CodeIgniter sert le site depuis le dossier public/ et utilise son .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/codeigniter.conf \
 && a2enconf codeigniter

WORKDIR /var/www/html
