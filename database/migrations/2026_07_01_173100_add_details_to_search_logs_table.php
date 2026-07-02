<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('search_logs', function (Blueprint $table) {
            $table->string('source')->nullable()->after('selected_artist');
            $table->string('external_id')->nullable()->after('source');
            $table->string('album')->nullable()->after('external_id');
            $table->text('album_art')->nullable()->after('album');
            $table->integer('duration_ms')->nullable()->after('album_art');
            $table->integer('release_year')->nullable()->after('duration_ms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('search_logs', function (Blueprint $table) {
            $table->dropColumn(['source', 'external_id', 'album', 'album_art', 'duration_ms', 'release_year']);
        });
    }
};
