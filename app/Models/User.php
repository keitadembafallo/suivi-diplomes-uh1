<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'firstname', 'num_telephone', 'email', 'password', 'role', 'statut_compte'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function etudiant(): HasOne
    {
        return $this->hasOne(Etudiant::class);
    }

    public function universitePresidee(): HasOne
    {
        return $this->hasOne(Universite::class, 'president_id');
    }

    public function universiteAgentPresidence(): HasOne
    {
        return $this->hasOne(Universite::class, 'agent_presidence_id');
    }

    public function etablissementDirige(): HasOne
    {
        return $this->hasOne(Etablissement::class, 'doyen_id');
    }

    public function etablissementScolarite(): HasOne
    {
        return $this->hasOne(Etablissement::class, 'agent_scolarite_id');
    }

    public function profileAvatarPath(): string
    {
        if (! $this->id) {
            return 'assets/img/photo-utilisateur.png';
        }

        $avatarNumber = (($this->id - 1) % 10) + 1;

        return "assets/img/users/user-{$avatarNumber}.png";
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_derniere_connexion' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
