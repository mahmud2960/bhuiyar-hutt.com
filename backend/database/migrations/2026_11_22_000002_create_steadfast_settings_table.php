<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSteadfastSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('steadfast_settings', function (Blueprint $table) {
            $table->id();
            $table->text('api_key');
            $table->text('secret_key');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('steadfast_settings');
    }
}
