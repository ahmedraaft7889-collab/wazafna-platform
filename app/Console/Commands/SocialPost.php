<?php

namespace App\Console\Commands;

use App\Services\Social\Poster;
use Illuminate\Console\Command;

class SocialPost extends Command
{
    protected $signature = 'wazafna:social-post {--limit=5 : أقصى عدد بوستات لكل شبكة في المرة}';

    protected $description = 'ينشر الوظايف الجديدة على تليجرام وفيسبوك وX ولينكد إن وبنترست، ويجهز طابور واتساب';

    public function handle(Poster $poster): int
    {
        $done = $poster->run((int) $this->option('limit'));
        $this->info($done ? collect($done)->map(fn ($n, $k) => "{$k}: {$n}")->implode(' · ') : 'مفيش شبكة متفعّلة. حط المفاتيح في .env');

        return self::SUCCESS;
    }
}
