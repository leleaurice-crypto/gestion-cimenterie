import { Modal } from 'bootstrap';

/**
 * Confirmation avant action sensible.
 *
 * Tout bouton submit portant data-confirm="message" ouvre la modale partagée
 * #confirmModal au lieu d'envoyer directement son formulaire.
 * Attributs facultatifs : data-confirm-title, data-confirm-button.
 */
export function initConfirmations() {
    const modalEl = document.getElementById('confirmModal');
    if (!modalEl) return;

    const modal = Modal.getOrCreateInstance(modalEl);
    const titre = modalEl.querySelector('[data-confirm-slot="title"]');
    const message = modalEl.querySelector('[data-confirm-slot="message"]');
    const bouton = modalEl.querySelector('[data-confirm-slot="button"]');
    let formulaireEnAttente = null;

    document.addEventListener('click', (event) => {
        const declencheur = event.target.closest('[data-confirm]');
        if (!declencheur) return;

        event.preventDefault();
        formulaireEnAttente = declencheur.closest('form');

        titre.textContent = declencheur.dataset.confirmTitle || 'Confirmer l’action';
        message.textContent = declencheur.dataset.confirm;
        bouton.textContent = declencheur.dataset.confirmButton || 'Supprimer';

        modal.show();
    });

    bouton.addEventListener('click', () => {
        if (!formulaireEnAttente) return;

        bouton.disabled = true;
        bouton.insertAdjacentHTML('afterbegin', '<span class="spinner-border me-2" aria-hidden="true"></span>');
        formulaireEnAttente.submit();
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
        formulaireEnAttente = null;
        bouton.disabled = false;
        bouton.querySelector('.spinner-border')?.remove();
    });
}
