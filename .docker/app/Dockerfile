# Registry proxy prefix, e.g. nexus.example.com/docker.io/ (empty = Docker Hub)
ARG PROXY_REGISTRY=

FROM ${PROXY_REGISTRY}alpine:3.25
EXPOSE 9000/tcp

# Base URL of the Alpine package mirror, e.g. nexus.example.com/repository/alpine
# (empty = keep the default alpinelinux.org repositories)
ARG ALPINE_MIRROR=

ENV SCRIPT_ROOT=/opt/tt-rss
ENV DST_DIR=/var/www/html/tt-rss

# Used to centralize the PHP version suffix for packages and paths
ENV PHP_SUFFIX=84

# this should probably be a build arg?
ENV OWNER_UID=1000
ENV OWNER_GID=1000

RUN if [ ! -z "$ALPINE_MIRROR" ]; then \
	sed -i -E "s#https?://[^/]*alpinelinux\.org(/alpine)?#$ALPINE_MIRROR#" /etc/apk/repositories; \
fi && \
	addgroup -g $OWNER_GID app && \
	adduser -D -h /var/www/html -G app -u $OWNER_UID app && \
	apk add --no-cache ca-certificates git postgresql-client tzdata \
		php${PHP_SUFFIX} \
		$(for p in ctype curl dom exif fileinfo fpm gd iconv intl json mbstring opcache \
			openssl pcntl pdo pdo_pgsql pecl-apcu pecl-xdebug pecl-grpc phar posix session simplexml sockets sodium tokenizer xml xmlwriter zip pecl-opentelemetry; do \
			php_pkgs="$php_pkgs php${PHP_SUFFIX}-$p"; \
		done; \
		echo $php_pkgs) && \
	sed -i -e 's/\(memory_limit =\) 128M/\1 256M/' -e 's/;\(curl.cainfo =\).*/\1  \/etc\/ssl\/certs\/ca-certificates.crt/' /etc/php${PHP_SUFFIX}/php.ini && \
	sed -i -e 's/^listen = 127.0.0.1:9000/listen = 9000/' \
		-e 's/;\(clear_env\) = .*/\1 = no/i' \
		-e 's/;\(pm.status_path = \/status\)/\1/i' \
		-e 's/;\(pm.status_listen\) = .*/\1 = 9001/i' \
		-e 's/^\(user\|group\) = .*/\1 = app/i' \
		-e 's/;\(php_admin_value\[error_log\]\) = .*/\1 = \/tmp\/error.log/' \
		-e 's/;\(php_admin_flag\[log_errors\]\) = .*/\1 = on/' \
			/etc/php${PHP_SUFFIX}/php-fpm.d/www.conf && \
	mkdir -p /var/www/html ${SCRIPT_ROOT}


COPY . ${DST_DIR}
COPY .docker/app/index.php /var/www/html

RUN \
	chown app:app $DST_DIR && \
	chown -R app:app /etc/php${PHP_SUFFIX} /root /var/log/php${PHP_SUFFIX} && \
	chown -R root:root /var/www/html && \
	mkdir -p ${DST_DIR}/cache ${DST_DIR}/feed-icons && \
	chown -R app:app ${DST_DIR}/cache ${DST_DIR}/feed-icons && \
	chmod -R u=rwX,go=rX /var/www/html && \
	git config --system --add safe.directory '*'

ARG CI_COMMIT_BRANCH
ENV CI_COMMIT_BRANCH=${CI_COMMIT_BRANCH}

ARG CI_COMMIT_SHORT_SHA
ENV CI_COMMIT_SHORT_SHA=${CI_COMMIT_SHORT_SHA}

ARG CI_COMMIT_TIMESTAMP
ENV CI_COMMIT_TIMESTAMP=${CI_COMMIT_TIMESTAMP}

ARG CI_COMMIT_SHA
ENV CI_COMMIT_SHA=${CI_COMMIT_SHA}

COPY .docker/app/*.sh ${SCRIPT_ROOT}

RUN chmod 0755 ${SCRIPT_ROOT}/*.sh

ENV PHP_WORKER_MAX_CHILDREN=5
ENV PHP_WORKER_MEMORY_LIMIT=256M

# these are applied on every startup, if set
ENV ADMIN_USER_PASS=""
# see classes/UserHelper.php ACCESS_LEVEL_*
# setting this to -2 would effectively disable built-in admin user
# unless single user mode is enabled
ENV ADMIN_USER_ACCESS_LEVEL=""

# these are applied unless user already exists
ENV AUTO_CREATE_USER=""
ENV AUTO_CREATE_USER_PASS=""
ENV AUTO_CREATE_USER_ACCESS_LEVEL="0"
ENV AUTO_CREATE_USER_ENABLE_API=""

# TODO: remove prefix from container variables not used by tt-rss itself:
#
# - TTRSS_XDEBUG_... -> XDEBUG_...

# TTRSS_XDEBUG_HOST defaults to host IP if unset
ENV TTRSS_XDEBUG_ENABLED=""
ENV TTRSS_XDEBUG_HOST=""
ENV TTRSS_XDEBUG_PORT="9000"

ENV TTRSS_DB_HOST="db"
ENV TTRSS_DB_PORT="5432"

ENV TTRSS_PHP_EXECUTABLE="/usr/bin/php${PHP_SUFFIX}"
ENV TTRSS_PLUGINS="auth_internal, note, nginx_xaccel"

ENV OTEL_SERVICE_NAME=tt-rss
ENV OTEL_PHP_AUTOLOAD_ENABLED=false
ENV OTEL_TRACES_EXPORTER=none
ENV OTEL_METRICS_EXPORTER=none
ENV OTEL_LOGS_EXPORTER=none

USER app

CMD ${SCRIPT_ROOT}/startup.sh
