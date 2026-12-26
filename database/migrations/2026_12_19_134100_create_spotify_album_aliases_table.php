<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spotify_album_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('spotify_album_id', 100);
            $table->string('album_name');
            $table->string('alias_name');
            $table->timestamps();

            $table->unique(['user_id', 'spotify_album_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spotify_album_aliases');
    }
};
