<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_meta_purchases')) {
            if (!Schema::hasColumn('order_meta_purchases', 'client_user_agent')) {
                Schema::table('order_meta_purchases', fn (Blueprint $table) => $table->text('client_user_agent')->nullable());
            }
            return; // The same schema can be installed through phpMyAdmin.
        }

        Schema::create('order_meta_purchases', function (Blueprint $table) {
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->primary('order_id');
            $table->string('event_id', 64)->unique();
            $table->string('source_path', 2048);
            $table->boolean('matching_consent')->default(false);
            $table->text('fbp')->nullable();
            $table->text('fbc')->nullable();
            $table->text('client_user_agent')->nullable();
            $table->unsignedBigInteger('blocked_by')->nullable();
            $table->string('state', 16)->default('not_sent');
            $table->unsignedBigInteger('attempted_by')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedBigInteger('attempted_at')->nullable();
            $table->unsignedBigInteger('uncertain_since')->nullable();
            $table->unsignedBigInteger('sent_at')->nullable();
            $table->longText('request_payload')->nullable();
            $table->text('api_response')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_meta_purchases');
    }
};
