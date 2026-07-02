<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('service')->unique(); // spotify, lastfm, musixmatch, claude
            $table->text('client_id')->nullable();    // encrypted
            $table->text('client_secret')->nullable(); // encrypted
            $table->text('api_key')->nullable();       // encrypted
            $table->enum('status', ['connected', 'error', 'rate_limited', 'untested'])->default('untested');
            $table->timestamp('last_tested_at')->nullable();
            $table->integer('daily_calls')->default(0);
            $table->date('daily_calls_reset_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};
