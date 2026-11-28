#!/bin/sh
set -e

case "$APP_KEY" in
    base64:*) ;;
    "")
        echo "APP_KEY is missing" >&2
        exit 1
        ;;
    *)
        APP_KEY="base64:$APP_KEY"
        export APP_KEY
        ;;
esac

if [ -n "$RENDER_EXTERNAL_URL" ]; then
    APP_URL="$RENDER_EXTERNAL_URL"
    export APP_URL
fi

php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
