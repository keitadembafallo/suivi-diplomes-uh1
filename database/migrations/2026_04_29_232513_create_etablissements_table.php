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
        Schema::create('etablissements', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('abreviation');
            $table->string('email')->unique();
            $table->text('adresse');
            $table->foreignId('universite_id')->nullable()->constrained('universites')->onDelete('cascade');
            $table->foreignId('doyen_id')->nullable()->constrained('users')->onDelete('set null');  // doyen = utilisateur avec rôle 'doyen'
            $table->foreignId('agent_scolarite_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('type_etablissement'); // Faculté, École, Institut, etc.
            $table->string('site_web')->nullable();
            $table->string('telephone')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('etablissements');
    }
};
