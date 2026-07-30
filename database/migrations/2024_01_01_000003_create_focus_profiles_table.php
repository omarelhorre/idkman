<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('focus_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->float('avg_tempo')->default(0);
            $table->float('avg_energy')->default(0);
            $table->float('avg_valence')->default(0);
            $table->float('avg_instrumentalness')->default(0);
            $table->float('avg_speechiness')->default(0);
            $table->integer('total_focused_songs')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('focus_profiles');
    }
};
