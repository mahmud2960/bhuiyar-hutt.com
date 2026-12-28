<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'market_home_products')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->json('market_home_products')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Preserve selections, including when the column was added via phpMyAdmin.
    }
};
