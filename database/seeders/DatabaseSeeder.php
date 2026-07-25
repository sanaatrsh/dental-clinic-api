<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@dental.clinic'],
            [
                'name' => 'مدير العيادة',
                'password' => Hash::make('password'),
            ],
        );

        Setting::set('clinic_name', 'عيادة الأسنان');
        Setting::set('doctor_email', '');
        Setting::set('theme', 'light');
    }
}
