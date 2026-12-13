<?php

namespace Tests\Feature\Admin;

use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_agent_scolarite_to_president_clears_etablissement_and_assigns_universite(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $managedUser = User::factory()->create(['role' => 'agent_scolarite']);
        $etablissement = Etablissement::factory()->create(['agent_scolarite_id' => $managedUser->id]);
        $universite = Universite::factory()->create();

        $this->actingAs($supadmyn)
            ->put(route('admin.users.update', $managedUser), $this->accountPayload($managedUser, [
                'role' => 'president',
                'universite_id' => $universite->id,
            ]))
            ->assertRedirect(route('admin.users.edit', $managedUser));

        $this->assertDatabaseHas('users', [
            'id' => $managedUser->id,
            'role' => 'president',
        ]);
        $this->assertDatabaseHas('etablissements', [
            'id' => $etablissement->id,
            'agent_scolarite_id' => null,
        ]);
        $this->assertDatabaseHas('universites', [
            'id' => $universite->id,
            'president_id' => $managedUser->id,
        ]);
    }

    public function test_changing_student_to_doyen_deletes_student_profile_and_assigns_etablissement(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $managedUser = User::factory()->create(['role' => 'etudiant']);
        $etudiant = Etudiant::factory()->for($managedUser, 'user')->create();
        $etablissement = Etablissement::factory()->create();

        $this->actingAs($supadmyn)
            ->put(route('admin.users.update', $managedUser), $this->accountPayload($managedUser, [
                'role' => 'doyen',
                'etablissement_id' => $etablissement->id,
            ]))
            ->assertRedirect(route('admin.users.edit', $managedUser));

        $this->assertDatabaseHas('users', [
            'id' => $managedUser->id,
            'role' => 'doyen',
        ]);
        $this->assertDatabaseMissing('etudiants', ['id' => $etudiant->id]);
        $this->assertDatabaseHas('etablissements', [
            'id' => $etablissement->id,
            'doyen_id' => $managedUser->id,
        ]);
    }

    public function test_changing_president_to_agent_presidence_clears_president_and_assigns_agent_presidence(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $managedUser = User::factory()->create(['role' => 'president']);
        $oldUniversite = Universite::factory()->create(['president_id' => $managedUser->id]);
        $newUniversite = Universite::factory()->create();

        $this->actingAs($supadmyn)
            ->put(route('admin.users.update', $managedUser), $this->accountPayload($managedUser, [
                'role' => 'agent_presidence',
                'universite_id' => $newUniversite->id,
            ]))
            ->assertRedirect(route('admin.users.edit', $managedUser));

        $this->assertDatabaseHas('users', [
            'id' => $managedUser->id,
            'role' => 'agent_presidence',
        ]);
        $this->assertDatabaseHas('universites', [
            'id' => $oldUniversite->id,
            'president_id' => null,
        ]);
        $this->assertDatabaseHas('universites', [
            'id' => $newUniversite->id,
            'agent_presidence_id' => $managedUser->id,
        ]);
    }

    public function test_supadmyn_role_can_be_preserved_without_role_assignment_data(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $managedSupadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->put(route('admin.users.update', $managedSupadmyn), $this->accountPayload($managedSupadmyn, [
                'role' => 'supadmyn',
                'firstname' => 'Updated',
            ]))
            ->assertRedirect(route('admin.users.edit', $managedSupadmyn));

        $this->assertDatabaseHas('users', [
            'id' => $managedSupadmyn->id,
            'role' => 'supadmyn',
            'firstname' => 'Updated',
        ]);
    }

    public function test_deleting_student_removes_student_profile(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $student = User::factory()->create(['role' => 'etudiant']);
        $etudiant = Etudiant::factory()->for($student, 'user')->create();

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $student))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseMissing('etudiants', ['id' => $etudiant->id]);
    }

    public function test_deleting_etablissement_assigned_user_clears_assignment_column(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $doyen = User::factory()->create(['role' => 'doyen']);
        $agentScolarite = User::factory()->create(['role' => 'agent_scolarite']);
        $doyenEtablissement = Etablissement::factory()->create(['doyen_id' => $doyen->id]);
        $scolariteEtablissement = Etablissement::factory()->create(['agent_scolarite_id' => $agentScolarite->id]);

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $doyen))
            ->assertRedirect(route('admin.users.index'));

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $agentScolarite))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('etablissements', [
            'id' => $doyenEtablissement->id,
            'doyen_id' => null,
        ]);
        $this->assertDatabaseHas('etablissements', [
            'id' => $scolariteEtablissement->id,
            'agent_scolarite_id' => null,
        ]);
    }

    public function test_deleting_university_assigned_user_clears_assignment_column(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $president = User::factory()->create(['role' => 'president']);
        $agentPresidence = User::factory()->create(['role' => 'agent_presidence']);
        $presidentUniversite = Universite::factory()->create(['president_id' => $president->id]);
        $agentUniversite = Universite::factory()->create(['agent_presidence_id' => $agentPresidence->id]);

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $president))
            ->assertRedirect(route('admin.users.index'));

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $agentPresidence))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('universites', [
            'id' => $presidentUniversite->id,
            'president_id' => null,
        ]);
        $this->assertDatabaseHas('universites', [
            'id' => $agentUniversite->id,
            'agent_presidence_id' => null,
        ]);
    }

    public function test_admin_user_cannot_delete_own_account(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->delete(route('admin.users.destroy', $supadmyn))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $supadmyn->id]);
    }

    private function accountPayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'firstname' => $user->firstname,
            'num_telephone' => $user->num_telephone,
            'email' => $user->email,
            'role' => $user->role,
        ], $overrides);
    }
}
