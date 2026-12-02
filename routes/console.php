<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// النشر التلقائي على السوشيال (cron على Namecheap: php artisan schedule:run كل دقيقة)
\Illuminate\Support\Facades\Schedule::command('wazafna:social-post')->everyFiveMinutes()->withoutOverlapping(10);

// تنبيهات الوظايف والنشرة البريدية (بيتقسموا على الساعات حسب MAIL_PER_HOUR)
\Illuminate\Support\Facades\Schedule::command('wazafna:send-newsletter')->everyTenMinutes()->withoutOverlapping(30);
\Illuminate\Support\Facades\Schedule::command('wazafna:send-alerts')->hourlyAt(7)->between('7:00', '22:00')->timezone('Asia/Riyadh')->withoutOverlapping(50);

// تقارير اللوحة: أناليتكس كل 10 دقايق، سيرش كونسول كل ساعة (جوجل نفسه بيحدّثه متأخر)
\Illuminate\Support\Facades\Schedule::command('wazafna:google-sync --only=ga')->everyTenMinutes()->withoutOverlapping(9);
\Illuminate\Support\Facades\Schedule::command('wazafna:google-sync --only=gsc')->hourlyAt(23)->withoutOverlapping(20);
\Illuminate\Support\Facades\Schedule::command('wazafna:keywords --only=trends')->hourlyAt(41)->withoutOverlapping(15);
\Illuminate\Support\Facades\Schedule::command('wazafna:keywords --only=gsc')->dailyAt('05:35')->timezone('Asia/Riyadh')->withoutOverlapping(20);
\Illuminate\Support\Facades\Schedule::command('wazafna:keywords --only=suggest')->dailyAt('04:15')->timezone('Asia/Riyadh')->withoutOverlapping(30);
\Illuminate\Support\Facades\Schedule::command('wazafna:check-links')->dailyAt('03:20')->timezone('Asia/Riyadh')->withoutOverlapping(60);
\Illuminate\Support\Facades\Schedule::command('wazafna:backup-db')->dailyAt('02:30')->timezone('Asia/Riyadh')->withoutOverlapping(30);
\Illuminate\Support\Facades\Schedule::command('wazafna:indexnow')->everyTenMinutes()->withoutOverlapping(9);
