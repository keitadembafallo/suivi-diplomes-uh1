<?php

namespace Tests\Feature;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\HistoriqueStatut;
use App\Models\Universite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_factories_can_create_records(): void
    {
        $universite = Universite::factory()
            ->withPresident()
            ->withAgentPresidence()
            ->create();

        $etablissement = Etablissement::factory()
            ->withDoyen()
            ->withAgentScolarite()
            ->create();

        $etudiant = Etudiant::factory()->create();

        $diplome = Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create();

        $historiqueStatut = HistoriqueStatut::factory()
            ->for($diplome)
            ->rejected()
            ->withDocuments()
            ->create();

        $this->assertDatabaseHas('universites', ['id' => $universite->id]);
        $this->assertDatabaseHas('etablissements', [
            'id' => $etablissement->id,
            'universite_id' => null,
        ]);
        $this->assertDatabaseHas('etudiants', ['id' => $etudiant->id]);
        $this->assertDatabaseHas('diplomes', ['id' => $diplome->id]);
        $this->assertSame(Diplome::mentionFromMoyenne($diplome->moyenne_generale), $diplome->mention);
        $this->assertDatabaseHas('historique_statuts', [
            'id' => $historiqueStatut->id,
            'statut' => DiplomeStatut::RENVOYE_CORRECTION->value,
        ]);
    }


    public function test_diplome_mention_is_recalculated_from_moyenne(): void
    {
        $etudiant = Etudiant::factory()->create();
        $etablissement = Etablissement::factory()->create();

        $diplome = Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create([
                'moyenne_generale' => 12.5,
                'mention' => 'Tres bien',
            ]);

        $this->assertSame('Assez bien', $diplome->fresh()->mention);

        $diplome->update([
            'moyenne_generale' => 16,
            'mention' => 'Passable',
        ]);

        $this->assertSame('Tres bien', $diplome->fresh()->mention);
    }

    public function test_student_can_have_multiple_diplomes_with_same_code_apogee(): void
    {
        $etudiant = Etudiant::factory()->create(['code_apogee' => 'APO-SHARED-001']);
        $etablissement = Etablissement::factory()->create();

        Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create([
                'code_apogee' => 'APO-SHARED-001',
                'numero_diplome' => 'DIP-SHARED-001',
            ]);

        Diplome::factory()
            ->for($etudiant)
            ->for($etablissement)
            ->create([
                'code_apogee' => 'APO-SHARED-001',
                'numero_diplome' => 'DIP-SHARED-002',
            ]);

        $this->assertSame(2, $etudiant->diplomes()->where('code_apogee', 'APO-SHARED-001')->count());
    }
}
