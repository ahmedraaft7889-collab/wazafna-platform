<?php

namespace App\Console\Commands;

use App\Services\Google\GoogleApi;
use App\Services\Google\Reports;
use Illuminate\Console\Command;

class GoogleSync extends Command
{
    protected $signature = 'wazafna:google-sync';

    protected $description = 'يسحب تقارير سيرش كونسول وأناليتكس للوحة التحكم';

    public function handle(): int
    {
        if (! GoogleApi::configured()) {
            $this->line('مفيش مفتاح جوجل، مفيش حاجة تتعمل.');

            return self::SUCCESS;
        }
        foreach (Reports::sync() as $src => $msg) {
            $this->warn("$src: $msg");
        }
        $this->info('done');

        return self::SUCCESS;
    }
}
