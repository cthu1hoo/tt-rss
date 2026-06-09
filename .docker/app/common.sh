#!/bin/sh
#
# Common initialization functions shared between startup.sh and updater.sh
#

# We don't need those here (HTTP_HOST would cause false SELF_URL_PATH check failures)
unset HTTP_PORT
unset HTTP_HOST

# --- Wait for database to be ready ---
attempts=0
max_attempts=15

while ! pg_isready -h "$TTRSS_DB_HOST" -U "$TTRSS_DB_USER" -p "$TTRSS_DB_PORT"; do
    attempts=$((attempts + 1))

    if [ "$attempts" -ge "$max_attempts" ]; then
        echo "Error: Database was not ready after $max_attempts attempts. Exiting."
        exit 1
    fi

    echo "Waiting until $TTRSS_DB_HOST is ready (Attempt $attempts/$max_attempts)..."
    sleep 3
done

# --- PHP configuration ---
sed -i.bak "s/^\(memory_limit\) = \(.*\)/\1 = ${PHP_WORKER_MEMORY_LIMIT}/" \
    /etc/php${PHP_SUFFIX}/php.ini

# --- Create required directories ---
for d in cache feed-icons plugins.local themes.local templates.local cache/export cache/feeds cache/images cache/upload; do
    mkdir -p "$DST_DIR/$d"
done

# --- Fix permissions on cache and feed-icons ---
for d in cache feed-icons; do
    chmod -R u=rwX,g=rX,o=rX "$DST_DIR/$d"
done
