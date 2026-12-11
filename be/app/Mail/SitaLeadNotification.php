<?php

namespace App\Mail;

use App\Models\Sita\SitaLead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Data;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SitaLeadNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public SitaLead $lead)
    {
    }

    public function via(): array
    {
        return ['mail'];
    }

    public function to(): Envelope
    {
        $email = config('sita.lead.notify_email');

        return new Envelope(
            from: new Address($email, 'Sita Weddings Admin'),
            subject: 'Lead baru dari Sita AI',
            replyTo: null,
            to: $email,
        );
    }

    public function build(): Mailable
    {
        return $this->markdown('sita.lead-notification')
            ->with(['lead' => $this->lead]);
    }
}
