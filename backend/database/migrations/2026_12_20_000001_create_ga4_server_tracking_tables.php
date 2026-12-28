<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ga4_server_settings')) {
            Schema::create('ga4_server_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('measurement_id', 24);
                $table->text('api_secret');
                $table->boolean('enabled')->default(true);
            });
        }

        if (!Schema::hasTable('order_ga4_purchases')) {
            Schema::create('order_ga4_purchases', function (Blueprint $table) {
                $table->foreignId('order_id')->primary()->constrained('orders')->cascadeOnDelete();
                $table->string('event_id', 64)->unique();
                $table->string('source_path', 2048);
                $table->text('client_id')->nullable();
                $table->text('session_id')->nullable();
                $table->string('state', 20)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->unsignedBigInteger('attempted_at')->nullable();
                $table->unsignedBigInteger('sent_at')->nullable();
                $table->longText('request_payload')->nullable();
                $table->text('api_response')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_ga4_purchases');
        Schema::dropIfExists('ga4_server_settings');
    }
};
