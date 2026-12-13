<?php

namespace Database\Factories;

use App\Models\Etudiant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Etudiant>
 */
class EtudiantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'etudiant']),
            'CNE' => $this->faker->unique()->bothify('CNE######'),
            'CIN' => $this->faker->unique()->bothify('??######'),
            'sexe' => $this->faker->randomElement(['Masculin', 'Feminin']),
            'situation_familiale' => $this->faker->optional()->randomElement(['Celibataire', 'Marie', 'Divorce']),
            'code_apogee' => $this->faker->unique()->bothify('APO######'),
            'date_naissance' => $this->faker->dateTimeBetween('-30 years', '-18 years')->format('Y-m-d'),
            'pays_naissance' => $this->faker->country(),
            'nationalite' => $this->faker->country(),
            'adresse' => $this->faker->address(),
            'filiere' => $this->faker->randomElement(['Informatique', 'Droit', 'Economie', 'Mathematiques', 'Physique']),
            'photo' => null,
            'date_inscription' => $this->faker->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'niveau_etude_actuel' => $this->faker->randomElement(['Licence 1', 'Licence 2', 'Licence 3', 'Master 1', 'Master 2', 'Doctorat']),
        ];
    }
}
