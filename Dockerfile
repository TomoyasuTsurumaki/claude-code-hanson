FROM php:8.3-cli-bookworm

# Laravel 13 (php:^8.3) が必要とする拡張機能を導入
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        zip \
        curl \
        ca-certificates \
        gnupg \
        libzip-dev \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
        libicu-dev \
        default-mysql-client \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd zip intl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Node.js
# Debian bookworm標準リポジトリのnodejsはv18系と古く、
# Vite(rolldown)が要求する node:util の styleText (Node 20.12+で追加) が無く
# `npm run build` が失敗するため、NodeSource経由でNode.js 22系(LTS)を導入する。
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer本体をコピー
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ハンズオン用「備品貸出管理」機能一式（初回起動時に自動で組み込まれる）
COPY overlay/ /opt/overlay/

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["entrypoint.sh"]
