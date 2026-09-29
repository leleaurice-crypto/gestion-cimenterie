/**
 * Blocs « type de ciment » [data-ciment-bloc] (formulaires semi et commande) :
 * la case à cocher du bloc active ou désactive ses champs numériques.
 */
export function initBlocsCiment() {
    document.querySelectorAll('[data-ciment-bloc]').forEach((bloc) => {
        const interrupteur = bloc.querySelector('input[type="checkbox"]');
        if (!interrupteur) return;

        const synchroniser = () => {
            const actif = interrupteur.checked;

            bloc.classList.toggle('is-active', actif);
            bloc.querySelectorAll('input[type="number"]').forEach((champ) => {
                champ.disabled = !actif;
                champ.required = actif;
            });
        };

        interrupteur.addEventListener('change', () => {
            synchroniser();

            if (interrupteur.checked) {
                bloc.querySelector('input[type="number"]')?.focus();
            }
        });

        synchroniser();
    });
}
