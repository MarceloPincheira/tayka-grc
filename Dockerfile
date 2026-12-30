FROM composer:2 AS composer
FROM php:8.4-cli-alpine3.25
RUN apk upgrade --no-cache \
    && apk add --no-cache unzip git libpq libzip icu-libs icu-data-full libpng libjpeg-turbo freetype \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers postgresql-dev libzip-dev icu-dev libpng-dev libjpeg-turbo-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j4 pdo_pgsql bcmath pcntl zip intl gd exif \
    && pecl install redis-6.3.0 && docker-php-ext-enable redis \
    && apk del .build-deps && rm -rf /tmp/pear
COPY --from=composer /usr/bin/composer /usr/bin/composer
RUN printf 'upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/tayka.ini
RUN apk add --no-cache poppler-utils pandoc-cli util-linux-misc tesseract-ocr tesseract-ocr-data-spa
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
