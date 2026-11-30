<?php

namespace App\Console\Commands;

use App\Services\Keywords\Ideas;
use Illuminate\Console\Command;

class KeywordIdeas extends Command
{
    protected $signature = 'wazafna:keywords {--only= : trends أو suggest أو gsc}';

    protected $description = 'يسحب ترند جوجل واقتراحات البحث وفرص سيرش كونسول لصفحة فرص الكلمات';

    public function handle(): int
    {
        foreach (Ideas::sync($this->option('only') ? [$this->option('only')] : ['trends', 'suggest', 'gsc']) as $src => $msg) {
            $this->warn("$src: $msg");
        }
        $this->info('done');

        return self::SUCCESS;
    }
}
