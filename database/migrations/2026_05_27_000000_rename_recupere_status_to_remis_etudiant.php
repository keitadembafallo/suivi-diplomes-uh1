<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_STATUS = 'récupéré';
    private const NEW_STATUS = "Remis à l'étudiant";

    public function up(): void
    {
        DB::table('diplomes')
            ->where('statut_actuel', self::OLD_STATUS)
            ->update(['statut_actuel' => self::NEW_STATUS]);

        DB::table('historique_statuts')
            ->where('statut', self::OLD_STATUS)
            ->update(['statut' => self::NEW_STATUS]);
    }

    public function down(): void
    {
        DB::table('diplomes')
            ->where('statut_actuel', self::NEW_STATUS)
            ->update(['statut_actuel' => self::OLD_STATUS]);

        DB::table('historique_statuts')
            ->where('statut', self::NEW_STATUS)
            ->update(['statut' => self::OLD_STATUS]);
    }
};
