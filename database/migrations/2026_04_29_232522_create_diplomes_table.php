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
        Schema::create('diplomes', function (Blueprint $table) {
            $table->id();
            $table->string('code_apogee')->index();
            $table->string('identite_etudiant');      // nom complet ou référence textuelle
            $table->foreignId('etudiant_id')->constrained('etudiants')->onDelete('cascade'); // référence la table etudiants
            $table->foreignId('etablissement_id')->constrained('etablissements')->onDelete('cascade');
            $table->string('mention')->nullable();
            $table->decimal('moyenne_generale', 4, 2)->nullable();
            $table->string('statut_actuel');
            $table->string('lieu_retrait')->nullable();
            $table->string('type_diplome'); // Licence, Master, Doctorat, etc.
            $table->year('annee_obtention');
            $table->string('specialite')->nullable(); // spécialisation détaillée
            $table->string('numero_diplome')->unique(); // numéro officiel unique
            $table->date('date_delivrance')->nullable();
            $table->string('code_verification')->unique(); // pour validation numérique/QR code
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diplomes');
    }
};
