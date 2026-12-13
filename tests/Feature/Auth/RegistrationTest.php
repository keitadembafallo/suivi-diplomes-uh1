<?php

namespace Tests\Feature\Auth;

use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_route_is_disabled(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(404);
    }

    public function test_supadmyn_can_create_users(): void
    {
        $supadmyn = User::factory()->create([
            'role' => 'supadmyn',
        ]);
        $etablissement = Etablissement::factory()->create();

        $response = $this->actingAs($supadmyn)->post('/admin/users', [
            'name' => 'Scolarite',
            'firstname' => 'Agent',
            'num_telephone' => '0600000000',
            'email' => 'agent@example.com',
            'role' => 'agent_scolarite',
            'etablissement_id' => $etablissement->id,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Scolarite',
            'firstname' => 'Agent',
            'email' => 'agent@example.com',
            'role' => 'agent_scolarite',
        ]);

        $createdUser = User::where('email', 'agent@example.com')->firstOrFail();

        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_non_supadmyn_can_not_access_user_creation(): void
    {
        $user = User::factory()->create([
            'role' => 'etudiant',
        ]);

        $this->actingAs($user)
            ->get('/admin/users/create')
            ->assertForbidden();
    }

    public function test_supadmyn_can_complete_student_profile(): void
    {
        $supadmyn = User::factory()->create([
            'role' => 'supadmyn',
        ]);

        $student = User::factory()->create([
            'role' => 'etudiant',
        ]);

        $response = $this->actingAs($supadmyn)->put(route('admin.users.profile.update', $student), [
            'CNE' => 'CNE123456',
            'CIN' => 'AB123456',
            'sexe' => 'Masculin',
            'situation_familiale' => 'Celibataire',
            'code_apogee' => 'APO123456',
            'date_naissance' => '2000-01-15',
            'pays_naissance' => 'Maroc',
            'nationalite' => 'Malienne',
            'adresse' => 'Adresse de test',
            'filiere' => 'Informatique',
            'photo' => null,
            'date_inscription' => '2024-09-01',
            'niveau_etude_actuel' => 'Licence 3',
        ]);

        $response->assertRedirect(route('admin.users.profile.edit', $student));

        $this->assertDatabaseHas('etudiants', [
            'user_id' => $student->id,
            'CNE' => 'CNE123456',
            'CIN' => 'AB123456',
            'code_apogee' => 'APO123456',
            'filiere' => 'Informatique',
        ]);
    }
}
