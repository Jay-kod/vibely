<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('song_title');
            $table->string('artist');
            $table->string('album')->nullable();
            $table->string('album_art_url')->nullable();
            $table->string('spotify_id')->nullable();
            $table->string('lastfm_url')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'song_title', 'artist']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_songs');
    }
};
