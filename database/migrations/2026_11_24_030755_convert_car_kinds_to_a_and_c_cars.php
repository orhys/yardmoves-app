<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Every car is now an A-car (cab at its #1 end) or a C-car (no cab). The
     * old freight types don't say which, so existing cars become C-cars until
     * someone sets them; a C-car is the safe guess, since it can't move alone.
     */
    public function up(): void
    {
        DB::table('cars')->whereNotIn('kind', ['A', 'C'])->update(['kind' => 'C']);
    }

    /**
     * The old freight types can't be recovered.
     */
    public function down(): void
    {
        //
    }
};
