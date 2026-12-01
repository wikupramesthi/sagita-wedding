<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->boolean('midtrans_enabled')->default(false);
            $table->string('midtrans_environment')->default('sandbox');
            $table->string('midtrans_client_key')->nullable();
            $table->text('midtrans_server_key')->nullable();
            $table->string('midtrans_merchant_id')->nullable();
            $table->boolean('qris_enabled')->default(false);
            $table->string('qris_merchant_name')->nullable();
            $table->string('qris_image_path')->nullable();
            $table->text('qris_instructions')->nullable();
            $table->boolean('transfer_enabled')->default(true);
            $table->string('transfer_bank_name')->nullable();
            $table->string('transfer_account_number')->nullable();
            $table->string('transfer_account_holder')->nullable();
            $table->string('transfer_admin_whatsapp')->nullable();
            $table->text('transfer_instructions')->nullable();
            $table->unsignedInteger('proof_max_kb')->default(3072);
            $table->unsignedInteger('payment_expiry_minutes')->default(60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
