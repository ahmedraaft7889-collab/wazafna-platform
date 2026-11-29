<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;

/** أساس إيميلات المشتركين: فيه لينك إلغاء الاشتراك بضغطة واحدة (جيميل بيطلبه) */
abstract class WazafnaMail extends Mailable
{
    public function __construct(public Subscriber $subscriber) {}

    public function unsubscribeUrl(): string
    {
        return route('alerts.unsubscribe', $this->subscriber->token);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
