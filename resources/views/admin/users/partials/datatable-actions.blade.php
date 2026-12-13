<a href="{{ route('admin.users.edit', $managedUser) }}" class="btn btn-sm btn-info mb-1" data-users-return-link>Modifier</a>

@unless (auth()->user()->is($managedUser))
    <form method="POST" action="{{ route('admin.users.status.update', $managedUser) }}" class="d-inline">
        @csrf
        @method('PATCH')
        <input type="hidden" name="return_url" value="">
        <button type="submit" class="btn btn-sm btn-warning mb-1">
            {{ $managedUser->statut_compte ? 'Desactiver' : 'Activer' }}
        </button>
    </form>

    <form method="POST"
          action="{{ route('admin.users.destroy', $managedUser) }}"
          class="d-inline js-confirm-submit-form"
          data-confirm-title="Supprimer l'utilisateur"
          data-confirm="Supprimer cet utilisateur ?"
          data-confirm-button="Supprimer"
          data-confirm-variant="btn-danger">
        @csrf
        @method('DELETE')
        <input type="hidden" name="return_url" value="">
        <button type="submit" class="btn btn-sm btn-danger mb-1">Supprimer</button>
    </form>
@endunless
