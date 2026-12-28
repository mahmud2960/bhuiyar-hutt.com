
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLandingPagesTable extends Migration
{
    public function up()
    {
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->string('title');
            $table->string('slug')->unique();

            $table->string('headline')->nullable();
            $table->text('subtitle')->nullable();

            $table->string('banner_image')->nullable();
            $table->string('video_url')->nullable();

            $table->longText('description')->nullable();
            $table->json('benefits')->nullable();
            $table->json('sections')->nullable();

            $table->string('offer_text')->nullable();
            $table->string('button_text')->default('অর্ডার করুন');

            $table->string('theme_color', 7)->default('#4f46e5');
            $table->string('button_color', 7)->default('#16a34a');

            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();

            $table->string('status', 20)->default('draft')->index();

            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->index('product_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('landing_pages');
    }
}
