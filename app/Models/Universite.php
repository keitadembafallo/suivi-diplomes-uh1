<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nom',
    'abreviation',
    'email',
    'adresse',
    'president_id',
    'agent_presidence_id',
])]
class Universite extends Model
{
    use HasFactory;

    public function president(): BelongsTo
    {
        return $this->belongsTo(User::class, 'president_id');
    }

    public function agentPresidence(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_presidence_id');
    }

    public function etablissements(): HasMany
    {
        return $this->hasMany(Etablissement::class);
    }
}
