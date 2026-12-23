FROM php:8.4-cli-bookworm

RUN docker-php-ext-install pdo_mysql

WORKDIR /app
COPY . /app

USER www-data
EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "/app", "/app/router.php"]
