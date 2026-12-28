<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFraudCheckerSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('fraud_checker_settings', function (Blueprint $table) {
            $table->id();
            $table->text('api_key');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('fraud_checker_settings');
    }
}
