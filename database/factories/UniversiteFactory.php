<?php

namespace Database\Factories;

use App\Models\Universite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Universite>
 */
class UniversiteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => 'Universite '.$this->faker->unique()->city(),
            'abreviation' => $this->faker->unique()->lexify('U???'),
            'email' => $this->faker->unique()->companyEmail(),
            'adresse' => $this->faker->address(),
            'president_id' => null,
            'agent_presidence_id' => null,
        ];
    }

    public function withPresident(): static
    {
        return $this->state(fn (array $attributes) => [
            'president_id' => User::factory()->state(['role' => 'president']),
        ]);
    }

    public function withAgentPresidence(): static
    {
        return $this->state(fn (array $attributes) => [
            'agent_presidence_id' => User::factory()->state(['role' => 'agent_presidence']),
        ]);
    }
}
