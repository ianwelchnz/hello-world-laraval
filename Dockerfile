FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    build-essential \
    libonig-dev \
    && docker-php-ext-install mbstring \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
