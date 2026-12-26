<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed default system settings
        $defaults = [
            'free_daily_card_limit' => '10',
            'maintenance_mode' => 'false',
            'ai_primary_provider' => 'gemini',
            'ai_fallback_provider' => 'openai',
            'watermark_enabled' => 'true',
            'watermark_text' => 'Vibely',
        ];

        foreach ($defaults as $key => $value) {
            SystemSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        if (app()->environment('local') && config('demo.enabled')) {
            $this->call(DemoAccountsSeeder::class);
        }
    }
}
