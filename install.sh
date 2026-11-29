#!/bin/bash
# تسطيب وظفنا على cPanel. شغّله مرة واحدة من Terminal:  bash ~/wazafna/install.sh
set -e
cd "$(dirname "$0")"

PHP=php
if ! $PHP -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
  if [ -x /opt/alt/php83/usr/bin/php ]; then PHP=/opt/alt/php83/usr/bin/php; else
    echo "✗ محتاج PHP 8.3. اختاره من cPanel ← Select PHP Version وشغّل السكربت تاني."; exit 1; fi
fi
echo "✓ PHP $($PHP -r 'echo PHP_VERSION;')"

if [ ! -f .env ]; then
  echo "✗ مفيش ملف .env. انسخ env-template.txt باسم .env واملا بيانات قاعدة البيانات والإيميل."; exit 1
fi

grep -q '^APP_KEY=base64' .env || $PHP artisan key:generate --force
$PHP artisan migrate --force
$PHP artisan db:seed --force
[ -e public/storage ] || $PHP artisan storage:link
chmod -R 775 storage bootstrap/cache
$PHP artisan optimize

echo
echo "✓ التسطيب خلص."
echo "الخطوة الجاية: اعمل حساب المدير:  $PHP artisan wazafna:make-admin your@email.com"
echo "وسطر الـ cron في cPanel ← Cron Jobs (كل دقيقة):"
echo "  cd $(pwd) && $PHP artisan schedule:run >> /dev/null 2>&1"
