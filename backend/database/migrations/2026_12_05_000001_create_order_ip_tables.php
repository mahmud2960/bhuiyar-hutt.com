<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderIpTables extends Migration
{
    public function up()
    {
        // Shared hosts can install these same tables using the provided SQL first.
        if (!Schema::hasTable('order_ip_logs')) {
            Schema::create('order_ip_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->primary();
                $table->string('ip', 45)->index();
                $table->string('source', 20);
                $table->timestamp('created_at');
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('blocked_order_ips')) {
            Schema::create('blocked_order_ips', function (Blueprint $table) {
                $table->string('ip', 45)->primary();
                $table->unsignedBigInteger('blocked_by');
                $table->timestamp('created_at');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('blocked_order_ips');
        Schema::dropIfExists('order_ip_logs');
    }
}
