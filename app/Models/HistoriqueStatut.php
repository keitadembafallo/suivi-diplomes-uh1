<?php

namespace App\Models;

use App\Enums\DiplomeStatut;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'diplome_id',
    'date',
    'statut',
    'acteur_id',
    'motif_rejet',
    'commentaires',
    'documents_associes',
])]
class HistoriqueStatut extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'documents_associes' => 'array',
            'statut' => DiplomeStatut::class,
        ];
    }

    public function diplome(): BelongsTo
    {
        return $this->belongsTo(Diplome::class);
    }

    public function acteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acteur_id');
    }
}
