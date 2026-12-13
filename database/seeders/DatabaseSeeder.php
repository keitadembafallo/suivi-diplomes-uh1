<?php

namespace Database\Seeders;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\HistoriqueStatut;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $supadmyn = User::factory()->create([
            'firstname' => 'Admin',
            'name' => 'Systeme',
            'email' => 'admin@example.com',
            'role' => 'supadmyn',
            'password' => Hash::make('password'),
        ]);

        $president = User::factory()->create([
            'firstname' => 'President',
            'name' => 'Demo',
            'email' => 'president@example.com',
            'role' => 'president',
        ]);

        $agentPresidence = User::factory()->create([
            'firstname' => 'Agent',
            'name' => 'Presidence',
            'email' => 'agent.presidence@example.com',
            'role' => 'agent_presidence',
        ]);

        $universite = Universite::factory()->create([
            'president_id' => $president->id,
            'agent_presidence_id' => $agentPresidence->id,
        ]);

        $doyen = User::factory()->create([
            'firstname' => 'Doyen',
            'name' => 'Demo',
            'email' => 'doyen@example.com',
            'role' => 'doyen',
        ]);

        $agentScolarite = User::factory()->create([
            'firstname' => 'Agent',
            'name' => 'Scolarite',
            'email' => 'agent.scolarite@example.com',
            'role' => 'agent_scolarite',
        ]);

        $etablissement = Etablissement::factory()->create([
            'universite_id' => $universite->id,
            'doyen_id' => $doyen->id,
            'agent_scolarite_id' => $agentScolarite->id,
        ]);

        Etudiant::factory()
            ->count(12)
            ->create()
            ->each(function (Etudiant $etudiant) use ($etablissement, $agentScolarite) {
                $diplome = Diplome::factory()
                    ->for($etudiant)
                    ->for($etablissement)
                    ->create([
                        'identite_etudiant' => trim(($etudiant->user?->firstname ?? '').' '.($etudiant->user?->name ?? '')),
                        'code_apogee' => $etudiant->code_apogee,
                    ]);

                HistoriqueStatut::factory()->create([
                    'diplome_id' => $diplome->id,
                    'statut' => DiplomeStatut::IMPORTE,
                    'acteur_id' => $agentScolarite->id,
                    'commentaires' => 'Import initial via donnees fake.',
                ]);
            });

        $this->call(DummyRecordsSeeder::class);

        $supadmyn->update(['email_verified_at' => now()]);
    }
}
