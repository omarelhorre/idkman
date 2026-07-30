<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->string('spotify_track_id')->unique();
            $table->string('name');
            $table->string('artist');
            $table->integer('duration_ms');
            $table->float('instrumentalness')->nullable();
            $table->float('energy')->nullable();
            $table->float('tempo')->nullable();
            $table->float('valence')->nullable();
            $table->float('speechiness_value')->nullable();
            $table->string('speechiness')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
    }
};
