<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('nittoz_settings')) {
            Schema::create('nittoz_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('host');
                $table->text('credentials');
            });
        }
        if (!Schema::hasTable('nittoz_products')) {
            Schema::create('nittoz_products', function (Blueprint $table) {
                $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
                $table->string('host', 191);
                $table->unsignedBigInteger('external_id');
                $table->text('variants');
                $table->unique(['host', 'external_id']);
            });
        }
        if (!Schema::hasTable('nittoz_transfers')) {
            Schema::create('nittoz_transfers', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->primary();
                $table->string('invoice', 191)->unique();
                $table->string('state', 16);
                $table->decimal('deducted', 12, 2)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nittoz_transfers');
        Schema::dropIfExists('nittoz_products');
        Schema::dropIfExists('nittoz_settings');
    }
};
