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
        Schema::create('etudiants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('CNE')->unique();
            $table->string('CIN')->unique();
            $table->string('sexe');
            $table->string('situation_familiale')->nullable();
            $table->string('code_apogee')->unique();
            $table->date('date_naissance');
            $table->string('pays_naissance');
            $table->string('nationalite');
            $table->text('adresse');
            $table->string('mail')->nullable();   // redondant avec users.email mais peut être différent
            $table->string('filiere');
            $table->string('photo')->nullable(); // chemin vers photo d'identité
            $table->date('date_inscription');
            $table->string('niveau_etude_actuel'); // L1, M2, Doctorat, etc.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('etudiants');
    }
};
