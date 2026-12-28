FROM php:8.3-cli
# pdo_sqlite and mbstring are included in the official image.
WORKDIR /app
COPY . .
RUN mkdir data && chown www-data data
USER www-data
EXPOSE 8000
# Small installs only. For real traffic use nginx + php-fpm with public/ as the web root.
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]
