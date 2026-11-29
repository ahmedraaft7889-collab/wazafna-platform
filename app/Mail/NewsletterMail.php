<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\Subscriber;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class NewsletterMail extends WazafnaMail
{
    public function __construct(Subscriber $subscriber, public Newsletter $newsletter, public Collection $jobs)
    {
        parent::__construct($subscriber);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->newsletter->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter', with: [
            'n' => $this->newsletter, 'jobs' => $this->jobs, 'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }
}
