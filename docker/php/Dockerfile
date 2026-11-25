# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @license   MIT (see LICENSE)

# PHP CLI for developing and testing the Composer packages. Not a runtime image: host apps bring their own.
# Developed on PHP 8.5; the packages support PHP 8.2-8.6 (composer.json `>=8.2 <8.7`), which CI checks.
# Not 8.6 here yet: Xdebug and pcov don't build on it (Nov 2026). Move up when they do.
FROM php:8.5-cli-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN apk add --no-cache git unzip \
	&& install-php-extensions intl zip xdebug \
	&& echo "xdebug.mode=\${XDEBUG_MODE}" > /usr/local/etc/php/conf.d/zz-xdebug.ini

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV XDEBUG_MODE=off \
	COMPOSER_HOME=/tmp/composer

WORKDIR /app
