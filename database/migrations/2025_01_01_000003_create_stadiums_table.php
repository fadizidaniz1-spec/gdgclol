<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stadiums', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->enum('field_size', ['5v5', '7v7', '11v11']);
            $table->integer('price_per_hour');
            $table->decimal('rating', 3, 2)->default(0);
            $table->string('image')->nullable();
            $table->json('images')->nullable();
            $table->json('amenities')->nullable();
            $table->time('opening_hour')->default('08:00');
            $table->time('closing_hour')->default('23:00');
            $table->string('contact_phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
            $table->index('field_size');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stadiums');
    }
};
