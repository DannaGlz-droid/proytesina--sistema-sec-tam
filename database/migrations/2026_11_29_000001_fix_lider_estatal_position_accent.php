<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Correct the spelling of the position at its source so every interface
     * displays the same label.
     */
    public function up(): void
    {
        DB::table('positions')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['lider estatal'])
            ->update(['name' => 'Líder estatal']);
    }

    /**
     * This migration fixes catalog data; rolling it back must not restore the typo.
     */
    public function down(): void
    {
        // Intentionally left blank.
    }
};
