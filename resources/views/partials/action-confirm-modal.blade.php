<div class="modal fade"
     id="vddu-action-confirm-modal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="vddu-action-confirm-modal-title"
     aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content text-left">
            <div class="modal-header">
                <h5 class="modal-title" id="vddu-action-confirm-modal-title">Confirmer l'action</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <p class="text-muted mb-0" id="vddu-action-confirm-modal-message">
                    Confirmez-vous cette action ?
                </p>

                <div class="form-group mt-3 mb-0 d-none" id="vddu-action-confirm-modal-motif-group">
                    <label for="vddu-action-confirm-modal-motif">Motif</label>
                    <textarea id="vddu-action-confirm-modal-motif"
                              class="form-control"
                              rows="4"
                              placeholder="Indiquez le motif du renvoi."></textarea>
                    <div class="invalid-feedback d-block d-none" id="vddu-action-confirm-modal-motif-error">
                        Le motif est obligatoire.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="vddu-action-confirm-modal-submit">
                    Confirmer
                </button>
            </div>
        </div>
    </div>
</div>
