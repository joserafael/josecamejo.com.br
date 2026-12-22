# Using an official PHP image as base image
FROM php:8.6.1-fpm-alpine

# Set working directory
WORKDIR /var/www/html

# Install runtime utilities (mysql-client for CLI, git & unzip for Composer)
RUN apk add --no-cache \
    mysql-client \
    git \
    unzip

# Install PHP extensions using docker-php-extension-installer
# (PECL was removed from official PHP 8.6+ images; this also cleans up build deps)
# Note: opcache is already built into PHP 8.5+
COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
    mysqli \
    pdo_mysql \
    zip \
    intl \
    gd \
    mbstring \
    exif \
    pcntl \
    bcmath

# Build phpredis directly via phpize (PECL was removed in PHP 8.6)
RUN apk add --no-cache --virtual .redis-build-deps $PHPIZE_DEPS zstd-dev lz4-dev \
    && apk add --no-cache zstd-libs lz4-libs \
    && curl -fsSL https://github.com/phpredis/phpredis/archive/refs/tags/6.4.0RC3.tar.gz -o /tmp/phpredis.tar.gz \
    && mkdir -p /tmp/phpredis \
    && tar -xzf /tmp/phpredis.tar.gz -C /tmp/phpredis --strip-components=1 \
    && cd /tmp/phpredis \
    && phpize \
    && ./configure --enable-redis-zstd=yes --enable-redis-lz4=yes --with-liblz4 \
    && make -j"$(nproc)" \
    && make install \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/phpredis /tmp/phpredis.tar.gz \
    && apk del .redis-build-deps

RUN php -r 'foreach (["dom","curl","zlib","openssl","redis"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing required PHP extension: {$ext}\n"); exit(1); } }'

# Install Composer globally
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Clear Composer cache before trying to create the project
# (Might be useful if we use composer create-project later)
RUN composer clear-cache


# Expose port 9000 and start php-fpm server
EXPOSE 9000
CMD ["php-fpm"]