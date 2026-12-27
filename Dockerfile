# TS-JioTV Docker image
# Author: Techie Sneh (SnehTV) <techiesneh@protonmail.com>
FROM php:8.2-apache

LABEL org.opencontainers.image.title="TS-JioTV" \
      org.opencontainers.image.description="Live TV, seven-day catch-up and M3U playlists on your own PHP server." \
      org.opencontainers.image.authors="Techie Sneh (SnehTV) <techiesneh@protonmail.com>" \
      org.opencontainers.image.source="https://github.com/mitthu786/TS-JioTV" \
      org.opencontainers.image.licenses="GPL-3.0-or-later" \
      maintainer="Techie Sneh (SnehTV) <techiesneh@protonmail.com>"

ENV TSJIO_STORAGE=/var/lib/ts-jiotv/storage \
    TSJIO_SESSIONS=/var/lib/ts-jiotv/sessions

# Verify required PHP extensions are available in the base image.
RUN php -r 'foreach (["curl","openssl","dom","json","session","ctype"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Missing PHP extension: $e\n"); exit(1); } }' \
    && a2enmod rewrite \
    && printf 'ServerName localhost\nPassEnv TSJIO_STORAGE TSJIO_SESSIONS TSJIO_KEY\n<Directory /var/www/html>\n    AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/ts-jiotv.conf \
    && a2enconf ts-jiotv \
    && printf 'date.timezone = Asia/Kolkata\n' > /usr/local/etc/php/conf.d/ts-jiotv.ini \
    && mkdir -p "$TSJIO_STORAGE" "$TSJIO_SESSIONS" \
    && chown -R www-data:www-data /var/lib/ts-jiotv

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html/

# Docker forwards localhost ports over the bridge network (e.g. 172.17.x.x).
# docker-compose.yml binds to 127.0.0.1 by default to keep access host-local.
RUN if [ ! -f /var/www/html/config.local.ini ]; then \
        printf '[settings]\nallow_lan = true\n' > /var/www/html/config.local.ini && \
        chown www-data:www-data /var/www/html/config.local.ini; \
    fi

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://127.0.0.1/app/channels.php > /dev/null || exit 1
