<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'storefront_theme')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('storefront_theme', 16)->default('classic');
            });
        }
    }

    public function down(): void
    {
        // The column may also have been installed manually via phpMyAdmin.
        // Keep the saved theme on rollback.
    }
};
