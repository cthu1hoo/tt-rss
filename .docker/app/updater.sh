#!/bin/sh -e
#
# this scripts waits for startup.sh to finish (implying a shared volume) and runs multiprocess daemon when working copy is available
#

# We don't need those here (HTTP_HOST would cause false SELF_URL_PATH check failures)
unset HTTP_PORT
unset HTTP_HOST

unset ADMIN_USER_PASS
unset AUTO_CREATE_USER_PASS

if ! id app; then
    addgroup -g $OWNER_GID app
    adduser -D -h $APP_INSTALL_BASE_DIR -G app -u $OWNER_UID app
fi

update-ca-certificates || true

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

sed -i.bak "s/^\(memory_limit\) = \(.*\)/\1 = ${PHP_WORKER_MEMORY_LIMIT}/" \
    /etc/php${PHP_SUFFIX}/php.ini

DST_DIR=$APP_INSTALL_BASE_DIR/tt-rss

[ ! -e $APP_INSTALL_BASE_DIR/index.php ] && cp ${SCRIPT_ROOT}/index.php $APP_INSTALL_BASE_DIR

if [ -z $SKIP_RSYNC_ON_STARTUP ]; then
    if [ ! -d $DST_DIR ]; then
        mkdir -p $DST_DIR
        chown $OWNER_UID:$OWNER_GID $DST_DIR

        sudo -u app rsync -a --no-owner \
            $SRC_DIR/ $DST_DIR/
    else
        chown -R $OWNER_UID:$OWNER_GID $DST_DIR

        sudo -u app rsync -a --no-owner --delete \
            --exclude /cache \
            --exclude /lock \
            --exclude /feed-icons \
            --exclude /plugins/af_comics/filters.local \
            --exclude /plugins.local \
            --exclude /templates.local \
            --exclude /themes.local \
            $SRC_DIR/ $DST_DIR/
    fi
else
    echo "warning: working copy in $DST_DIR won't be updated, make sure you know what you're doing."
fi

for d in cache feed-icons plugins.local themes.local templates.local cache/export cache/feeds cache/images cache/upload; do
    sudo -u app mkdir -p $DST_DIR/$d
done

# this is some next level bullshit
# - https://stackoverflow.com/questions/65622914/why-would-i-get-a-php-pdoexception-complaining-that-it-cant-make-a-postgres-con
# - fatal error: could not open certificate file "/root/.postgresql/postgresql.crt": Permission denied
chown -R app:app /root # /.postgresql

for d in cache feed-icons; do
    chown -R app:app $DST_DIR/$d
    chmod -R u=rwX,g=rX,o=rX $DST_DIR/$d
done

chown -R $OWNER_UID:$OWNER_GID $DST_DIR \
    /var/log/php${PHP_SUFFIX}

sudo -E -u app "${TTRSS_PHP_EXECUTABLE}" $APP_INSTALL_BASE_DIR/tt-rss/update_daemon.php "$@"
