<?php

namespace App\Console\Commands;

use App\Support\IndexNow;
use Illuminate\Console\Command;

class IndexNowPush extends Command
{
    protected $signature = 'wazafna:indexnow {--all : يضيف كل الوظايف المفتوحة والمقالات للطابور الأول}';

    protected $description = 'يبلّغ Bing وIndexNow بالصفحات الجديدة والمتعدلة';

    public function handle(): int
    {
        if ($this->option('all')) {
            \App\Models\JobListing::open()->with(['location', 'country'])->get()->each(fn ($j) => IndexNow::queue($j->url()));
            \App\Models\Post::published()->get()->each(fn ($p) => IndexNow::queue($p->url()));
            IndexNow::queue(url('/'));
            IndexNow::queue(route('stats'));
        }
        $this->info('sent '.IndexNow::flush());

        return self::SUCCESS;
    }
}
