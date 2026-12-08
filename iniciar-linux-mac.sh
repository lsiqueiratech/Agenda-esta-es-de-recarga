#!/bin/sh
# Requer PHP 8.1+ com as extensões pdo_sqlite e mbstring.
PORTA="${PORTA:-8080}"
cd "$(dirname "$0")" || exit 1
echo "Neste computador: http://127.0.0.1:$PORTA/"
echo "Para os usuários: http://IP-DESTE-COMPUTADOR:$PORTA/"
PHP_CLI_SERVER_WORKERS=4 exec php -S "0.0.0.0:$PORTA" -t public
