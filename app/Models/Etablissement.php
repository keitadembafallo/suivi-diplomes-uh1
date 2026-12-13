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
    'universite_id',
    'doyen_id',
    'agent_scolarite_id',
    'type_etablissement',
    'site_web',
    'telephone',
])]
class Etablissement extends Model
{
    use HasFactory;

    public function universite(): BelongsTo
    {
        return $this->belongsTo(Universite::class);
    }

    public function doyen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doyen_id');
    }

    public function agentScolarite(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_scolarite_id');
    }

    public function diplomes(): HasMany
    {
        return $this->hasMany(Diplome::class);
    }
}
