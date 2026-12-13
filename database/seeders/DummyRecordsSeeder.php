<?php

namespace Database\Seeders;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\HistoriqueStatut;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Database\Seeder;

class DummyRecordsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'etudiant' => 25,
            'agent_scolarite' => 6,
            'doyen' => 6,
            'agent_presidence' => 4,
            'president' => 4,
        ] as $role => $count) {
            for ($index = 0; $index < $count; $index++) {
                User::factory()->create([
                    'role' => $role,
                    'statut_compte' => $index % 7 !== 0,
                ]);
            }
        }

        $universite = Universite::first() ?? Universite::factory()
            ->withPresident()
            ->withAgentPresidence()
            ->create();

        $etablissements = Etablissement::where('universite_id', $universite->id)->get();

        if ($etablissements->isEmpty()) {
            $etablissements = Etablissement::factory()
                ->count(3)
                ->withDoyen()
                ->withAgentScolarite()
                ->create(['universite_id' => $universite->id]);
        }

        $statuses = [
            DiplomeStatut::IMPORTE,
            DiplomeStatut::RENVOYE_CORRECTION,
            DiplomeStatut::CORRIGE,
            DiplomeStatut::VERIFIE_ETABLISSEMENT,
            DiplomeStatut::ENVOYE_DOYEN,
            DiplomeStatut::SIGNE_DOYEN,
            DiplomeStatut::ENVOYE_PRESIDENCE,
            DiplomeStatut::RECEPTIONNE_PRESIDENCE,
            DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT,
            DiplomeStatut::SIGNE_PRESIDENT,
            DiplomeStatut::ENVOYE_SCOLARITE,
            DiplomeStatut::PRET_RETRAIT,
            DiplomeStatut::REMIS_ETUDIANT,
        ];

        Etudiant::factory()
            ->count(90)
            ->create()
            ->each(function (Etudiant $etudiant, int $index) use ($etablissements, $statuses): void {
                $status = $statuses[$index % count($statuses)];
                $diplome = Diplome::factory()
                    ->for($etudiant)
                    ->for($etablissements[$index % $etablissements->count()])
                    ->create([
                        'identite_etudiant' => trim(($etudiant->user?->firstname ?? '').' '.($etudiant->user?->name ?? '')),
                        'code_apogee' => $etudiant->code_apogee,
                        'statut_actuel' => $status,
                        'transmis_par_president_at' => $status === DiplomeStatut::SIGNE_PRESIDENT && $index % 2 === 0
                            ? now()->subDays($index % 10)
                            : null,
                    ]);

                HistoriqueStatut::factory()->create([
                    'diplome_id' => $diplome->id,
                    'statut' => $status,
                    'acteur_id' => User::where('role', 'agent_scolarite')->value('id') ?? User::query()->value('id'),
                    'commentaires' => 'Statut de demonstration pour tester DataTables.',
                ]);
            });

        $this->createMultiDiplomeStudent($etablissements->first());
    }

    private function createMultiDiplomeStudent(Etablissement $etablissement): void
    {
        $user = User::factory()->create([
            'firstname' => 'Etudiant',
            'name' => 'Multi',
            'email' => 'etudiant.multi@example.com',
            'role' => 'etudiant',
            'statut_compte' => true,
        ]);

        $etudiant = Etudiant::factory()
            ->for($user, 'user')
            ->create([
                'code_apogee' => 'APO-MULTI-001',
                'filiere' => 'Informatique',
                'niveau_etude_actuel' => 'Doctorat',
            ]);

        $commonDiplomeData = [
            'identite_etudiant' => 'Etudiant Multi',
            'code_apogee' => $etudiant->code_apogee,
        ];

        $licence = Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create($commonDiplomeData + [
                'type_diplome' => 'Licence',
                'annee_obtention' => 2021,
                'specialite' => 'Informatique',
                'numero_diplome' => 'DIP-MULTI-LICENCE',
                'statut_actuel' => DiplomeStatut::REMIS_ETUDIANT,
            ]);

        $this->createNormalWorkflowHistory($licence);

        $master = Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create($commonDiplomeData + [
                'type_diplome' => 'Master',
                'annee_obtention' => 2023,
                'specialite' => 'Genie logiciel',
                'numero_diplome' => 'DIP-MULTI-MASTER',
                'statut_actuel' => DiplomeStatut::REMIS_ETUDIANT,
            ]);

        $this->createNormalWorkflowHistory($master);

        $doctorat = Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create($commonDiplomeData + [
                'type_diplome' => 'Doctorat',
                'annee_obtention' => 2026,
                'specialite' => 'Intelligence artificielle',
                'numero_diplome' => 'DIP-MULTI-DOCTORAT',
                'statut_actuel' => DiplomeStatut::VERIFIE_ETABLISSEMENT,
            ]);

        $this->createVerifiedByEtablissementHistory($doctorat);
    }

    private function createNormalWorkflowHistory(Diplome $diplome): void
    {
        $actors = $this->workflowActors($diplome);
        $startedAt = now()->subDays(12);
        $transmittedAt = null;

        foreach ([
            [DiplomeStatut::IMPORTE, $actors['agent_scolarite'], 'Import initial du diplôme.'],
            [DiplomeStatut::VERIFIE_ETABLISSEMENT, $actors['agent_scolarite'], 'Diplôme vérifié par la scolarité.'],
            [DiplomeStatut::ENVOYE_DOYEN, $actors['agent_scolarite'], 'Diplôme transmis au Doyen/Directeur pour signature.'],
            [DiplomeStatut::SIGNE_DOYEN, $actors['doyen'], 'Diplôme signé par le Doyen/Directeur.'],
            [DiplomeStatut::ENVOYE_PRESIDENCE, $actors['doyen'], 'Diplôme transmis à la présidence.'],
            [DiplomeStatut::RECEPTIONNE_PRESIDENCE, $actors['agent_presidence'], 'Diplôme réceptionné à la présidence.'],
            [DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT, $actors['agent_presidence'], 'Diplôme vérifié et mis en attente de signature président.'],
            [DiplomeStatut::SIGNE_PRESIDENT, $actors['president'], 'Diplôme signé par le président.'],
            [DiplomeStatut::SIGNE_PRESIDENT, $actors['president'], 'Diplôme transmis par le président à l’agent de présidence.'],
            [DiplomeStatut::ENVOYE_SCOLARITE, $actors['agent_presidence'], 'Diplôme renvoyé à la scolarité.'],
            [DiplomeStatut::PRET_RETRAIT, $actors['agent_scolarite'], 'Diplôme rendu disponible pour retrait.'],
            [DiplomeStatut::REMIS_ETUDIANT, $actors['agent_scolarite'], "Diplôme remis à l'étudiant."],
        ] as $index => [$statut, $acteurId, $commentaires]) {
            $date = $startedAt->copy()->addDay($index);

            if ($index === 8) {
                $transmittedAt = $date;
            }

            HistoriqueStatut::factory()->create([
                'diplome_id' => $diplome->id,
                'date' => $date,
                'statut' => $statut,
                'acteur_id' => $acteurId,
                'commentaires' => $commentaires,
            ]);
        }

        $diplome->update(['transmis_par_president_at' => $transmittedAt]);
    }

    private function createVerifiedByEtablissementHistory(Diplome $diplome): void
    {
        $agentScolariteId = $this->workflowActors($diplome)['agent_scolarite'];
        $startedAt = now()->subDays(2);

        foreach ([
            [DiplomeStatut::IMPORTE, 'Import initial du diplôme.'],
            [DiplomeStatut::VERIFIE_ETABLISSEMENT, 'Diplôme vérifié par la scolarité.'],
        ] as $index => [$statut, $commentaires]) {
            HistoriqueStatut::factory()->create([
                'diplome_id' => $diplome->id,
                'date' => $startedAt->copy()->addDay($index),
                'statut' => $statut,
                'acteur_id' => $agentScolariteId,
                'commentaires' => $commentaires,
            ]);
        }
    }

    /**
     * @return array{agent_scolarite: int, doyen: int, agent_presidence: int, president: int}
     */
    private function workflowActors(Diplome $diplome): array
    {
        $diplome->loadMissing('etablissement.universite');

        $fallbackId = User::query()->value('id');
        $agentScolariteId = $diplome->etablissement?->agent_scolarite_id
            ?? User::where('role', 'agent_scolarite')->value('id')
            ?? $fallbackId;

        return [
            'agent_scolarite' => $agentScolariteId,
            'doyen' => $diplome->etablissement?->doyen_id
                ?? User::where('role', 'doyen')->value('id')
                ?? $agentScolariteId,
            'agent_presidence' => $diplome->etablissement?->universite?->agent_presidence_id
                ?? User::where('role', 'agent_presidence')->value('id')
                ?? $agentScolariteId,
            'president' => $diplome->etablissement?->universite?->president_id
                ?? User::where('role', 'president')->value('id')
                ?? $agentScolariteId,
        ];
    }
}
