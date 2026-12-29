<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'design4_home_config')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->longText('design4_home_config')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('general_settings', 'design4_home_config')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->dropColumn('design4_home_config');
            });
        }
    }
};
