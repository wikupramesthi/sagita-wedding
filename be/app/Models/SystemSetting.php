<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'midtrans_enabled',
        'midtrans_environment',
        'midtrans_client_key',
        'midtrans_server_key',
        'midtrans_merchant_id',
        'qris_enabled',
        'qris_merchant_name',
        'qris_image_path',
        'qris_instructions',
        'transfer_enabled',
        'transfer_bank_name',
        'transfer_account_number',
        'transfer_account_holder',
        'transfer_admin_whatsapp',
        'transfer_instructions',
        'proof_max_kb',
        'payment_expiry_minutes',
        'payment_alert_enabled',
        'payment_alert_pending_threshold',
        'payment_alert_failed_threshold',
        'payment_alert_success_rate_min',
        'payment_alert_email',
        'payment_alert_whatsapp',
        'payment_report_enabled',
        'payment_report_frequency',
        'payment_report_time',
        'payment_report_email',
        'payment_report_whatsapp',
        'payment_alert_last_sent_at',
        'payment_report_last_sent_at',
    ];

    protected $casts = [
        'midtrans_enabled' => 'boolean',
        'qris_enabled' => 'boolean',
        'transfer_enabled' => 'boolean',
        'proof_max_kb' => 'integer',
        'payment_expiry_minutes' => 'integer',
        'payment_alert_enabled' => 'boolean',
        'payment_alert_pending_threshold' => 'integer',
        'payment_alert_failed_threshold' => 'integer',
        'payment_alert_success_rate_min' => 'integer',
        'payment_report_enabled' => 'boolean',
        'payment_alert_last_sent_at' => 'datetime',
        'payment_report_last_sent_at' => 'datetime',
    ];

    protected $hidden = [
        'midtrans_server_key',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public static function singleton(): self
    {
        return static::firstOrCreate([], [
            'midtrans_enabled' => (bool) config('midtrans.enabled', false),
            'midtrans_environment' => config('midtrans.environment', 'sandbox'),
            'midtrans_client_key' => config('midtrans.client_key'),
            'midtrans_server_key' => config('midtrans.server_key'),
            'midtrans_merchant_id' => config('midtrans.merchant_id'),
            'qris_enabled' => (bool) config('manual_payment.qris_enabled', false),
            'qris_merchant_name' => config('manual_payment.qris_merchant_name'),
            'qris_instructions' => config('manual_payment.qris_instructions'),
            'transfer_enabled' => (bool) config('manual_payment.transfer_enabled', true),
            'transfer_bank_name' => config('manual_payment.bank_name'),
            'transfer_account_number' => config('manual_payment.bank_account'),
            'transfer_account_holder' => config('manual_payment.bank_holder'),
            'transfer_admin_whatsapp' => config('manual_payment.admin_whatsapp'),
            'transfer_instructions' => config('manual_payment.transfer_instructions'),
            'proof_max_kb' => (int) config('manual_payment.proof_max_kb', 3072),
            'payment_expiry_minutes' => (int) config('manual_payment.payment_expiry_minutes', 60),
        ]);
    }

    public function hasServerKey(): bool
    {
        return filled($this->midtrans_server_key);
    }

    public function hasQrisImage(): bool
    {
        return filled($this->qris_image_path) && Storage::disk('public')->exists($this->qris_image_path);
    }

    public function qrisImageUrl(): ?string
    {
        return $this->hasQrisImage() ? Storage::disk('public')->url($this->qris_image_path) : null;
    }
}
