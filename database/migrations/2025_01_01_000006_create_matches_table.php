<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stadium_id')->constrained()->onDelete('cascade');
            $table->foreignId('organizer_id')->constrained('users')->onDelete('cascade');
            $table->date('date');
            $table->time('time');
            $table->enum('field_size', ['5v5', '7v7', '11v11']);
            $table->enum('skill_level', ['beginner', 'intermediate', 'advanced', 'professional']);
            $table->integer('slots_needed');
            $table->integer('max_players');
            $table->integer('current_players')->default(0);
            $table->integer('price_per_player');
            $table->text('notes')->nullable();
            $table->json('rules')->nullable();
            $table->enum('status', ['open', 'full', 'in_progress', 'completed', 'cancelled'])->default('open');
            $table->timestamps();

            $table->index(['status', 'date']);
            $table->index('skill_level');
            $table->index('field_size');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
