FROM php:8.2.36-fpm-alpine3.24

# install packages
RUN apk --update --no-cache add git

# configure php
COPY docker/php-fpm/override.ini $PHP_INI_DIR/conf.d/override.ini

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd pdo_mysql opcache zip intl bcmath tidy gmp apcu

COPY --from=composer /usr/bin/composer /usr/bin/composer

# entry
COPY docker/php-fpm/entry.sh /entry.sh
RUN chmod 755 /entry.sh

#  workdir
WORKDIR /usr/local/apache2/htdocs

# copy app
COPY . .

# composer
RUN composer install --no-interaction
RUN composer dump-env prod

# run
CMD /entry.sh ${DATABASE_SERVER} ${DATABASE_PORT}; php-fpm

EXPOSE 9000
