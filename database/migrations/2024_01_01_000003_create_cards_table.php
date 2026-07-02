<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('song_title');
            $table->string('artist');
            $table->string('album')->nullable();
            $table->string('album_art_url')->nullable();
            $table->integer('release_year')->nullable();
            $table->string('genre')->nullable();
            $table->string('duration')->nullable();
            $table->string('record_label')->nullable();
            $table->string('bpm')->nullable();
            $table->boolean('bpm_estimated')->default(false);
            $table->string('musical_key')->nullable();
            $table->boolean('key_estimated')->default(false);
            $table->bigInteger('stream_count')->nullable();
            $table->bigInteger('listener_count')->nullable();
            $table->string('chart_position')->nullable();
            $table->enum('platform', ['tiktok', 'instagram', 'youtube', 'twitter', 'whatsapp'])->default('tiktok');
            $table->string('theme')->default('dark_wave');
            $table->text('caption')->nullable();
            $table->boolean('caption_is_ai')->default(false);
            $table->boolean('stats_visible')->default(true);
            $table->string('accent_color')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
