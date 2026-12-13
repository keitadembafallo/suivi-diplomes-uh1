<?php

namespace App\Models;

use App\Enums\DiplomeStatut;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code_apogee',
    'identite_etudiant',
    'etudiant_id',
    'etablissement_id',
    'mention',
    'moyenne_generale',
    'statut_actuel',
    'lieu_retrait',
    'type_diplome',
    'annee_obtention',
    'specialite',
    'numero_diplome',
    'date_delivrance',
    'code_verification',
    'transmis_par_president_at',
])]
class Diplome extends Model
{
    use HasFactory;

    public static function mentionFromMoyenne(float|int|string|null $moyenne): ?string
    {
        if ($moyenne === null || $moyenne === '') {
            return null;
        }

        $moyenne = (float) $moyenne;

        return match (true) {
            $moyenne >= 10 && $moyenne < 12 => 'Passable',
            $moyenne >= 12 && $moyenne < 14 => 'Assez bien',
            $moyenne >= 14 && $moyenne < 16 => 'Bien',
            $moyenne >= 16 && $moyenne <= 20 => 'Tres bien',
            default => null,
        };
    }

    protected static function booted(): void
    {
        static::saving(function (Diplome $diplome): void {
            $diplome->mention = self::mentionFromMoyenne($diplome->moyenne_generale);
        });
    }

    protected function casts(): array
    {
        return [
            'date_delivrance' => 'date',
            'moyenne_generale' => 'decimal:2',
            'statut_actuel' => DiplomeStatut::class,
            'transmis_par_president_at' => 'datetime',
        ];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function historiqueStatuts(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class);
    }
}
