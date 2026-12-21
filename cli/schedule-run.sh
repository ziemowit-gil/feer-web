#!/usr/bin/env bash
#
# schedule-run.sh — harmonogram Laravela (artisan schedule:run) dla crona, który przyjmuje tylko ścieżkę do skryptu,
# bez argumentów: dPanel na dhosting (Zadania CRON → program „Bash”, ścieżka feer.org.pl/feer-web/cli/schedule-run.sh,
# co minutę). Wynik idzie na stdout, więc widać go w dzienniku zadania w dPanelu.
#
# Zmienne środowiskowe (opcjonalne):
#   PHP_BIN  binarka PHP CLI (domyślnie /opt/alt/php84/usr/bin/php, a bez niej php84 / php)
#
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT" || exit 1

if [ -z "${PHP_BIN:-}" ]; then
    if [ -x /opt/alt/php84/usr/bin/php ]; then PHP_BIN=/opt/alt/php84/usr/bin/php
    elif command -v php84 >/dev/null 2>&1; then PHP_BIN=php84
    else PHP_BIN=php; fi
fi

exec "$PHP_BIN" artisan schedule:run --no-interaction
