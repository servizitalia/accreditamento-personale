FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    && docker-php-ext-install intl pdo pdo_pgsql pdo_mysql opcache zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n    FallbackResource /index.php\n</Directory>\n' > /etc/apache2/conf-available/symfony.conf \
    && a2enconf symfony

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

COPY . .

RUN [ -f .env ] || touch .env \
    && APP_ENV=prod APP_DEBUG=0 APP_SECRET=build_dummy DATABASE_URL="postgresql://build:build@localhost:5432/build?serverVersion=16" MAILER_DSN="null://null" DEFAULT_URI="http://localhost" php bin/console importmap:install --no-interaction \
    && APP_ENV=prod APP_DEBUG=0 APP_SECRET=build_dummy DATABASE_URL="postgresql://build:build@localhost:5432/build?serverVersion=16" MAILER_DSN="null://null" DEFAULT_URI="http://localhost" php -d memory_limit=512M bin/console tailwind:build --minify \
    && APP_ENV=prod APP_DEBUG=0 APP_SECRET=build_dummy DATABASE_URL="postgresql://build:build@localhost:5432/build?serverVersion=16" MAILER_DSN="null://null" DEFAULT_URI="http://localhost" php bin/console asset-map:compile \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
