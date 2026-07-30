<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaults', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->unique()->constrained()->cascadeOnDelete();
            $table->integer('unlocked_slots')->default(3);
            $table->timestamps();
        });

        Schema::create('vault_songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['vault_id', 'song_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vault_songs');
        Schema::dropIfExists('vaults');
    }
};
