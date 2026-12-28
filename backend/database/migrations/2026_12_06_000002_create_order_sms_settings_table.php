<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderSmsSettingsTable extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_sms_settings')) {
            Schema::create('order_sms_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->boolean('enabled')->default(false);
                $table->string('message_template', 320);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_sms_settings');
    }
}
