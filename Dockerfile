# Pakai image PHP dengan Apache
FROM php:8.1-apache

# Copy semua file project ke folder web Apache
COPY . /var/www/html/

# (Opsional) kalau ada file composer.json, install dependency
# RUN docker-php-ext-install mysqli pdo pdo_mysql

# Expose port 80 untuk web server
EXPOSE 80