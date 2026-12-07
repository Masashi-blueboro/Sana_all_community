FROM php:8.3-apache

ENV APP_ENV=production APP_DEBUG=false CACHE_STORE=file MYSQL_ATTR_SSL_CA=/etc/ssl/certs/tidb-ca.pem

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libfreetype-dev \
    libonig-dev \
    libxml2-dev \
    ca-certificates \
    nodejs \
    npm \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring zip exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN printf 'upload_max_filesize=6M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/uploads.ini

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf
RUN a2enmod rewrite

# Allow Apache to serve public/storage (symlink to storage/app/public) for uploaded images.
RUN printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    Options -Indexes +FollowSymLinks\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel-storage.conf \
    && a2enconf laravel-storage

WORKDIR /var/www/html
COPY . .
COPY tidb-ca.pem /etc/ssl/certs/tidb-ca.pem

# Never let a local Vite dev-server marker override production assets.
RUN rm -f public/hot

RUN composer install --no-dev --optimize-autoloader
RUN if [ -f package.json ]; then npm ci && npm run build; fi

RUN docker-php-ext-enable opcache \
    && { \
      echo 'opcache.enable=1'; \
      echo 'opcache.memory_consumption=128'; \
      echo 'opcache.max_accelerated_files=10000'; \
      echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/resources/lang

COPY deploy.sh /usr/local/bin/deploy.sh
RUN chmod +x /usr/local/bin/deploy.sh

CMD ["/usr/local/bin/deploy.sh"]
