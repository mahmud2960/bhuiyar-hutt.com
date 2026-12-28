<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncompleteOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('incomplete_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_token')->unique();
            $table->string('source', 24);
            $table->char('source_key', 64)->index();
            $table->char('active_key', 64)->nullable()->unique();
            $table->string('source_path', 2048)->nullable();
            $table->unsignedBigInteger('landing_page_id')->nullable()->index();
            $table->string('name');
            $table->string('phone', 20)->index();
            $table->text('address')->nullable();
            $table->unsignedSmallInteger('delivery_area')->nullable();
            $table->json('items');
            $table->decimal('estimated_total', 10, 2)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('incomplete_orders');
    }
}
