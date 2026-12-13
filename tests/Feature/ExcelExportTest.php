<?php

namespace Tests\Feature;

use App\Enums\DiplomeStatut;
use App\Exports\DiplomesExport;
use App\Exports\EtudiantsExport;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExcelExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_scolarite_exports_only_visible_diplomes_from_assigned_etablissement(): void
    {
        Excel::fake();

        $agentScolarite = User::factory()->create(['role' => 'agent_scolarite']);
        $etablissement = Etablissement::factory()->create(['agent_scolarite_id' => $agentScolarite->id]);
        $otherEtablissement = Etablissement::factory()->create();

        $visibleDiplome = Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::REMIS_ETUDIANT->value,
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($otherEtablissement)->create([
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);

        $this->actingAs($agentScolarite)
            ->get(route('exports.excel', [
                'resource' => 'diplomes',
                'context' => 'agent_scolarite',
            ]))
            ->assertOk();

        Excel::assertDownloaded($this->expectedFileName('diplomes', 'agent_scolarite'), function (DiplomesExport $export) use ($visibleDiplome): bool {
            return $export->query()->get()->pluck('id')->values()->all() === [$visibleDiplome->id];
        });
    }

    public function test_president_exports_university_diplomes_or_one_authorized_etablissement(): void
    {
        Excel::fake();

        $president = User::factory()->create(['role' => 'president']);
        $universite = Universite::factory()->create(['president_id' => $president->id]);
        $firstEtablissement = Etablissement::factory()->create(['universite_id' => $universite->id]);
        $secondEtablissement = Etablissement::factory()->create(['universite_id' => $universite->id]);
        $otherEtablissement = Etablissement::factory()->for(Universite::factory()->create())->create();

        $firstDiplome = Diplome::factory()->for(Etudiant::factory()->create())->for($firstEtablissement)->create([
            'statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
        ]);
        $secondDiplome = Diplome::factory()->for(Etudiant::factory()->create())->for($secondEtablissement)->create([
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT->value,
            'transmis_par_president_at' => null,
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($firstEtablissement)->create([
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT->value,
            'transmis_par_president_at' => now(),
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($otherEtablissement)->create([
            'statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
        ]);

        $this->actingAs($president)
            ->get(route('exports.excel', [
                'resource' => 'diplomes',
                'context' => 'president',
            ]))
            ->assertOk();

        Excel::assertDownloaded($this->expectedFileName('diplomes', 'president'), function (DiplomesExport $export) use ($firstDiplome, $secondDiplome): bool {
            return $export->query()->get()->pluck('id')->sort()->values()->all() === collect([$firstDiplome->id, $secondDiplome->id])->sort()->values()->all();
        });

        $this->actingAs($president)
            ->get(route('exports.excel', [
                'resource' => 'diplomes',
                'context' => 'president',
                'etablissement_id' => $firstEtablissement->id,
            ]))
            ->assertOk();

        Excel::assertDownloaded($this->expectedFileName('diplomes', 'president'), function (DiplomesExport $export) use ($firstDiplome): bool {
            return $export->query()->get()->pluck('id')->values()->all() === [$firstDiplome->id];
        });
    }

    public function test_agent_presidence_cannot_export_an_etablissement_outside_its_university(): void
    {
        $agentPresidence = User::factory()->create(['role' => 'agent_presidence']);
        Universite::factory()->create(['agent_presidence_id' => $agentPresidence->id]);
        $otherEtablissement = Etablissement::factory()->for(Universite::factory()->create())->create();

        $this->actingAs($agentPresidence)
            ->get(route('exports.excel', [
                'resource' => 'etudiants',
                'context' => 'agent_presidence',
                'etablissement_id' => $otherEtablissement->id,
            ]))
            ->assertForbidden();
    }

    public function test_student_export_respects_filters_and_uses_users_email(): void
    {
        Excel::fake();

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $studentUser = User::factory()->create([
            'role' => 'etudiant',
            'email' => 'adresse-actuelle@example.test',
        ]);
        $student = Etudiant::factory()->for($studentUser, 'user')->create();
        $etablissement = Etablissement::factory()->for(Universite::factory()->create())->create();

        Diplome::factory()->for($student)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);

        $this->actingAs($supadmyn)
            ->get(route('exports.excel', [
                'resource' => 'etudiants',
                'context' => 'supadmyn',
                'statut' => DiplomeStatut::PRET_RETRAIT->value,
            ]))
            ->assertOk();

        Excel::assertDownloaded($this->expectedFileName('etudiants', 'supadmyn'), function (EtudiantsExport $export): bool {
            $students = $export->query()->get();

            return $students->count() === 1
                && in_array('adresse-actuelle@example.test', $export->map($students->first()), true);
        });
    }

    public function test_supadmyn_diplome_export_respects_advanced_filters(): void
    {
        Excel::fake();

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $studentUser = User::factory()->create([
            'role' => 'etudiant',
            'email' => 'export-audit@example.test',
        ]);
        $student = Etudiant::factory()->for($studentUser, 'user')->create();
        $etablissement = Etablissement::factory()->for(Universite::factory()->create())->create();
        $target = Diplome::factory()->for($student)->for($etablissement)->create([
            'numero_diplome' => 'DIP-EXPORT-ADVANCED-YES',
            'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
            'mention' => 'Tres bien',
            'moyenne_generale' => 16,
            'specialite' => 'Genie logiciel avance',
        ]);
        Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'numero_diplome' => 'DIP-EXPORT-ADVANCED-NO',
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
            'mention' => 'Passable',
            'moyenne_generale' => 10,
            'specialite' => 'Gestion',
        ]);

        $this->actingAs($supadmyn)
            ->get(route('exports.excel', [
                'resource' => 'diplomes',
                'context' => 'supadmyn',
                'statut' => DiplomeStatut::PRET_RETRAIT->value,
                'mention' => 'Tres bien',
            'moyenne_generale' => 16,
                'specialite' => 'logiciel avance',
                'numero_diplome' => 'ADVANCED-YES',
                'etablissement_id' => $etablissement->id,
            ]))
            ->assertOk();

        Excel::assertDownloaded($this->expectedFileName('diplomes', 'supadmyn'), function (DiplomesExport $export) use ($target): bool {
            return $export->query()->get()->pluck('id')->values()->all() === [$target->id];
        });
    }

    private function expectedFileName(string $resource, string $context): string
    {
        return sprintf('%s-%s-%s.xlsx', $resource, str_replace('_', '-', $context), now()->format('Y-m-d'));
    }
}
