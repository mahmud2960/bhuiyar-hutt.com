<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('order_details', 'product_name')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->string('product_name')->nullable()->after('product_id');
            });
        }

        if (! Schema::hasColumn('order_details', 'product_image')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->string('product_image')->nullable()->after('product_name');
            });
        }
    }

    public function down(): void
    {
        $columns = array_filter([
            Schema::hasColumn('order_details', 'product_name') ? 'product_name' : null,
            Schema::hasColumn('order_details', 'product_image') ? 'product_image' : null,
        ]);

        if ($columns) {
            Schema::table('order_details', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
