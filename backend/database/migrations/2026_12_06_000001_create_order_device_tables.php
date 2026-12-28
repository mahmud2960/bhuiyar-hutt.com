<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderDeviceTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('order_device_logs')) {
            Schema::create('order_device_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->primary();
                $table->string('device_id', 32)->index();
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('blocked_order_devices')) {
            Schema::create('blocked_order_devices', function (Blueprint $table) {
                $table->string('device_id', 32)->primary();
                $table->unsignedBigInteger('blocked_by');
                $table->timestamp('created_at');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('blocked_order_devices');
        Schema::dropIfExists('order_device_logs');
    }
}
