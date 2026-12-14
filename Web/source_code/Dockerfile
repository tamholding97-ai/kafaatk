# TrustedHRM (Laravel 12) — image for the smart-solutions VPS, served behind the shared Traefik.
#
# Base: serversideup/php — PHP-FPM + Nginx + S6 init, Laravel-tuned. Serves on :8080 with
# docroot /var/www/html/public, and exposes /healthcheck.
#
# PHP 8.4 (not 8.2 like the Tawseel panels): the product ships a pre-built vendor/ whose
# vendor/composer/platform_check.php hard-requires PHP >= 8.3.0, so an 8.2 base 500s on boot.
FROM serversideup/php:8.4-fpm-nginx

USER root
WORKDIR /var/www/html

# The 8.4-fpm-nginx base does NOT ship these, and all four are required:
#   gd     — intervention/image, mpdf, simple-qrcode, the avatar generator
#   bcmath, exif — required by the vendor's documented PHP settings
#   intl   — Carbon/Laravel localisation (the app ships 5 locales incl. RTL Arabic)
RUN install-php-extensions gd bcmath exif intl

# The MySQL client binaries, for backups.
#
# `tenants:backup` and `tenants:restore-drill` shell out to mysqldump/mysql;
# the base image ships neither, so EVERY backup failed with
# "sh: 1: exec: mysqldump: not found". The command existed, the suite covered
# it, and nothing was ever written to disk - a backup system that reports
# success in tests and produces nothing in production is worse than none,
# because you stop worrying about it.
#
# mariadb-client rather than mysql-client: it is what Debian packages, it speaks
# the MySQL 8.4 protocol used here, and it avoids pulling Oracle's repository
# into the image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-client \
    && rm -rf /var/lib/apt/lists/*

# No composer step on purpose: vendor/ ships with the product and composer.json blocks
# install/update via pre-install-cmd / pre-update-cmd. The optimized autoloader is already built.
COPY --chown=www-data:www-data . /var/www/html

# php.ini values the vendor documentation requires (upload sizes, max_input_vars, exec time).
COPY --chown=www-data:www-data docker/hrm-php.ini /usr/local/etc/php/conf.d/zz-hrm.ini

# --- Installer removed --------------------------------------------------------------------
# The vendor's installer wizard (vendor/symfony/handler) is disabled by listing the package
# under extra.laravel.dont-discover in composer.json, so HandlerServiceProvider is never
# registered: no /install routes and no Overseer middleware forcing every request there.
# Its helpers.php still loads via composer's autoload.files (independent of provider
# discovery), so the helper functions it defines are unaffected.
#
# Everything the wizard's handlerFinished() would have done is already true of this
# deployment, done deliberately instead of by the wizard (which drops every table and
# re-imports the dump):
#   - module:enable --all      -> modules_statuses.json ships with all 7 modules enabled
#   - import hrm_regular.sql   -> imported into hrm_prod, plus a repair for 2 rows the dump
#                                 leaves orphaned against `designations`
#   - storage:link             -> baked as the relative symlink below
#   - public/seeder -> storage/app/public/seeder  -> already identical in the shipped tree
#
# Build the package manifest now so the skip is baked in rather than resolved per-request.
RUN php artisan package:discover --ansi \
    && test -f bootstrap/cache/packages.php \
    && ! grep -q 'HandlerServiceProvider' bootstrap/cache/packages.php

# public/storage is a *relative* symlink so it keeps resolving after the storage volume is mounted
# over /var/www/html/storage at runtime (artisan storage:link would write an absolute path).
# lang/ must stay writable: the _trans() helper appends missing translation keys at runtime.
RUN rm -rf public/storage \
    && ln -s ../storage/app/public public/storage \
    && mkdir -p storage/framework/cache/data \
               storage/framework/sessions \
               storage/framework/views \
               storage/app/public \
               storage/logs \
               bootstrap/cache \
    && touch .env \
    && chown -R www-data:www-data storage bootstrap/cache lang .env modules_statuses.json \
    && chmod -R 775 storage bootstrap/cache lang \
    && chmod 664 .env modules_statuses.json

USER www-data

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/healthcheck || exit 1
