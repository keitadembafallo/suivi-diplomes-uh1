<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\Universite;
use App\Models\User;
use App\Services\UserRoleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    private const MANAGED_ROLES = [
        'etudiant' => 'Etudiant',
        'agent_scolarite' => 'Agent scolarite',
        'doyen' => 'Doyen',
        'agent_presidence' => 'Agent presidence',
        'president' => 'President',
    ];

    public function __construct(private readonly UserRoleAssignmentService $assignments)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.users.index');
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => self::MANAGED_ROLES,
            'etablissements' => Etablissement::orderBy('nom')->get(),
            'universites' => Universite::orderBy('nom')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'firstname' => ['required', 'string', 'max:255'],
            'num_telephone' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', Rule::in(array_keys(self::MANAGED_ROLES))],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $roleData = $this->assignments->validateRoleData($request, $validated['role']);

        DB::transaction(function () use ($validated, $roleData) {
            $user = User::create([
                'name' => $validated['name'],
                'firstname' => $validated['firstname'],
                'num_telephone' => $validated['num_telephone'] ?? null,
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
            ]);

            $this->assignments->saveRoleData($user, $roleData);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Compte cree avec les informations du role.');
    }

    public function edit(User $user): View
    {
        $user->load('etudiant');

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => $user->role === 'supadmyn'
                ? self::MANAGED_ROLES + ['supadmyn' => 'Supadmyn']
                : self::MANAGED_ROLES,
            'etablissements' => Etablissement::orderBy('nom')->get(),
            'universites' => Universite::orderBy('nom')->get(),
            'assignedEtablissement' => $this->assignments->assignedEtablissement($user),
            'assignedUniversite' => $this->assignments->assignedUniversite($user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $roles = $user->role === 'supadmyn'
            ? array_merge(array_keys(self::MANAGED_ROLES), ['supadmyn'])
            : array_keys(self::MANAGED_ROLES);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'firstname' => ['required', 'string', 'max:255'],
            'num_telephone' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'role' => ['required', Rule::in($roles)],
        ]);

        $roleData = $this->assignments->validateRoleData($request, $validated['role'], $user);

        DB::transaction(function () use ($user, $validated, $roleData) {
            $oldRole = $user->role;
            $user->update($validated);

            if ($oldRole !== $user->role) {
                $this->assignments->clearRoleData($user, $oldRole);
            }

            $this->assignments->saveRoleData($user, $roleData);
        });

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('status', 'Utilisateur mis a jour.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('status', 'Mot de passe reinitialise.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        $user->update(['statut_compte' => ! $user->statut_compte]);

        if ($returnUrl = $this->safeReturnUrl($request)) {
            return redirect()->to($returnUrl)->with('status', 'Statut du compte mis a jour.');
        }

        return back()->with('status', 'Statut du compte mis a jour.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        $this->assignments->clearRoleData($user, $user->role);
        $user->delete();

        return redirect()
            ->to($this->safeReturnUrl($request) ?? route('admin.users.index'))
            ->with('status', 'Utilisateur supprime.');
    }

    private function safeReturnUrl(Request $request): ?string
    {
        $returnUrl = trim((string) $request->input('return_url', ''));

        if ($returnUrl === '') {
            return null;
        }

        if (str_starts_with($returnUrl, '/') && ! str_starts_with($returnUrl, '//')) {
            return $returnUrl;
        }

        $host = parse_url($returnUrl, PHP_URL_HOST);
        if ($host !== null && $host === $request->getHost()) {
            $path = parse_url($returnUrl, PHP_URL_PATH) ?: '/';
            $query = parse_url($returnUrl, PHP_URL_QUERY);

            return $path.($query ? '?'.$query : '');
        }

        return null;
    }

}
