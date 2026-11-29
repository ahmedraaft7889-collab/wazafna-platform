<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConfirmSubscription extends WazafnaMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'أكّد اشتراكك في تنبيهات وظفنا');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.confirm', with: [
            's' => $this->subscriber, 'confirmUrl' => route('alerts.confirm', $this->subscriber->token), 'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }
}
