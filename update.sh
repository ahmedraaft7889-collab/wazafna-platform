#!/bin/bash
# بعد رفع نسخة جديدة فوق القديمة: bash ~/wazafna/update.sh
set -e
cd "$(dirname "$0")"
PHP=php; [ -x /opt/alt/php83/usr/bin/php ] && ! php -r 'exit(version_compare(PHP_VERSION,"8.3.0",">=")?0:1);' && PHP=/opt/alt/php83/usr/bin/php
$PHP artisan down || true
$PHP artisan migrate --force
$PHP artisan db:seed --force
$PHP artisan optimize
$PHP artisan up
echo "✓ اتحدث."
