<?php

namespace App\Console\Commands;

use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Support\MailBudget;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendNewsletter extends Command
{
    protected $signature = 'wazafna:send-newsletter';

    protected $description = 'يكمّل إرسال النشرة اللي حالتها "بتتبعت" على دفعات في حدود MAIL_PER_HOUR';

    public function handle(): int
    {
        $n = Newsletter::where('status', 'sending')->orderBy('started_at')->first();
        if (! $n) {
            return self::SUCCESS;
        }
        $jobs = $n->jobs();
        $sent = 0;

        while (MailBudget::left() > 0) {
            $batch = $n->audience()->where('id', '>', $n->cursor_id)->orderBy('id')->take(min(50, MailBudget::left()))->get();
            if ($batch->isEmpty()) {
                $n->update(['status' => 'sent', 'finished_at' => now()]);
                break;
            }
            foreach ($batch as $sub) {
                try {
                    Mail::to($sub->email)->send(new NewsletterMail($sub, $n, $jobs));
                    MailBudget::spend();
                    $n->sent_count++;
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                }
                $n->cursor_id = $sub->id;
            }
            $n->save();
        }

        $this->info("النشرة «{$n->subject}»: اتبعت {$sent} المرة دي، {$n->sent_count} إجمالي.");

        return self::SUCCESS;
    }
}
