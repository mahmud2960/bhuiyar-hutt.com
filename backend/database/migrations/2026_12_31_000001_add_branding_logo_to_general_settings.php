<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'branding_logo')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('branding_logo')->nullable();
            });
        }

        if (!Schema::hasColumn('general_settings', 'branding_logo_enabled')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->boolean('branding_logo_enabled')->default(true);
            });
        }
    }

    public function down(): void
    {
        // Preserve the branding setting when production uses the reviewed manual SQL release.
    }
};
