<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdvancedFieldsToLandingPagesTable extends Migration
{
    public function up()
    {
        Schema::table('landing_pages', function (Blueprint $table) {

            // Design selection
            $table->string('template', 30)
                ->default('premium_dark');

            // Hero media
            $table->string('hero_media_type', 20)
                ->default('image');

            // Dynamic sections
            $table->json('features')->nullable();
            $table->json('trust_badges')->nullable();
            $table->json('gallery_images')->nullable();

            // Optional sections
            $table->boolean('offer_enabled')->default(false);
            $table->timestamp('offer_deadline')->nullable();

            $table->boolean('gallery_enabled')->default(true);
            $table->boolean('features_enabled')->default(true);
            $table->boolean('trust_badges_enabled')->default(true);
        });
    }

    public function down()
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            $table->dropColumn([
                'template',
                'hero_media_type',
                'features',
                'trust_badges',
                'gallery_images',
                'offer_enabled',
                'offer_deadline',
                'gallery_enabled',
                'features_enabled',
                'trust_badges_enabled',
            ]);
        });
    }
}
