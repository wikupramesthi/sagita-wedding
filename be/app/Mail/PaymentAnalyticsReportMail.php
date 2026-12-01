<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentAnalyticsReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $analytics, public string $pdfPath = '') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Laporan] Analytics Pembayaran - ' . ($this->analytics['period_label'] ?? ''));
    }

    public function content(): Content
    {
        return new Content(view: 'pages.analytics.payments.report-mail', with: ['analytics' => $this->analytics]);
    }

    public function attachments(): array
    {
        return ($this->pdfPath && is_file($this->pdfPath))
            ? [Attachment::fromPath($this->pdfPath)->as(basename($this->pdfPath))->withMime('application/pdf')]
            : [];
    }
}
