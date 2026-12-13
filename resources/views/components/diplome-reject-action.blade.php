@props(['diplome'])

@php
    $modalId = 'reject-diplome-' . $diplome->id;
@endphp

<button type="button"
        class="btn btn-sm btn-warning mb-1"
        data-toggle="modal"
        data-target="#{{ $modalId }}">
    Renvoyer pour correction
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
            <input type="hidden" name="action" value="renvoyer_correction">

            <div class="modal-header">
                <h5 class="modal-title" id="{{ $modalId }}-title">Motif de rejet</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <p class="text-muted mb-3">
                    Indiquez le motif du renvoi pour le diplome {{ $diplome->numero_diplome }}.
                </p>
                <div class="form-group mb-0">
                    <label for="{{ $modalId }}-motif">Motif</label>
                    <textarea id="{{ $modalId }}-motif"
                              name="motif_rejet"
                              class="form-control"
                              rows="4"
                              required
                              placeholder="Exemple : nom de famille incomplet."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-warning">Confirmer le renvoi</button>
            </div>
        </form>
    </div>
</div>
@endpush
