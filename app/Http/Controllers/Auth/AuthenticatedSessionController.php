<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->user()->forceFill([
            'date_derniere_connexion' => now(),
        ])->save();

        $request->session()->regenerate();

        return redirect()->to($this->redirectByRole(auth()->user()->role));
    }

    /**
     * Get the post-login redirect path for a user role.
     */
    private function redirectByRole(?string $role): string
    {
        return match ($role) {
            'etudiant' => route('role.etudiant', absolute: false),
            'agent_scolarite' => route('role.agent-scolarite', absolute: false),
            'doyen' => route('role.doyen', absolute: false),
            'agent_presidence' => route('role.agent-presidence', absolute: false),
            'president' => route('role.president', absolute: false),
            'supadmyn' => route('role.supadmyn', absolute: false),
            default => route('role.fallback', absolute: false),
        };
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
