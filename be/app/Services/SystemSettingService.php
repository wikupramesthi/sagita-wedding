<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSettingService
{
    public static function apply(): void
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }

            $setting = SystemSetting::query()->first();

            if (! $setting) {
                return;
            }

            config([
                'midtrans.enabled' => (bool) $setting->midtrans_enabled,
                'midtrans.environment' => $setting->midtrans_environment ?: 'sandbox',
                'midtrans.is_production' => $setting->midtrans_environment === 'production',
                'midtrans.client_key' => $setting->midtrans_client_key,
                'midtrans.server_key' => $setting->midtrans_server_key,
                'midtrans.merchant_id' => $setting->midtrans_merchant_id,

                'manual_payment.qris_enabled' => (bool) $setting->qris_enabled,
                'manual_payment.qris_merchant_name' => $setting->qris_merchant_name,
                'manual_payment.qris_image_path' => $setting->qris_image_path,
                'manual_payment.qris_instructions' => $setting->qris_instructions,
                'manual_payment.transfer_enabled' => (bool) $setting->transfer_enabled,
                'manual_payment.bank_name' => $setting->transfer_bank_name,
                'manual_payment.bank_account' => $setting->transfer_account_number,
                'manual_payment.bank_holder' => $setting->transfer_account_holder,
                'manual_payment.admin_whatsapp' => $setting->transfer_admin_whatsapp,
                'manual_payment.transfer_instructions' => $setting->transfer_instructions,
                'manual_payment.payment_expiry_minutes' => (int) ($setting->payment_expiry_minutes ?: 60),
            ]);

            if (filled($setting->proof_max_kb)) {
                config(['manual_payment.proof_max_kb' => (int) $setting->proof_max_kb]);
            }
        } catch (Throwable) {
            return;
        }
    }
}
