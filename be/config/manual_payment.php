<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Manual bank transfer (no payment gateway)
    |--------------------------------------------------------------------------
    |
    | Members transfer manually, then upload proof (or confirm via
    | WhatsApp). Admins verify from the order detail page and
    | activate the membership.
    |
    */

    'bank_name' => env('MANUAL_BANK_NAME', ''),
    'bank_account' => env('MANUAL_BANK_ACCOUNT', ''),
    'bank_holder' => env('MANUAL_BANK_HOLDER', ''),

    'admin_whatsapp' => env('MANUAL_ADMIN_WA', '6281380760095'),

    'proof_max_kb' => (int) env('MANUAL_PROOF_MAX_KB', 3072),
    'proof_disk' => env('MANUAL_PROOF_DISK', 'local'),
    'proof_dir' => env('MANUAL_PROOF_DIR', 'proofs'),

    /*
    |--------------------------------------------------------------------------
    | Manual payment methods (managed from the admin settings page)
    |--------------------------------------------------------------------------
    */

    'qris_enabled' => env('QRIS_ENABLED', false),
    'qris_merchant_name' => env('QRIS_MERCHANT_NAME', ''),
    'qris_image_path' => env('QRIS_IMAGE_PATH'),
    'qris_instructions' => env('QRIS_INSTRUCTIONS', ''),

    'transfer_enabled' => env('MANUAL_TRANSFER_ENABLED', true),
    'transfer_instructions' => env('MANUAL_TRANSFER_INSTRUCTIONS', ''),

    'payment_expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 60),

];
