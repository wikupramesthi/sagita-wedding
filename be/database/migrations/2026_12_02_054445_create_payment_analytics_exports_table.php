<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("payment_analytics_exports", function (Blueprint $table) {
            $table->uuid("uuid")->primary();
            $table->uuid("user_uuid")->index();
            $table->string("status", 20)->default("processing");
            $table->string("file_path")->nullable();
            $table->string("file_name")->nullable();
            $table->json("filters")->nullable();
            $table->string("period_label")->nullable();
            $table->text("error_message")->nullable();
            $table->timestamp("completed_at")->nullable();
            $table->timestamps();
            $table->foreign("user_uuid")->references("uuid")->on("users")->cascadeOnDelete();
        });
    }
    public function down(): void { Schema::dropIfExists("payment_analytics_exports"); }
};
