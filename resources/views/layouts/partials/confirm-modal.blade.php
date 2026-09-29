<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-body p-4">
                <div class="d-flex gap-3">
                    <div class="stat-card__icon icon-soft-danger" aria-hidden="true">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h2 class="h5 mb-2" id="confirmModalTitre" data-confirm-slot="title">Confirmer l’action</h2>
                        <p class="mb-0 text-secondary" data-confirm-slot="message"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" data-confirm-slot="button">Supprimer</button>
            </div>
        </div>
    </div>
</div>
