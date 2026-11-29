<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class JobAlert extends WazafnaMail
{
    public function __construct(Subscriber $subscriber, public Collection $jobs)
    {
        parent::__construct($subscriber);
    }

    public function envelope(): Envelope
    {
        $first = $this->jobs->first()->title;
        $more = $this->jobs->count() > 1 ? ' و'.($this->jobs->count() - 1).' وظيفة تانية' : '';

        return new Envelope(subject: \Illuminate\Support\Str::limit($first, 60).$more);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.alert', with: [
            's' => $this->subscriber, 'jobs' => $this->jobs, 'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }
}
