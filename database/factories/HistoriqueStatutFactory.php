<?php

namespace Database\Factories;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\HistoriqueStatut;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HistoriqueStatut>
 */
class HistoriqueStatutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'diplome_id' => Diplome::factory(),
            'date' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'statut' => DiplomeStatut::IMPORTE,
            'acteur_id' => User::factory()->state(['role' => 'agent_scolarite']),
            'motif_rejet' => null,
            'commentaires' => $this->faker->optional()->sentence(),
            'documents_associes' => null,
        ];
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => DiplomeStatut::RENVOYE_CORRECTION,
            'motif_rejet' => $this->faker->sentence(),
        ]);
    }

    public function withDocuments(): static
    {
        return $this->state(fn (array $attributes) => [
            'documents_associes' => [
                'documents/'.$this->faker->uuid().'.pdf',
            ],
        ]);
    }
}
