<?php

namespace Tests\Feature;

use App\Enums\DiplomeStatut;
use App\Events\DiplomePretRetrait;
use App\Listeners\SendDiplomePretRetraitEmail;
use App\Mail\DiplomePretRetraitMail;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\Universite;
use App\Models\User;
use Database\Seeders\DummyRecordsSeeder;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DiplomeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_scolarite_rejection_requires_a_motif_and_is_traced(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $this->actingAs($agentScolarite)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'renvoyer_correction',
            ])
            ->assertSessionHasErrors('motif_rejet');

        $this->actingAs($agentScolarite)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'renvoyer_correction',
                'motif_rejet' => 'Nom de famille incomplet.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::RENVOYE_CORRECTION->value,
        ]);

        $this->assertDatabaseHas('historique_statuts', [
            'diplome_id' => $diplome->id,
            'statut' => DiplomeStatut::RENVOYE_CORRECTION->value,
            'acteur_id' => $agentScolarite->id,
            'motif_rejet' => 'Nom de famille incomplet.',
        ]);
    }

    public function test_diplome_transition_can_be_processed_as_json_for_datatable_actions(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $this->actingAs($agentScolarite)
            ->postJson(route('diplomes.transition', $diplome), [
                'action' => 'verifier_etablissement',
            ])
            ->assertOk()
            ->assertJsonFragment([
                'message' => 'Transition enregistree.',
                'statut' => DiplomeStatut::VERIFIE_ETABLISSEMENT->value,
            ]);

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::VERIFIE_ETABLISSEMENT->value,
        ]);
    }

    public function test_transition_with_valid_action_but_wrong_status_is_rejected_without_mutation(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $this->assertSame(DiplomeStatut::IMPORTE, $diplome->statut_actuel);

        $this->actingAs($agentScolarite)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'transmettre_doyen',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);
        $this->assertSame(0, $diplome->historiqueStatuts()->count());
    }

    public function test_transition_with_unauthorized_role_is_forbidden_without_mutation(): void
    {
        [, $diplome] = $this->workflowFixture();
        $student = User::factory()->create(['role' => 'etudiant']);
        $etudiant = Etudiant::factory()->for($student, 'user')->create();
        $diplome->update(['etudiant_id' => $etudiant->id]);

        $this->actingAs($student)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'verifier_etablissement',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);
        $this->assertSame(0, $diplome->historiqueStatuts()->count());
    }

    public function test_cross_scope_users_cannot_transition_diplomes_outside_their_perimeter(): void
    {
        [, $diplome] = $this->workflowFixture();
        $otherAgentScolarite = User::factory()->create(['role' => 'agent_scolarite']);
        $otherDoyen = User::factory()->create(['role' => 'doyen']);
        $otherAgentPresidence = User::factory()->create(['role' => 'agent_presidence']);
        $otherPresident = User::factory()->create(['role' => 'president']);
        $otherUniversite = Universite::factory()->create([
            'agent_presidence_id' => $otherAgentPresidence->id,
            'president_id' => $otherPresident->id,
        ]);
        Etablissement::factory()->create([
            'universite_id' => $otherUniversite->id,
            'agent_scolarite_id' => $otherAgentScolarite->id,
            'doyen_id' => $otherDoyen->id,
        ]);

        $this->actingAs($otherAgentScolarite)
            ->post(route('diplomes.transition', $diplome), ['action' => 'verifier_etablissement'])
            ->assertForbidden();

        $diplome->update(['statut_actuel' => DiplomeStatut::ENVOYE_DOYEN]);
        $this->actingAs($otherDoyen)
            ->post(route('diplomes.transition', $diplome), ['action' => 'signer_doyen'])
            ->assertForbidden();

        $diplome->update(['statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE]);
        $this->actingAs($otherAgentPresidence)
            ->post(route('diplomes.transition', $diplome), ['action' => 'recevoir_presidence'])
            ->assertForbidden();

        $diplome->update(['statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT]);
        $this->actingAs($otherPresident)
            ->post(route('diplomes.transition', $diplome), ['action' => 'signer_president'])
            ->assertForbidden();

        $this->assertSame(0, $diplome->historiqueStatuts()->count());
        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
        ]);
    }

    public function test_president_cannot_transmit_the_same_diplome_twice(): void
    {
        [, $diplome,,, $president] = $this->workflowFixture();
        $diplome->update([
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT,
            'transmis_par_president_at' => null,
        ]);

        $this->actingAs($president)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'transmettre_agent_presidence',
            ])
            ->assertRedirect();

        $transmittedAt = $diplome->fresh()->transmis_par_president_at;
        $this->assertNotNull($transmittedAt);
        $this->assertSame(1, $diplome->historiqueStatuts()->count());

        $this->actingAs($president)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'transmettre_agent_presidence',
            ])
            ->assertStatus(422);

        $this->assertEquals($transmittedAt, $diplome->fresh()->transmis_par_president_at);
        $this->assertSame(1, $diplome->historiqueStatuts()->count());
    }

    public function test_agent_presidence_cannot_send_to_scolarite_before_president_transmission(): void
    {
        [, $diplome,, $agentPresidence] = $this->workflowFixture();
        $diplome->update([
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT,
            'transmis_par_president_at' => null,
        ]);

        $this->actingAs($agentPresidence)
            ->post(route('diplomes.transition', $diplome), [
                'action' => 'envoyer_scolarite',
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT->value,
            'transmis_par_president_at' => null,
        ]);
        $this->assertSame(0, $diplome->historiqueStatuts()->count());
    }

    public function test_diplome_can_follow_the_main_signature_workflow(): void
    {
        [$agentScolarite, $diplome, $doyen, $agentPresidence, $president] = $this->workflowFixture();

        $this->transition($agentScolarite, $diplome, 'verifier_etablissement', DiplomeStatut::VERIFIE_ETABLISSEMENT->value);
        $this->transition($agentScolarite, $diplome, 'transmettre_doyen', DiplomeStatut::ENVOYE_DOYEN->value);
        $this->transition($doyen, $diplome, 'signer_doyen', DiplomeStatut::SIGNE_DOYEN->value);
        $this->transition($doyen, $diplome, 'transmettre_presidence', DiplomeStatut::ENVOYE_PRESIDENCE->value);
        $this->transition($agentPresidence, $diplome, 'recevoir_presidence', DiplomeStatut::RECEPTIONNE_PRESIDENCE->value);
        $this->transition($agentPresidence, $diplome, 'verifier_presidence', DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value);
        $this->transition($president, $diplome, 'signer_president', DiplomeStatut::SIGNE_PRESIDENT->value);
        $this->transition($president, $diplome, 'transmettre_agent_presidence', DiplomeStatut::SIGNE_PRESIDENT->value);

        $this->assertNotNull($diplome->fresh()->transmis_par_president_at);

        $this->transition($agentPresidence, $diplome, 'envoyer_scolarite', DiplomeStatut::ENVOYE_SCOLARITE->value);
        $this->transition($agentScolarite, $diplome, 'rendre_disponible', DiplomeStatut::PRET_RETRAIT->value);
        $this->transition($agentScolarite, $diplome, 'remettre_etudiant', DiplomeStatut::REMIS_ETUDIANT->value);

        $this->assertSame(11, $diplome->historiqueStatuts()->count());
        $this->assertDatabaseHas('historique_statuts', [
            'diplome_id' => $diplome->id,
            'statut' => DiplomeStatut::REMIS_ETUDIANT->value,
            'acteur_id' => $agentScolarite->id,
        ]);
    }

    public function test_student_is_notified_on_user_email_when_diplome_becomes_ready_for_withdrawal(): void
    {
        Mail::fake();
        Queue::fake();

        [$agentScolarite, $diplome] = $this->workflowFixture();
        $diplome->update(['statut_actuel' => DiplomeStatut::ENVOYE_SCOLARITE]);
        $diplome->etudiant->user->update(['email' => 'current-student-account@example.com']);

        $this->actingAs($agentScolarite)
            ->post(route('diplomes.transition', $diplome), ['action' => 'rendre_disponible'])
            ->assertRedirect();

        Queue::assertPushed(CallQueuedListener::class, function (CallQueuedListener $job) use ($diplome) {
            return $job->class === SendDiplomePretRetraitEmail::class
                && $job->data[0] instanceof DiplomePretRetrait
                && $job->data[0]->diplomeId === $diplome->id;
        });
        Queue::assertCount(1);

        Mail::assertNotSent(DiplomePretRetraitMail::class);
    }

    public function test_no_student_notification_is_sent_for_other_transitions(): void
    {
        Mail::fake();
        Queue::fake();

        [, $diplome,, $agentPresidence] = $this->workflowFixture();
        $diplome->update([
            'statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT,
            'transmis_par_president_at' => now(),
        ]);

        $this->actingAs($agentPresidence)
            ->post(route('diplomes.transition', $diplome), ['action' => 'envoyer_scolarite'])
            ->assertRedirect();

        Queue::assertNotPushed(CallQueuedListener::class, function (CallQueuedListener $job) {
            return $job->class === SendDiplomePretRetraitEmail::class;
        });
        Mail::assertNotSent(DiplomePretRetraitMail::class);
    }

    public function test_ready_for_withdrawal_listener_sends_student_email(): void
    {
        Mail::fake();

        [, $diplome] = $this->workflowFixture();
        $diplome->etudiant->user->update(['email' => 'current-student-account@example.com']);

        (new SendDiplomePretRetraitEmail())->handle(new DiplomePretRetrait($diplome->id));

        Mail::assertSent(DiplomePretRetraitMail::class, function (DiplomePretRetraitMail $mail) use ($diplome) {
            return $mail->hasTo('current-student-account@example.com')
                && $mail->diplome->is($diplome);
        });
    }

    public function test_ready_for_withdrawal_listener_skips_students_without_email(): void
    {
        Mail::fake();

        [, $diplome] = $this->workflowFixture();
        $diplome->etudiant->user->update(['email' => '']);

        (new SendDiplomePretRetraitEmail())->handle(new DiplomePretRetrait($diplome->id));

        Mail::assertNotSent(DiplomePretRetraitMail::class);
    }

    public function test_history_page_shows_imported_as_initial_status_when_missing_from_history(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $this->transition($agentScolarite, $diplome, 'verifier_etablissement', DiplomeStatut::VERIFIE_ETABLISSEMENT->value);

        $this->assertDatabaseMissing('historique_statuts', [
            'diplome_id' => $diplome->id,
            'statut' => DiplomeStatut::IMPORTE->value,
        ]);

        $this->actingAs($agentScolarite)
            ->get(route('diplomes.show', $diplome))
            ->assertOk()
            ->assertSee(DiplomeStatut::IMPORTE->value)
            ->assertSee('Import initial du diplôme.')
            ->assertSee(route('role.agent-scolarite.gestion'), false);
    }

    public function test_agent_scolarite_archives_show_remis_a_l_etudiant_diplomes(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();
        $etablissement = $diplome->etablissement;

        $archivedDiplome = Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::REMIS_ETUDIANT->value,
            'numero_diplome' => 'DIP-REMIS-001',
        ]);
        $activeDiplome = Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
            'numero_diplome' => 'DIP-A-REMETTRE-001',
        ]);

        $response = $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_scolarite_archives',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $archivedDiplome->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $activeDiplome->numero_diplome]);

        $this->assertStringContainsString('Remis à l&#039;étudiant', $response->json('data.0.statut_actuel'));
    }

    public function test_doyen_statistics_are_scoped_to_his_etablissement(): void
    {
        $doyen = User::factory()->create(['role' => 'doyen']);
        $otherDoyen = User::factory()->create(['role' => 'doyen']);

        $etablissement = Etablissement::factory()->create(['doyen_id' => $doyen->id]);
        $otherEtablissement = Etablissement::factory()->create(['doyen_id' => $otherDoyen->id]);

        Diplome::factory()->for($etablissement)->create(['statut_actuel' => DiplomeStatut::ENVOYE_DOYEN->value]);
        Diplome::factory()->for($etablissement)->count(2)->create(['statut_actuel' => DiplomeStatut::SIGNE_DOYEN->value]);
        Diplome::factory()->for($etablissement)->create(['statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE->value]);
        Diplome::factory()->for($otherEtablissement)->create(['statut_actuel' => DiplomeStatut::ENVOYE_DOYEN->value]);

        $this->actingAs($doyen)
            ->get(route('role.doyen'))
            ->assertOk()
            ->assertViewHas('statistics', function (array $statistics) {
                $values = collect($statistics)->pluck('value', 'label');

                return $values['Total diplomes'] === 4
                    && $values['Signes par le doyen'] === 2
                    && $values['Transmis presidence'] === 1;
            })
            ->assertViewHas('priorityItems', fn (array $items) => collect($items)->pluck('value', 'label')['A signer'] === 1);
    }

    public function test_president_statistics_cover_all_etablissements_in_his_university(): void
    {
        $president = User::factory()->create(['role' => 'president']);
        $otherPresident = User::factory()->create(['role' => 'president']);

        $universite = Universite::factory()->create(['president_id' => $president->id]);
        $otherUniversite = Universite::factory()->create(['president_id' => $otherPresident->id]);

        $firstEtablissement = Etablissement::factory()->create(['universite_id' => $universite->id]);
        $secondEtablissement = Etablissement::factory()->create(['universite_id' => $universite->id]);
        $otherEtablissement = Etablissement::factory()->create(['universite_id' => $otherUniversite->id]);

        Diplome::factory()->for($firstEtablissement)->count(2)->create(['statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value]);
        Diplome::factory()->for($firstEtablissement)->create(['statut_actuel' => DiplomeStatut::SIGNE_PRESIDENT->value]);
        Diplome::factory()->for($secondEtablissement)->create(['statut_actuel' => DiplomeStatut::RECEPTIONNE_PRESIDENCE->value]);
        Diplome::factory()->for($otherEtablissement)->create(['statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value]);

        $this->actingAs($president)
            ->get(route('role.president'))
            ->assertOk()
            ->assertViewHas('statistics', function (array $statistics) {
                $values = collect($statistics)->pluck('value', 'label');

                return $values['Etablissements'] === 2
                    && $values['Total diplomes'] === 4
                    && $values['A signer'] === 2
                    && $values['Signes president'] === 1;
            })
            ->assertViewHas('etablissementStatistics', function ($statistics) use ($firstEtablissement, $secondEtablissement) {
                $byId = $statistics->keyBy('id');

                return $byId->count() === 2
                    && $byId[$firstEtablissement->id]->total_diplomes === 3
                    && $byId[$firstEtablissement->id]->attente_signature_president_count === 2
                    && $byId[$secondEtablissement->id]->total_diplomes === 1
                    && $byId[$secondEtablissement->id]->transmis_presidence_count === 1;
            });
    }

    public function test_president_statistics_route_is_removed(): void
    {
        $president = User::factory()->create(['role' => 'president']);

        $this->actingAs($president)
            ->get('/espace-president/statistiques')
            ->assertNotFound();
    }

    public function test_student_dashboard_shows_single_diplome_history_directly(): void
    {
        $student = User::factory()->create(['role' => 'etudiant']);
        $etudiant = Etudiant::factory()->for($student, 'user')->create();
        $etablissement = Etablissement::factory()->create();
        $diplome = Diplome::factory()->for($etudiant)->for($etablissement)->create([
            'type_diplome' => 'Master',
            'numero_diplome' => 'DIP-SINGLE',
        ]);

        $this->actingAs($student)
            ->get(route('role.etudiant'))
            ->assertOk()
            ->assertSeeText('Historique du diplôme')
            ->assertSeeText('Master')
            ->assertSeeText('DIP-SINGLE')
            ->assertDontSeeText('Retour')
            ->assertDontSeeText('Prochaine etape')
            ->assertDontSeeText('A traiter en premier')
            ->assertDontSeeText('DataTable')
            ->assertDontSeeText('Trier par')
            ->assertDontSeeText('Afficher _MENU_ lignes')
            ->assertDontSee(route('diplomes.show', $diplome), false);
    }

    public function test_student_dashboard_switches_between_multiple_diplome_histories_inline(): void
    {
        $student = User::factory()->create(['role' => 'etudiant']);
        $etudiant = Etudiant::factory()->for($student, 'user')->create();
        $etablissement = Etablissement::factory()->create();
        $firstDiplome = Diplome::factory()->for($etudiant)->for($etablissement)->create([
            'type_diplome' => 'Licence',
            'numero_diplome' => 'DIP-FIRST',
        ]);
        $secondDiplome = Diplome::factory()->for($etudiant)->for($etablissement)->create([
            'type_diplome' => 'Master',
            'numero_diplome' => 'DIP-SECOND',
        ]);

        $this->actingAs($student)
            ->get(route('role.etudiant'))
            ->assertOk()
            ->assertSee('Licence')
            ->assertSee('Master')
            ->assertSee('Afficher')
            ->assertSee('data-student-diplome-trigger', false)
            ->assertSee('student-diplome-history-'.$firstDiplome->id, false)
            ->assertSee('student-diplome-history-'.$secondDiplome->id, false)
            ->assertSee('DIP-FIRST')
            ->assertSee('DIP-SECOND')
            ->assertDontSee('Retour')
            ->assertDontSee(route('diplomes.show', $firstDiplome), false)
            ->assertDontSee(route('diplomes.show', $secondDiplome), false);
    }

    public function test_dummy_records_seed_multi_student_with_three_diplome_workflows(): void
    {
        $this->seed(DummyRecordsSeeder::class);

        $student = User::where('email', 'etudiant.multi@example.com')->firstOrFail();
        $diplomes = $student->etudiant->diplomes()
            ->with('historiqueStatuts')
            ->get()
            ->keyBy('type_diplome');

        $this->assertCount(3, $diplomes);
        $this->assertSame(DiplomeStatut::REMIS_ETUDIANT, $diplomes['Licence']->statut_actuel);
        $this->assertSame(DiplomeStatut::REMIS_ETUDIANT, $diplomes['Master']->statut_actuel);
        $this->assertSame(DiplomeStatut::VERIFIE_ETABLISSEMENT, $diplomes['Doctorat']->statut_actuel);

        foreach (['Licence', 'Master'] as $typeDiplome) {
            $this->assertSame($this->normalWorkflowStatusValues(), $this->historyStatusValues($diplomes[$typeDiplome]));
            $this->assertNotNull($diplomes[$typeDiplome]->transmis_par_president_at);
        }

        $this->assertSame([
            DiplomeStatut::IMPORTE->value,
            DiplomeStatut::VERIFIE_ETABLISSEMENT->value,
        ], $this->historyStatusValues($diplomes['Doctorat']));
        $this->assertNull($diplomes['Doctorat']->transmis_par_president_at);
    }

    public function test_role_management_pages_are_available(): void
    {
        [$agentScolarite, $diplome, $doyen, $agentPresidence, $president] = $this->workflowFixture();

        $this->actingAs($agentScolarite)
            ->get(route('role.agent-scolarite.gestion'))
            ->assertOk()
            ->assertSeeText('Diplômes actifs')
            ->assertSeeText('Statut')
            ->assertSeeText('Annee')
            ->assertSeeText('Type de diplome')
            ->assertDontSeeText('Trier par');

        $this->actingAs($doyen)
            ->get(route('role.doyen.gestion'))
            ->assertOk()
            ->assertSeeText('Diplômes à signer');

        $this->actingAs($agentPresidence)
            ->get(route('role.agent-presidence.gestion'))
            ->assertOk()
            ->assertSee($diplome->etablissement->nom);

        $this->actingAs($president)
            ->get(route('role.president.gestion'))
            ->assertOk()
            ->assertSee($diplome->etablissement->nom);
    }

    public function test_role_dashboard_routes_reject_other_roles(): void
    {
        [$agentScolarite,, $doyen, $agentPresidence, $president] = $this->workflowFixture();
        $student = User::factory()->create(['role' => 'etudiant']);

        $this->actingAs($student)
            ->get(route('role.agent-scolarite'))
            ->assertForbidden();

        $this->actingAs($agentScolarite)
            ->get(route('role.doyen'))
            ->assertForbidden();

        $this->actingAs($doyen)
            ->get(route('role.agent-presidence'))
            ->assertForbidden();

        $this->actingAs($agentPresidence)
            ->get(route('role.president'))
            ->assertForbidden();

        $this->actingAs($president)
            ->get(route('role.supadmyn'))
            ->assertForbidden();
    }

    public function test_role_dashboards_show_operational_priorities(): void
    {
        [$agentScolarite, $diplome, $doyen, $agentPresidence, $president] = $this->workflowFixture();
        $etablissement = $diplome->etablissement;

        Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
        ]);
        Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::SIGNE_DOYEN->value,
        ]);
        Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
        ]);
        Diplome::factory()->for($diplome->etudiant)->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
        ]);

        $this->actingAs($agentScolarite)
            ->get(route('role.agent-scolarite'))
            ->assertOk()
            ->assertSee('A traiter en premier')
            ->assertSee('A verifier')
            ->assertSee('Prets au retrait')
            ->assertSee(route('role.agent-scolarite.gestion', [
                'statuts' => DiplomeStatut::IMPORTE->value.'|'.DiplomeStatut::CORRIGE->value,
            ]), false)
            ->assertDontSee('Affectations manquantes');

        $this->actingAs($doyen)
            ->get(route('role.doyen'))
            ->assertOk()
            ->assertSee('A traiter en premier')
            ->assertSee('Signes a transmettre')
            ->assertSee(route('role.doyen.gestion', [
                'statut' => DiplomeStatut::SIGNE_DOYEN->value,
            ]), false)
            ->assertDontSee('A envoyer aux etablissements');

        $this->actingAs($agentPresidence)
            ->get(route('role.agent-presidence'))
            ->assertOk()
            ->assertSee('A receptionner')
            ->assertSee('A envoyer aux etablissements')
            ->assertSee(route('role.agent-presidence.gestion', [
                'statut' => DiplomeStatut::SIGNE_PRESIDENT->value,
                'transmis_president' => '1',
            ]));

        $this->actingAs($president)
            ->get(route('role.president'))
            ->assertOk()
            ->assertSee('A signer')
            ->assertSee('Signes a transmettre')
            ->assertSee(route('role.president.gestion', [
                'statut' => DiplomeStatut::SIGNE_PRESIDENT->value,
                'transmis_president' => '0',
            ]))
            ->assertDontSee('Etablissement le plus charge');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $this->actingAs($supadmyn)
            ->get(route('role.supadmyn'))
            ->assertOk()
            ->assertSee('Affectations manquantes')
            ->assertSee(route('admin.users.index', ['assignment_missing' => '1']))
            ->assertSee('Accès directs');
    }

    public function test_priority_filters_are_applied_on_management_tables(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $diplome->update([
            'statut_actuel' => DiplomeStatut::CORRIGE->value,
            'numero_diplome' => 'DIP-PRIORITY-YES',
        ]);

        Diplome::factory()
            ->for($diplome->etudiant)
            ->for($diplome->etablissement)
            ->create([
                'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
                'numero_diplome' => 'DIP-PRIORITY-NO',
            ]);

        $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_scolarite',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'statuts' => DiplomeStatut::IMPORTE->value.'|'.DiplomeStatut::CORRIGE->value,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['numero_diplome' => 'DIP-PRIORITY-YES'])
            ->assertJsonMissing(['numero_diplome' => 'DIP-PRIORITY-NO']);
    }

    public function test_etablissement_choice_pages_preserve_priority_filters(): void
    {
        [, $diplome,, $agentPresidence, $president] = $this->workflowFixture();

        $this->actingAs($agentPresidence)
            ->get(route('role.agent-presidence.gestion', [
                'statut' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
            ]))
            ->assertOk()
            ->assertSee(route('role.agent-presidence.gestion.etablissement', [
                'etablissement' => $diplome->etablissement,
                'statut' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
            ]), false);

        $this->actingAs($president)
            ->get(route('role.president.gestion', [
                'statut' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
            ]))
            ->assertOk()
            ->assertSee(route('role.president.gestion.etablissement', [
                'etablissement' => $diplome->etablissement,
                'statut' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
            ]), false);
    }

    public function test_diplome_datatable_filters_by_status_year_and_type(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $diplome->update([
            'statut_actuel' => DiplomeStatut::CORRIGE->value,
            'annee_obtention' => 2024,
            'type_diplome' => 'Master',
            'numero_diplome' => 'DIP-FILTER-YES',
        ]);

        Diplome::factory()
            ->for($diplome->etudiant)
            ->for($diplome->etablissement)
            ->create([
                'statut_actuel' => DiplomeStatut::IMPORTE->value,
                'annee_obtention' => 2023,
                'type_diplome' => 'Licence',
                'numero_diplome' => 'DIP-FILTER-NO',
            ]);

        $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_scolarite',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'statut' => DiplomeStatut::CORRIGE->value,
                'annee' => 2024,
                'type_diplome' => 'Master',
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['numero_diplome' => 'DIP-FILTER-YES'])
            ->assertJsonMissing(['numero_diplome' => 'DIP-FILTER-NO']);
    }

    public function test_agent_scolarite_actions_distinguish_student_details_and_diplome_history(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $response = $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_scolarite',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk();

        $actions = $response->json('data.0.actions');

        $this->assertStringContainsString('Détails', $actions);
        $this->assertStringContainsString(route('diplomes.etudiant.show', $diplome), $actions);
        $this->assertStringContainsString('Historique', $actions);
        $this->assertStringContainsString(route('diplomes.show', $diplome), $actions);
        $this->assertStringContainsString('js-datatable-transition-form', $actions);
    }

    public function test_diplome_datatable_student_column_uses_current_student_name(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();

        $diplome->update(['identite_etudiant' => 'Ancien Nom']);
        $diplome->etudiant->user->update([
            'firstname' => 'Nouveau',
            'name' => 'Nom',
        ]);

        $response = $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_scolarite',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk();

        $studentCell = $response->json('data.0.etudiant_display');

        $this->assertStringContainsString('Nouveau Nom', $studentCell);
        $this->assertStringNotContainsString('Ancien Nom', $studentCell);
    }

    public function test_agent_scolarite_can_view_student_details_from_a_diplome(): void
    {
        [$agentScolarite, $diplome] = $this->workflowFixture();
        $diplome->etudiant->user->update([
            'firstname' => 'Sara',
            'name' => 'Amrani',
        ]);
        $diplome->etudiant->update([
            'code_apogee' => 'APO-STUDENT-01',
            'filiere' => 'Genie logiciel',
        ]);

        $this->actingAs($agentScolarite)
            ->get(route('diplomes.etudiant.show', $diplome))
            ->assertOk()
            ->assertSee("Details de l'etudiant", false)
            ->assertSee('Sara Amrani')
            ->assertSee('APO-STUDENT-01')
            ->assertSee('Genie logiciel')
            ->assertSee('Historique')
            ->assertSee(route('diplomes.show', $diplome), false)
            ->assertSee(route('role.agent-scolarite.gestion'), false);
    }

    public function test_multi_etablissement_management_is_scoped_to_user_university(): void
    {
        [$agentScolarite, $diplome, $doyen, $agentPresidence, $president] = $this->workflowFixture();
        $otherUniversite = Universite::factory()->create();
        $otherEtablissement = Etablissement::factory()->create(['universite_id' => $otherUniversite->id]);

        $this->actingAs($agentPresidence)
            ->get(route('role.agent-presidence.gestion.etablissement', $diplome->etablissement))
            ->assertOk();

        $this->actingAs($agentPresidence)
            ->get(route('role.agent-presidence.gestion.etablissement', $otherEtablissement))
            ->assertForbidden();

        $this->actingAs($president)
            ->get(route('role.president.gestion.etablissement', $diplome->etablissement))
            ->assertOk();

        $this->actingAs($president)
            ->get(route('role.president.gestion.etablissement', $otherEtablissement))
            ->assertForbidden();
    }

    public function test_diplome_detail_pages_reject_users_outside_their_scope(): void
    {
        [, $diplome] = $this->workflowFixture();
        $otherAgentScolarite = User::factory()->create(['role' => 'agent_scolarite']);
        $otherDoyen = User::factory()->create(['role' => 'doyen']);
        $otherAgentPresidence = User::factory()->create(['role' => 'agent_presidence']);
        $otherPresident = User::factory()->create(['role' => 'president']);
        $otherStudent = User::factory()->create(['role' => 'etudiant']);
        $otherEtudiant = Etudiant::factory()->for($otherStudent, 'user')->create();
        $otherUniversite = Universite::factory()->create([
            'agent_presidence_id' => $otherAgentPresidence->id,
            'president_id' => $otherPresident->id,
        ]);
        Etablissement::factory()->create([
            'universite_id' => $otherUniversite->id,
            'agent_scolarite_id' => $otherAgentScolarite->id,
            'doyen_id' => $otherDoyen->id,
        ]);
        Diplome::factory()->for($otherEtudiant)->for($diplome->etablissement)->create();

        foreach ([$otherAgentScolarite, $otherDoyen, $otherAgentPresidence, $otherPresident, $otherStudent] as $user) {
            $this->actingAs($user)
                ->get(route('diplomes.show', $diplome))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('diplomes.etudiant.show', $diplome))
                ->assertForbidden();
        }
    }

    public function test_presidence_datatables_reject_etablissement_filters_outside_university(): void
    {
        [, $diplome,, $agentPresidence, $president] = $this->workflowFixture();
        $diplome->update(['statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE]);

        $otherEtablissement = Etablissement::factory()->for(Universite::factory()->create())->create();

        $this->actingAs($agentPresidence)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_presidence',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'etablissement_id' => $otherEtablissement->id,
            ]))
            ->assertForbidden();

        $this->actingAs($president)
            ->getJson(route('diplomes.datatable', [
                'context' => 'president',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'etablissement_id' => $otherEtablissement->id,
            ]))
            ->assertForbidden();

        $this->actingAs($agentPresidence)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_presidence',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $diplome->numero_diplome]);
    }

    public function test_presidence_datatables_do_not_leak_diplomes_from_other_universities(): void
    {
        [, $diplome,, $agentPresidence, $president] = $this->workflowFixture();
        $otherUniversite = Universite::factory()->create();
        $otherEtablissement = Etablissement::factory()->create(['universite_id' => $otherUniversite->id]);
        $otherDiplome = Diplome::factory()->for($otherEtablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
            'numero_diplome' => 'DIP-OTHER-UNIVERSITY',
        ]);
        $diplome->update([
            'statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE,
            'numero_diplome' => 'DIP-SAME-UNIVERSITY',
        ]);

        $this->actingAs($agentPresidence)
            ->getJson(route('diplomes.datatable', [
                'context' => 'agent_presidence',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => 'DIP-SAME-UNIVERSITY'])
            ->assertJsonMissing(['numero_diplome' => $otherDiplome->numero_diplome]);

        $diplome->update(['statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT]);
        $otherDiplome->update(['statut_actuel' => DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT]);

        $this->actingAs($president)
            ->getJson(route('diplomes.datatable', [
                'context' => 'president',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => 'DIP-SAME-UNIVERSITY'])
            ->assertJsonMissing(['numero_diplome' => $otherDiplome->numero_diplome]);
    }

    public function test_doyen_datatable_returns_scoped_diplomes(): void
    {
        $doyen = User::factory()->create(['role' => 'doyen']);
        $otherDoyen = User::factory()->create(['role' => 'doyen']);

        $etablissement = Etablissement::factory()->create(['doyen_id' => $doyen->id]);
        $otherEtablissement = Etablissement::factory()->create(['doyen_id' => $otherDoyen->id]);

        $diplome = Diplome::factory()->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_DOYEN->value,
            'numero_diplome' => 'DIP-SCOPED-001',
        ]);

        Diplome::factory()->for($otherEtablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_DOYEN->value,
            'numero_diplome' => 'DIP-OTHER-001',
        ]);

        $this->actingAs($doyen)
            ->getJson(route('diplomes.datatable', [
                'context' => 'doyen',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['numero_diplome' => $diplome->numero_diplome]);
    }

    public function test_doyen_transmitted_diplomes_are_only_visible_when_filtered(): void
    {
        $doyen = User::factory()->create(['role' => 'doyen']);
        $etablissement = Etablissement::factory()->create(['doyen_id' => $doyen->id]);

        $aSigner = Diplome::factory()->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_DOYEN->value,
            'numero_diplome' => 'DIP-DOYEN-A-SIGNER',
        ]);
        $transmis = Diplome::factory()->for($etablissement)->create([
            'statut_actuel' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
            'numero_diplome' => 'DIP-DOYEN-TRANSMIS',
        ]);

        $this->actingAs($doyen)
            ->getJson(route('diplomes.datatable', [
                'context' => 'doyen',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['numero_diplome' => $aSigner->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $transmis->numero_diplome]);

        $this->actingAs($doyen)
            ->getJson(route('diplomes.datatable', [
                'context' => 'doyen',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'statut' => DiplomeStatut::ENVOYE_PRESIDENCE->value,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['numero_diplome' => $transmis->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $aSigner->numero_diplome]);
    }

    public function test_supadmyn_can_access_global_diplome_list(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->get(route('admin.diplomes.index'))
            ->assertOk()
            ->assertSeeText('Tous les diplômes')
            ->assertSeeText('Liste globale des diplômes')
            ->assertSeeText('Recherche avancee')
            ->assertSeeText('Statut')
            ->assertSeeText('Etablissement')
            ->assertSeeText('Annee')
            ->assertSeeText('Type de diplome')
            ->assertSeeText('Mention')
            ->assertSeeText('Specialite')
            ->assertSeeText('Numero diplome')
            ->assertDontSeeText('Mot-cle global')
            ->assertDontSeeText('Universite')
            ->assertDontSeeText('Code verification')
            ->assertDontSeeText('Sans historique')
            ->assertDontSeeText('Delivrance de')
            ->assertDontSeeText('Creation de')
            ->assertDontSeeText('Mise a jour de')
            ->assertDontSeeText('Trier par');
    }

    public function test_supadmyn_diplome_datatable_returns_all_diplomes_with_read_only_actions(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $firstUniversite = Universite::factory()->create();
        $secondUniversite = Universite::factory()->create();
        $firstEtablissement = Etablissement::factory()->create(['universite_id' => $firstUniversite->id]);
        $secondEtablissement = Etablissement::factory()->create(['universite_id' => $secondUniversite->id]);

        $firstDiplome = Diplome::factory()->for($firstEtablissement)->create([
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
            'numero_diplome' => 'DIP-SUPADMYN-001',
        ]);
        $secondDiplome = Diplome::factory()->for($secondEtablissement)->create([
            'statut_actuel' => DiplomeStatut::REMIS_ETUDIANT->value,
            'numero_diplome' => 'DIP-SUPADMYN-002',
        ]);

        $response = $this->actingAs($supadmyn)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonFragment(['numero_diplome' => $firstDiplome->numero_diplome])
            ->assertJsonFragment(['numero_diplome' => $secondDiplome->numero_diplome]);

        $actions = collect($response->json('data'))->pluck('actions')->implode(' ');

        $this->assertStringContainsString('Détails', $actions);
        $this->assertStringContainsString(route('diplomes.etudiant.show', $firstDiplome), $actions);
        $this->assertStringContainsString('Historique', $actions);
        $this->assertStringContainsString(route('diplomes.show', $firstDiplome), $actions);
        $this->assertStringNotContainsString('js-datatable-transition-form', $actions);
    }

    public function test_supadmyn_can_filter_diplomes_by_remaining_advanced_fields(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $target = Diplome::factory()->for(Etudiant::factory()->create())->for(Etablissement::factory()->create())->create([
            'numero_diplome' => 'DIP-ADVANCED-YES',
            'statut_actuel' => DiplomeStatut::PRET_RETRAIT->value,
            'type_diplome' => 'Master',
            'mention' => 'Tres bien',
            'moyenne_generale' => 16,
            'specialite' => 'Genie logiciel avance',
        ]);
        $other = Diplome::factory()->for(Etudiant::factory()->create())->for(Etablissement::factory()->create())->create([
            'numero_diplome' => 'DIP-ADVANCED-NO',
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
            'type_diplome' => 'Licence',
            'mention' => 'Passable',
            'moyenne_generale' => 10,
            'specialite' => 'Gestion',
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'statut' => DiplomeStatut::PRET_RETRAIT->value,
                'type_diplome' => 'Master',
                'mention' => 'Tres bien',
            'moyenne_generale' => 16,
                'specialite' => 'logiciel avance',
                'numero_diplome' => 'ADVANCED-YES',
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $target->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $other->numero_diplome]);
    }

    public function test_supadmyn_can_filter_diplomes_by_etablissement(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $universite = Universite::factory()->create();
        $etablissement = Etablissement::factory()->for($universite)->create();
        $target = Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'numero_diplome' => 'DIP-STRUCTURE-YES',
        ]);
        $other = Diplome::factory()->for(Etudiant::factory()->create())->for(Etablissement::factory()->create())->create([
            'numero_diplome' => 'DIP-STRUCTURE-NO',
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'etablissement_id' => $etablissement->id,
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $target->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $other->numero_diplome]);
    }

    public function test_supadmyn_can_filter_diplomes_by_remaining_audit_fields(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $etablissement = Etablissement::factory()->create();
        $target = Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'numero_diplome' => 'DIP-AUDIT-YES',
            'statut_actuel' => DiplomeStatut::RENVOYE_CORRECTION->value,
            'updated_at' => now()->subDays(20),
            'transmis_par_president_at' => now(),
        ]);
        $other = Diplome::factory()->for(Etudiant::factory()->create())->for($etablissement)->create([
            'numero_diplome' => 'DIP-AUDIT-NO',
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
            'updated_at' => now(),
            'transmis_par_president_at' => null,
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'late_correction' => '1',
                'transmis_president' => '1',
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $target->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $other->numero_diplome]);
    }

    public function test_supadmyn_diplome_datatable_context_is_forbidden_to_other_roles(): void
    {
        $agentScolarite = User::factory()->create(['role' => 'agent_scolarite']);

        $this->actingAs($agentScolarite)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertForbidden();
    }

    public function test_supadmyn_diplome_detail_pages_return_to_global_list(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $diplome = Diplome::factory()
            ->for(Etudiant::factory()->create())
            ->for(Etablissement::factory()->create())
            ->create();

        $this->actingAs($supadmyn)
            ->get(route('diplomes.show', $diplome))
            ->assertOk()
            ->assertSee(route('admin.diplomes.index'), false);

        $this->actingAs($supadmyn)
            ->get(route('diplomes.etudiant.show', $diplome))
            ->assertOk()
            ->assertSee(route('admin.diplomes.index'), false);
    }

    public function test_supadmyn_users_datatable_returns_users(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $managedUser = User::factory()->create([
            'firstname' => 'Managed',
            'name' => 'Account',
            'role' => 'agent_scolarite',
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('admin.users.datatable', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonFragment(['email' => $managedUser->email])
            ->assertJsonFragment(['recordsTotal' => 2]);
    }

    public function test_supadmyn_users_page_has_filters_without_sort_toolbar(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Role')
            ->assertSee('Statut du compte')
            ->assertSee('Filiere')
            ->assertDontSee('Trier par');
    }

    public function test_supadmyn_users_datatable_filters_students_by_role_status_and_filiere(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $activeStudent = User::factory()->create([
            'firstname' => 'Filtered',
            'name' => 'Student',
            'role' => 'etudiant',
            'statut_compte' => true,
        ]);
        Etudiant::factory()->for($activeStudent, 'user')->create([
            'filiere' => 'Genie logiciel',
        ]);

        $inactiveStudent = User::factory()->create([
            'firstname' => 'Inactive',
            'name' => 'Student',
            'role' => 'etudiant',
            'statut_compte' => false,
        ]);
        Etudiant::factory()->for($inactiveStudent, 'user')->create([
            'filiere' => 'Genie logiciel',
        ]);

        User::factory()->create([
            'firstname' => 'Other',
            'name' => 'Role',
            'role' => 'agent_scolarite',
            'statut_compte' => true,
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('admin.users.datatable', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'role' => 'etudiant',
                'statut_compte' => '1',
                'filiere' => 'Genie logiciel',
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['email' => $activeStudent->email])
            ->assertJsonMissing(['email' => $inactiveStudent->email]);
    }

    public function test_supadmyn_priority_filters_target_related_records(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $missingAssignment = User::factory()->create(['role' => 'doyen']);
        $assignedDoyen = User::factory()->create(['role' => 'doyen']);
        Etablissement::factory()->create(['doyen_id' => $assignedDoyen->id]);

        $this->actingAs($supadmyn)
            ->getJson(route('admin.users.datatable', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'assignment_missing' => '1',
            ]))
            ->assertOk()
            ->assertJsonFragment(['email' => $missingAssignment->email])
            ->assertJsonMissing(['email' => $assignedDoyen->email]);

        $diplomeWithoutHistory = Diplome::factory()
            ->for(Etudiant::factory()->create())
            ->for(Etablissement::factory()->create())
            ->create(['numero_diplome' => 'DIP-NO-HISTORY']);
        $diplomeWithHistory = Diplome::factory()
            ->for(Etudiant::factory()->create())
            ->for(Etablissement::factory()->create())
            ->create(['numero_diplome' => 'DIP-HISTORY']);
        $diplomeWithHistory->historiqueStatuts()->create([
            'date' => now(),
            'statut' => $diplomeWithHistory->statut_actuel,
            'acteur_id' => $supadmyn->id,
        ]);

        $this->actingAs($supadmyn)
            ->getJson(route('diplomes.datatable', [
                'context' => 'supadmyn',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'without_history' => '1',
            ]))
            ->assertOk()
            ->assertJsonFragment(['numero_diplome' => $diplomeWithoutHistory->numero_diplome])
            ->assertJsonMissing(['numero_diplome' => $diplomeWithHistory->numero_diplome]);
    }

    private function workflowFixture(): array
    {
        $president = User::factory()->create(['role' => 'president']);
        $agentPresidence = User::factory()->create(['role' => 'agent_presidence']);
        $doyen = User::factory()->create(['role' => 'doyen']);
        $agentScolarite = User::factory()->create(['role' => 'agent_scolarite']);

        $universite = Universite::factory()->create([
            'president_id' => $president->id,
            'agent_presidence_id' => $agentPresidence->id,
        ]);

        $etablissement = Etablissement::factory()->create([
            'universite_id' => $universite->id,
            'doyen_id' => $doyen->id,
            'agent_scolarite_id' => $agentScolarite->id,
        ]);

        $diplome = Diplome::factory()
            ->for(Etudiant::factory()->create())
            ->for($etablissement)
            ->create();

        return [$agentScolarite, $diplome, $doyen, $agentPresidence, $president];
    }

    private function transition(User $user, Diplome $diplome, string $action, string $expectedStatus): void
    {
        $this->actingAs($user)
            ->post(route('diplomes.transition', $diplome), ['action' => $action])
            ->assertRedirect();

        $this->assertDatabaseHas('diplomes', [
            'id' => $diplome->id,
            'statut_actuel' => $expectedStatus,
        ]);
    }

    private function historyStatusValues(Diplome $diplome): array
    {
        return $diplome->historiqueStatuts
            ->sortBy('date')
            ->pluck('statut')
            ->map(fn (DiplomeStatut|string $statut) => $statut instanceof DiplomeStatut ? $statut->value : $statut)
            ->values()
            ->all();
    }

    private function normalWorkflowStatusValues(): array
    {
        return [
            DiplomeStatut::IMPORTE->value,
            DiplomeStatut::VERIFIE_ETABLISSEMENT->value,
            DiplomeStatut::ENVOYE_DOYEN->value,
            DiplomeStatut::SIGNE_DOYEN->value,
            DiplomeStatut::ENVOYE_PRESIDENCE->value,
            DiplomeStatut::RECEPTIONNE_PRESIDENCE->value,
            DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT->value,
            DiplomeStatut::SIGNE_PRESIDENT->value,
            DiplomeStatut::SIGNE_PRESIDENT->value,
            DiplomeStatut::ENVOYE_SCOLARITE->value,
            DiplomeStatut::PRET_RETRAIT->value,
            DiplomeStatut::REMIS_ETUDIANT->value,
        ];
    }
}
