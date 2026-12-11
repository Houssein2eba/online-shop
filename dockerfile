FROM node:22-alpine AS frontend-build

WORKDIR /build
COPY frontend/package.json ./
RUN npm install
COPY frontend/ ./
RUN npm run build

FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'upload_max_filesize=5M\npost_max_size=40M\nmax_file_uploads=7\n' > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html

COPY app/ ./app/
COPY database/ ./database/
COPY public/ ./public/
COPY routes/ ./routes/
COPY docker-entrypoint.sh /usr/local/bin/laptop-store-entrypoint
COPY --from=frontend-build /build/dist/ ./public/

RUN chmod +x /usr/local/bin/laptop-store-entrypoint

ENTRYPOINT ["/usr/local/bin/laptop-store-entrypoint"]
CMD ["apache2-foreground"]

EXPOSE 80