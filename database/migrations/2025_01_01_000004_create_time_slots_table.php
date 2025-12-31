<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stadium_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->time('time');
            $table->boolean('is_available')->default(true);
            $table->integer('price');
            $table->timestamps();

            $table->unique(['stadium_id', 'date', 'time']);
            $table->index(['stadium_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
