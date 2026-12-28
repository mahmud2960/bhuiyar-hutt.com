<?php

namespace Tests\Unit;

use App\Models\SteadfastSetting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SteadfastSettingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('steadfast_settings', function (Blueprint $table) {
            $table->id();
            $table->text('api_key');
            $table->text('secret_key');
            $table->timestamps();
        });
    }

    public function test_it_encrypts_and_returns_saved_credentials(): void
    {
        SteadfastSetting::create([
            'api_key' => 'steadfast-api-key',
            'secret_key' => 'steadfast-secret-key',
        ]);

        $stored = DB::table('steadfast_settings')->first();
        $this->assertNotSame('steadfast-api-key', $stored->api_key);
        $this->assertNotSame('steadfast-secret-key', $stored->secret_key);

        $this->assertSame([
            'api_key' => 'steadfast-api-key',
            'secret_key' => 'steadfast-secret-key',
        ], SteadfastSetting::credentials());
    }
}
