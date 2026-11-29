<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// النشر التلقائي على السوشيال (cron على Namecheap: php artisan schedule:run كل دقيقة)
\Illuminate\Support\Facades\Schedule::command('wazafna:social-post')->everyFiveMinutes()->withoutOverlapping(10);
