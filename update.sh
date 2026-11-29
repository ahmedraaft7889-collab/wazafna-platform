#!/bin/bash
# بعد رفع نسخة جديدة فوق القديمة: bash ~/wazafna/update.sh
set -e
cd "$(dirname "$0")"
PHP=""
for c in /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /usr/local/bin/php php; do
  if command -v "$c" >/dev/null 2>&1 && [ "$("$c" -r 'echo PHP_SAPI === "cli" && version_compare(PHP_VERSION, "8.3.0", ">=") ? "ok" : "no";' 2>/dev/null)" = ok ]; then PHP=$c; break; fi
done
[ -n "$PHP" ] || { echo "✗ محتاج PHP 8.3 (CLI)."; exit 1; }
$PHP artisan down || true
$PHP artisan migrate --force
$PHP artisan db:seed --force
$PHP artisan optimize
$PHP artisan up
echo "✓ اتحدث."
