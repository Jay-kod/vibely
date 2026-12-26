<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseARuntimeStabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_connection_configures_wal_and_busy_timeout(): void
    {
        $this->assertSame(5000, config('database.connections.sqlite.busy_timeout'));
        $this->assertSame('WAL', config('database.connections.sqlite.journal_mode'));
        $this->assertSame('NORMAL', config('database.connections.sqlite.synchronous'));
    }

    public function test_app_service_provider_boot_skips_schema_has_table_when_cache_is_warm(): void
    {
        SystemSetting::set('brevo_email_enabled', 'false');
        // Prime cache
        SystemSetting::get('brevo_email_enabled', 'false');

        DB::flushQueryLog();
        DB::enableQueryLog();

        (new AppServiceProvider($this->app))->boot();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        foreach ($queries as $query) {
            $sql = strtolower($query['query'] ?? '');
            $this->assertStringNotContainsString('sqlite_master', $sql);
            $this->assertStringNotContainsString('information_schema', $sql);
        }

        $this->assertCount(0, $queries);
    }

    public function test_app_service_provider_boot_toggles_brevo_mailer_from_system_settings(): void
    {
        config(['mail.default_fallback' => 'array']);

        SystemSetting::set('brevo_email_enabled', 'true');
        SystemSetting::set('brevo_sender_email', 'noreply@example.com');
        SystemSetting::set('brevo_sender_name', 'Vibely App');
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('brevo', config('mail.default'));
        $this->assertSame('noreply@example.com', config('mail.from.address'));
        $this->assertSame('Vibely App', config('mail.from.name'));

        SystemSetting::set('brevo_email_enabled', 'false');
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('array', config('mail.default'));
    }
}
