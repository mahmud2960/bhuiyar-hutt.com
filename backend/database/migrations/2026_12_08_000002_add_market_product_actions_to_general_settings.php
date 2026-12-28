<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'market_product_actions')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('market_product_actions', 16)->default('cart');
            });
        }
    }

    public function down(): void
    {
        // Preserve the saved setting, including when the column was added via phpMyAdmin.
    }
};
