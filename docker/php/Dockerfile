FROM php:8.6-cli

ARG UID=1000
ARG GID=1000

ENV COMPOSER_HOME=/home/app/.composer \
    COMPOSER_CACHE_DIR=/home/app/.cache/composer \
    COMPOSER_MEMORY_LIMIT=-1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libonig-dev \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN groupadd --gid "${GID}" app \
    && useradd --uid "${UID}" --gid app --create-home --shell /bin/bash app \
    && mkdir -p "${COMPOSER_HOME}" "${COMPOSER_CACHE_DIR}" \
    && chown -R app:app /home/app

USER app
WORKDIR /app
