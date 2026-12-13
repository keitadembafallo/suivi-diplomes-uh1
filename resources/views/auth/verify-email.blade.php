<x-guest-layout>
    <div class="mb-4 text-muted">
        {{ __('Merci pour votre inscription. Avant de continuer, vérifiez votre adresse email avec le lien que nous venons de vous envoyer. Si vous ne l’avez pas reçu, vous pouvez en demander un nouveau.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success">
            {{ __('Un nouveau lien de verification a ete envoye a votre adresse email.') }}
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Renvoyer l email de verification') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="btn btn-link">
                {{ __('Déconnexion') }}
            </button>
        </form>
    </div>
</x-guest-layout>
