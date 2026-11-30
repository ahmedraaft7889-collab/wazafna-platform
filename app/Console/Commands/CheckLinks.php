<?php

namespace App\Console\Commands;

use App\Support\LinkChecker;
use Illuminate\Console\Command;

class CheckLinks extends Command
{
    protected $signature = 'wazafna:check-links {--limit=150}';

    protected $description = 'يفحص اللينكات في المقالات والصفحات ويعلّم المكسور';

    public function handle(): int
    {
        $n = LinkChecker::run((int) $this->option('limit'));
        $this->info("checked {$n}");

        return self::SUCCESS;
    }
}
