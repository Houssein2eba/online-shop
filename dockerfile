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
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY app/ ./app/
COPY database/ ./database/
COPY public/ ./public/
COPY routes/ ./routes/
COPY --from=frontend-build /build/dist/ ./public/

EXPOSE 80