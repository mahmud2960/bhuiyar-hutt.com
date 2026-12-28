<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $adminEmail = env('ADMIN_INITIAL_EMAIL');
        $adminPassword = env('ADMIN_INITIAL_PASSWORD');

        if ($adminEmail && $adminPassword) {
            Admin::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => env('ADMIN_INITIAL_NAME', 'admin'),
                    'password' => Hash::make($adminPassword),
                ]
            );
        }
        $this->call(DivisionSeeder::class);
        $this->call(GeneralSetting::class);
    }
}
