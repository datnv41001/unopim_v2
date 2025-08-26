FROM php:8.3-fpm

# Khai báo ARG để nhận UID/GID động
ARG USER_ID=1000
ARG GROUP_ID=1000

# Tạo group và user trùng UID/GID host, nếu chưa có
RUN groupadd -g $GROUP_ID appuser \
    && useradd -u $USER_ID -g appuser -m -s /bin/bash appuser

# Thư mục làm việc
WORKDIR /var/www/html

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

# Cài đặt các package hệ thống cần thiết
RUN apt-get update && apt-get install -y \
    procps \
    psmisc \
    lsof \
    net-tools

# Cài đặt các package PHP và extension cần thiết
RUN apt-get install -y \
    supervisor \
    git \
    curl \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    unzip \
    zip \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libgif-dev \
    libfreetype6-dev \
    libicu-dev

# Cài đặt extension GD
RUN docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype

# Cài đặt extension intl 
RUN docker-php-ext-configure intl

# Cài đặt các extension PHP phổ biến
RUN docker-php-ext-install pdo_mysql && echo "pdo_mysql OK"
RUN docker-php-ext-install mbstring && echo "mbstring OK" 
RUN docker-php-ext-install exif && echo "exif OK"
RUN docker-php-ext-install pcntl && echo "pcntl OK"
RUN docker-php-ext-install bcmath && echo "bcmath OK"
RUN docker-php-ext-install gd && echo "gd OK"
RUN docker-php-ext-install zip && echo "zip OK"
RUN docker-php-ext-install intl && echo "intl OK"
RUN docker-php-ext-install calendar && echo "calendar OK"

# Cài đặt và enable APCu
RUN pecl install apcu \
    && docker-php-ext-enable apcu

# Cài đặt và enable extension Redis cho PHP
RUN pecl install redis \
    && docker-php-ext-enable redis

# Xóa cache apt để giảm kích thước image
RUN rm -rf /var/lib/apt/lists/*

# RUN composer install --optimize-autoloader --no-dev || true
# RUN composer install --optimize-autoloader || true

COPY _docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

EXPOSE 9000