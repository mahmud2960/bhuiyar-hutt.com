<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('general_settings', 'admin_logo')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('admin_logo')->nullable()->after('logo');
            });
        }
    }

    public function down(): void
    {
        // Preserve the uploaded branding when production uses the manual SQL release.
    }
};
