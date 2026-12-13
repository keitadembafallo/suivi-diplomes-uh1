<?php

namespace Database\Factories;

use App\Enums\DiplomeStatut;
use App\Models\Diplome;
use App\Models\Etudiant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Diplome>
 */
class DiplomeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $moyenneGenerale = $this->faker->randomFloat(2, 10, 20);

        return [
            'code_apogee' => $this->faker->unique()->bothify('APO######'),
            'identite_etudiant' => $this->faker->name(),
            'etudiant_id' => Etudiant::factory(),
            'etablissement_id' => $this->faker->numberBetween(1, 3),
            'mention' => Diplome::mentionFromMoyenne($moyenneGenerale),
            'moyenne_generale' => $moyenneGenerale,
            'statut_actuel' => DiplomeStatut::IMPORTE,
            'lieu_retrait' => $this->faker->optional()->city(),
            'type_diplome' => $this->faker->randomElement(['Licence', 'Master', 'Doctorat']),
            'annee_obtention' => $this->faker->numberBetween(2018, (int) date('Y')),
            'specialite' => $this->faker->optional()->randomElement(['Genie logiciel', 'Gestion', 'Droit public', 'Analyse des donnees']),
            'numero_diplome' => $this->faker->unique()->bothify('DIP-####-????'),
            'date_delivrance' => $this->faker->optional()->dateTimeBetween('-3 years', 'now')?->format('Y-m-d'),
            'code_verification' => $this->faker->unique()->bothify('VERIF-########'),
            'transmis_par_president_at' => null,
        ];
    }
}
