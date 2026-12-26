<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->index()->after('google_id');
        });

        Schema::create('premium_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'revoked_at', 'expires_at']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('stripe');
            $table->string('provider_customer_id')->nullable()->index();
            $table->string('provider_subscription_id')->nullable()->unique();
            $table->string('status', 32)->index();
            $table->string('plan_code', 32)->default('premium');
            $table->string('billing_interval', 20)->default('month');
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('amount_cents')->default(0);
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('grace_period_ends_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 100)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('provider', 32)->default('stripe');
            $table->string('provider_checkout_session_id')->nullable()->unique();
            $table->string('provider_payment_intent_id')->nullable()->index();
            $table->string('provider_invoice_id')->nullable()->index();
            $table->string('provider_charge_id')->nullable()->index();
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedInteger('quoted_amount_cents');
            $table->string('currency', 3)->default('USD');
            $table->string('billing_interval', 20)->default('month');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_event_id');
            $table->string('event_type', 100);
            $table->string('status', 32)->default('processing');
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_event_id']);
        });

        $now = now();
        $legacyPremiumUserIds = DB::table('users')
            ->where('role', 'user')
            ->where('plan', 'premium')
            ->pluck('id');

        foreach ($legacyPremiumUserIds as $userId) {
            DB::table('premium_grants')->insert([
                'user_id' => $userId,
                'granted_by' => null,
                'reason' => 'Migrated legacy manual Premium access',
                'starts_at' => $now,
                'expires_at' => null,
                'revoked_at' => null,
                'revoked_by' => null,
                'revoke_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('premium_grants');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('stripe_customer_id');
        });
    }
};
