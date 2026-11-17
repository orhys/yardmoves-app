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
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('position');
        });

        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('reporting_mark', 4);
            $table->string('number', 6);
            $table->string('kind');
            $table->boolean('loaded')->default(false);
            $table->string('destination', 12)->nullable();
        });

        Schema::create('moves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_track_id')->constrained('tracks')->cascadeOnDelete();
            $table->foreignId('to_track_id')->constrained('tracks')->cascadeOnDelete();
            $table->unsignedSmallInteger('from_position');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moves');
        Schema::dropIfExists('cars');
        Schema::dropIfExists('tracks');
    }
};
