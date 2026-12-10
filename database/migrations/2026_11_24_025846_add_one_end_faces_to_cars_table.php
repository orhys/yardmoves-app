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
        Schema::table('cars', function (Blueprint $table) {
            // Which end of the track the car's #1 end points to: "switching"
            // or "far". Switching through the yard never turns a car, so this
            // stays the same as the car moves from track to track.
            $table->string('one_end_faces', 9)->default('switching')->after('destination');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn('one_end_faces');
        });
    }
};
