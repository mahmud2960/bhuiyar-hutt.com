<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOtpSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('otp_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->text('api_key')->nullable();
            $table->string('sender_id', 100)->nullable();
            $table->string('message_template', 320)->default('Your Masemart order verification OTP is {otp}. It expires in 5 minutes.');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('otp_settings');
    }
}
