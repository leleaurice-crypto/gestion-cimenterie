const formatFcfa = (montant) =>
    `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(montant))} FCFA`;

/**
 * Bloc « Dépôt à la banque » [data-depot] : boutons qui remplissent le montant déposé
 * avec la part cimenterie du montant reçu (le reste étant la commission) ou avec tout le montant.
 *
 * La part cimenterie encore due sur la commande est lue dans data-part-cimenterie
 * (mise à jour en direct par le formulaire de commande).
 */
export function initDepotsBancaires() {
    document.querySelectorAll('[data-depot]').forEach((bloc) => {
        const source = document.getElementById(bloc.dataset.depotSource);
        const cible = bloc.querySelector('#montant_depose');
        const aide = bloc.querySelector('[data-depot-aide]');

        const montants = () => {
            const recu = parseFloat(source?.value) || 0;
            const part = Math.min(recu, parseFloat(bloc.dataset.partCimenterie) || 0);

            return { recu, part };
        };

        const actualiser = () => {
            const { recu, part } = montants();
            aide.textContent = recu > 0 ? `Part cimenterie de ce montant : ${formatFcfa(part)}` : '';
        };

        bloc.querySelectorAll('[data-depot-remplir]').forEach((bouton) => {
            bouton.addEventListener('click', () => {
                const { recu, part } = montants();
                cible.value = bouton.dataset.depotRemplir === 'tout' ? recu : part;
                cible.dispatchEvent(new Event('input', { bubbles: true }));
                cible.focus();
            });
        });

        source?.addEventListener('input', actualiser);
        bloc.closest('form')?.addEventListener('input', actualiser);
        actualiser();
    });
}
