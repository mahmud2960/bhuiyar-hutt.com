<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('meta_capi_settings')) {
            Schema::create('meta_capi_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('dataset_id', 25);
                $table->string('graph_version', 16);
                $table->text('access_token');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_capi_settings');
    }
};
