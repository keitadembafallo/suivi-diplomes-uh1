@props([
    'diplome',
    'action',
    'label',
    'variant' => 'btn-primary',
    'confirm' => null,
])

@if ($confirm)
    @php
        $modalId = 'confirm-diplome-' . $diplome->id . '-' . md5($action);
    @endphp

    <button type="button"
            class="btn btn-sm {{ $variant }} mb-1"
            data-toggle="modal"
            data-target="#{{ $modalId }}">
        {{ $label }}
    </button>

    @push('modals')
        <div class="modal fade"
             id="{{ $modalId }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="{{ $modalId }}-title"
             aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form method="POST" action="{{ route('diplomes.transition', $diplome) }}" class="modal-content text-left">
                    @csrf
                    <input type="hidden" name="action" value="{{ $action }}">

                    <div class="modal-header">
                        <h5 class="modal-title" id="{{ $modalId }}-title">Confirmer l'action</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <p class="text-muted mb-0">{{ $confirm }}</p>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn {{ $variant }}">{{ $label }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endpush
@else
    <form method="POST"
          action="{{ route('diplomes.transition', $diplome) }}"
          class="d-inline">
        @csrf
        <input type="hidden" name="action" value="{{ $action }}">
        <button type="submit" class="btn btn-sm {{ $variant }} mb-1">{{ $label }}</button>
    </form>
@endif
