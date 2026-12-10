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
        Schema::table('moves', function (Blueprint $table) {
            // The cars standing between the moved car and the switching end
            // when the move was made, nearest the end first. They are pulled
            // with it and shoved back afterwards.
            $table->json('blockers')->nullable()->after('from_position');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moves', function (Blueprint $table) {
            $table->dropColumn('blockers');
        });
    }
};
