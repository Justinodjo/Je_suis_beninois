# =========================
# ETAPE 1 : Node / Vite
# =========================
FROM node:24 AS node_builder

WORKDIR /app

COPY package*.json ./

RUN npm install

COPY . .

RUN npm run build


# =========================
# ETAPE 2 : PHP / Laravel
# =========================
FROM php:8.3-cli

WORKDIR /var/www/html


# Installation des dépendances système
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install \
    pdo_pgsql \
    zip \
    gd \
    && rm -rf /var/lib/apt/lists/*


# Limites PHP : les médias peuvent faire jusqu'à 10 Mo (la valeur par défaut de PHP est 2 Mo)
RUN printf "upload_max_filesize=12M\npost_max_size=14M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# Copier les fichiers du projet
COPY . .


# Installer les dépendances PHP
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction


# Copier les fichiers Vite générés
COPY --from=node_builder /app/public/build ./public/build


# Permissions Laravel
RUN chmod -R 775 storage bootstrap/cache


# Plusieurs processus pour le serveur intégré (par défaut : un seul)
ENV PHP_CLI_SERVER_WORKERS=4

# Port Render
EXPOSE 10000

# Démarrage Laravel (PAS de db:seed : le seeder est destructif)
CMD php artisan migrate --force \
    && (php artisan storage:link || true) \
    && php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache \
    && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}