<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create the Super Admin account
        User::updateOrCreate(
            ['email' => 'admin@songcard.io'],
            [
                'name' => 'Free_Guy',
                'password' => bcrypt('SongCard@2026'),
                'role' => 'super_admin',
                'plan' => 'premium',
                'email_verified_at' => now(),
            ]
        );

        // Seed default system settings
        $defaults = [
            'free_daily_card_limit' => '10',
            'maintenance_mode' => 'false',
            'ai_model' => 'claude-sonnet-4-20250514',
            'watermark_enabled' => 'true',
            'watermark_text' => 'SongCard',
        ];

        foreach ($defaults as $key => $value) {
            SystemSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
