<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\Universite;
use App\Models\User;
use App\Services\UserRoleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function __construct(private readonly UserRoleAssignmentService $assignments)
    {
    }

    public function edit(User $user): View
    {
        $user->load('etudiant');

        return view('admin.users.profile', [
            'user' => $user,
            'etablissements' => Etablissement::orderBy('nom')->get(),
            'universites' => Universite::orderBy('nom')->get(),
            'assignedEtablissement' => $this->assignments->assignedEtablissement($user),
            'assignedUniversite' => $this->assignments->assignedUniversite($user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->assignments->updateProfileData($request, $user);

        return redirect()
            ->route('admin.users.profile.edit', $user)
            ->with('status', 'Informations complementaires enregistrees.');
    }
}
