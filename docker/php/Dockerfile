# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @link      https://blockberg.dev
# @license   MIT (see LICENSE)

# PHP CLI for developing and testing the Composer packages. Not a runtime image: host apps bring their own.
# Developed on PHP 8.5; the packages support PHP 8.4-8.6 (composer.json `>=8.4.1 <8.7`), core also 8.2 and 8.3, which CI checks.
# Not 8.6 here yet: Xdebug and pcov don't build on it (Nov 2026). Move up when they do.
FROM php:8.5-cli-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN apk add --no-cache git unzip \
	&& install-php-extensions intl zip xdebug \
	&& echo "xdebug.mode=\${XDEBUG_MODE}" > /usr/local/etc/php/conf.d/zz-xdebug.ini \
	# The example apps run on this image: allow uploads up to Blockberg's default limit (10 MB).
	&& printf "upload_max_filesize=12M\npost_max_size=16M\n" > /usr/local/etc/php/conf.d/zz-uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV XDEBUG_MODE=off \
	COMPOSER_HOME=/tmp/composer

WORKDIR /app
