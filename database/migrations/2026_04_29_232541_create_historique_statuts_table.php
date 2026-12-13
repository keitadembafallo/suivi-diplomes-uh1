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
        Schema::create('historique_statuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diplome_id')->constrained('diplomes')->onDelete('cascade');
            $table->dateTime('date');
            $table->string('statut');
            $table->foreignId('acteur_id')->constrained('users')->onDelete('cascade'); // qui a effectué l'action
            $table->text('motif_rejet')->nullable();
            $table->text('commentaires')->nullable();
            $table->json('documents_associes')->nullable(); // chemins vers fichiers justificatifs
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_statuts');
    }
};
