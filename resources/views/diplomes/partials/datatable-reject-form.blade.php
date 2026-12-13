<form method="POST"
      action="{{ route('diplomes.transition', $diplome) }}"
      class="d-inline js-datatable-transition-form js-datatable-reject-form"
      data-diplome="{{ $diplome->numero_diplome }}"
      data-confirm-title="Motif de rejet"
      data-confirm-message="Indiquez le motif du renvoi pour le diplome {{ $diplome->numero_diplome }}."
      data-confirm-button="Confirmer le renvoi"
      data-confirm-variant="btn-warning">
    @csrf
    <input type="hidden" name="action" value="renvoyer_correction">
    <input type="hidden" name="motif_rejet" value="">
    <input type="hidden" name="return_url" value="">
    <button type="submit" class="btn btn-sm btn-warning mb-1">Renvoyer pour correction</button>
</form>
