<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('diplomes')
            ->whereBetween('moyenne_generale', [10, 20])
            ->update([
                'mention' => DB::raw("CASE
                    WHEN moyenne_generale >= 10 AND moyenne_generale < 12 THEN 'Passable'
                    WHEN moyenne_generale >= 12 AND moyenne_generale < 14 THEN 'Assez bien'
                    WHEN moyenne_generale >= 14 AND moyenne_generale < 16 THEN 'Bien'
                    WHEN moyenne_generale >= 16 AND moyenne_generale <= 20 THEN 'Tres bien'
                    ELSE mention
                END"),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data recalculation is intentionally not reversible.
    }
};