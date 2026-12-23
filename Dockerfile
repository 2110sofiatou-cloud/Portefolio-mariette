# Mise en ligne sur Vercel (Container Runtime) : PHP 8.4 servi par FrankenPHP,
# d'après le guide « Deploy PHP on Vercel with Docker ». Vercel détecte ce fichier tout seul.
FROM dunglas/frankenphp:1-php8.4-alpine

# GD et EXIF : redessiner les images ; pdo_pgsql : base Postgres (Neon) ; pdo_mysql : autres hébergeurs
RUN install-php-extensions gd exif pdo_pgsql pdo_mysql opcache \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-blog.ini"
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY . /app/public
RUN rm -rf /app/public/docker /app/public/Dockerfile /app/public/.dockerignore

ENV PORT=80
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
