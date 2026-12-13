<?php

namespace Database\Factories;

use App\Models\Etablissement;
use App\Models\Universite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Etablissement>
 */
class EtablissementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => $this->faker->randomElement(['Faculte', 'Ecole', 'Institut']).' '.$this->faker->unique()->city(),
            'abreviation' => $this->faker->unique()->lexify('E???'),
            'email' => $this->faker->unique()->companyEmail(),
            'adresse' => $this->faker->address(),
            'universite_id' => null,
            'doyen_id' => null,
            'agent_scolarite_id' => null,
            'type_etablissement' => $this->faker->randomElement(['Faculte', 'Ecole', 'Institut']),
            'site_web' => $this->faker->optional()->url(),
            'telephone' => $this->faker->optional()->phoneNumber(),
        ];
    }

    public function withDoyen(): static
    {
        return $this->state(fn (array $attributes) => [
            'doyen_id' => User::factory()->state(['role' => 'doyen']),
        ]);
    }

    public function withUniversite(): static
    {
        return $this->state(fn (array $attributes) => [
            'universite_id' => Universite::factory(),
        ]);
    }

    public function withAgentScolarite(): static
    {
        return $this->state(fn (array $attributes) => [
            'agent_scolarite_id' => User::factory()->state(['role' => 'agent_scolarite']),
        ]);
    }
}
