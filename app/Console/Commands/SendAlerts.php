<?php

namespace App\Console\Commands;

use App\Mail\JobAlert;
use App\Models\Subscriber;
use App\Support\MailBudget;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendAlerts extends Command
{
    protected $signature = 'wazafna:send-alerts';

    protected $description = 'يبعت لكل مشترك الوظايف الجديدة اللي تناسبه (يومي أو أسبوعي) في حدود MAIL_PER_HOUR';

    public function handle(): int
    {
        $sent = 0;
        $checked = 0;
        // اللي عليه الدور: يومي عدّى عليه يوم، أسبوعي عدّى عليه أسبوع. الأقدم الأول
        $due = Subscriber::active()->where('alerts', true)
            ->where(fn ($q) => $q->whereNull('checked_at')
                ->orWhere(fn ($w) => $w->where('frequency', 'daily')->where('checked_at', '<=', now()->subDay()->addMinutes(30)))
                ->orWhere(fn ($w) => $w->where('frequency', 'weekly')->where('checked_at', '<=', now()->subWeek()->addMinutes(30))))
            ->with(['location', 'country', 'category'])->orderBy('checked_at')->orderBy('id');

        foreach ($due->lazyById(200) as $sub) {
            if (MailBudget::left() < 1) {
                $this->warn('خلصت حصة الإيميلات للساعة دي، الباقي في الساعة الجاية.');
                break;
            }
            $checked++;
            $jobs = $sub->matchingJobs($sub->last_sent_at ?? $sub->confirmed_at);
            if ($jobs->isNotEmpty()) {
                try {
                    Mail::to($sub->email)->send(new JobAlert($sub, $jobs));
                    MailBudget::spend();
                    $sub->last_sent_at = now();
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                    continue; // يتجرب تاني الساعة الجاية
                }
            }
            $sub->checked_at = now();
            $sub->save();
        }

        $this->info("اتشيك على {$checked} مشترك، واتبعت {$sent} تنبيه.");

        return self::SUCCESS;
    }
}
