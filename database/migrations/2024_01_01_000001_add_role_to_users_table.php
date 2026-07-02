<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'admin', 'user'])->default('user')->after('email');
            $table->string('profile_photo')->nullable()->after('role');
            $table->boolean('is_suspended')->default(false)->after('profile_photo');
            $table->integer('daily_card_count')->default(0)->after('is_suspended');
            $table->date('daily_card_reset_date')->nullable()->after('daily_card_count');
            $table->enum('plan', ['free', 'premium'])->default('free')->after('daily_card_reset_date');
            $table->string('google_id')->nullable()->after('plan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'profile_photo', 'is_suspended',
                'daily_card_count', 'daily_card_reset_date', 'plan', 'google_id'
            ]);
        });
    }
};
