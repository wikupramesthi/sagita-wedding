<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentAnalyticsAlertNotification extends Notification
{
    use Queueable;

    public function __construct(public array $payload) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('[Alert] Anomali Pembayaran - Sagita')->greeting('Peringatan Analytics Pembayaran');
        foreach ($this->payload['issues'] ?? [] as $issue) { $mail->line('• '.$issue); }
        $mail->line('Periode: '.($this->payload['period'] ?? '-'));
        $mail->action('Buka Analytics Pembayaran', route('analytics.payments.index'));
        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Anomali Pembayaran',
            'message' => implode(' ', $this->payload['issues'] ?? []),
            'url' => route('analytics.payments.index'),
            'type' => 'payment_analytics_alert',
        ];
    }
}
