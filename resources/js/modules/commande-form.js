const formatFcfa = (montant) =>
    `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(montant))} FCFA`;

const formatSacs = (n) => new Intl.NumberFormat('fr-FR').format(n);

const nombre = (champ) => {
    const valeur = parseFloat(champ?.value);
    return Number.isFinite(valeur) ? valeur : 0;
};

/**
 * Formulaire de commande : prix de vente, récapitulatif en direct, stock restant du semi, avance du client.
 *
 * Prix de vente d'un sac = prix cimenterie du bordereau + commission par sac.
 * Le récapitulatif n'est qu'un aperçu : les prix et le montant enregistrés sont toujours
 * recalculés par le serveur (Commande::prixDeVente et Commande::calculerMontants), avec les mêmes formules.
 * L'activation des champs par type de ciment est gérée par ciment-toggle.js.
 */
export function initCommandeForm() {
    const form = document.querySelector('[data-commande-form]');
    if (!form) return;

    const types = ['32', '42'];
    const selectSemi = form.querySelector('#semi_id');
    const stocks = JSON.parse(form.dataset.stocks || '{}');
    // Les lignes commission et banque sont absentes quand les commissions sont masquées.
    const sortie = (cle) => form.querySelector(`[data-recap="${cle}"]`) ?? {};

    const recalculer = () => {
        let montantTotal = 0;
        let sacs = 0;
        const commissionParSac = nombre(form.querySelector('#prix_commission'));
        const stock = stocks[selectSemi?.value];

        types.forEach((type) => {
            const actif = form.querySelector(`#ciment${type}`).checked;
            const prixCimenterie = stock ? stock[`prix${type}`] : null;
            const quantite = actif ? nombre(form.querySelector(`#quantite${type}`)) : 0;
            const prix = actif && prixCimenterie !== null && prixCimenterie !== undefined ? prixCimenterie + commissionParSac : 0;
            const montant = quantite * prix;

            const affichagePrix = form.querySelector(`[data-prix="${type}"]`);
            if (!stock) {
                affichagePrix.textContent = 'Choisissez un semi pour voir le prix.';
                affichagePrix.className = 'small text-secondary';
            } else if (prixCimenterie === null || prixCimenterie === undefined) {
                affichagePrix.textContent = 'Prix cimenterie non renseigné sur ce bordereau.';
                affichagePrix.className = 'small text-danger';
            } else {
                affichagePrix.innerHTML = `Prix cimenterie <strong>${formatFcfa(prixCimenterie)}</strong> + commission = `
                    + `prix de vente <strong class="text-body">${formatFcfa(prixCimenterie + commissionParSac)}</strong> / sac`;
                affichagePrix.className = 'small text-secondary';
            }

            montantTotal += montant;
            sacs += quantite;

            sortie(`montant${type}`).textContent = formatFcfa(montant);
            sortie(`detail${type}`).textContent = actif && quantite
                ? `${formatSacs(quantite)} sacs × ${formatFcfa(prix)}`
                : 'Non sélectionné';
        });

        const commission = sacs * commissionParSac;

        sortie('sacs').textContent = formatSacs(sacs);
        sortie('total').textContent = formatFcfa(montantTotal);
        sortie('commission').textContent = formatFcfa(commission);
        sortie('banque').textContent = formatFcfa(montantTotal - commission);

        // Dépôt à la banque : la part cimenterie de la commande sert de référence.
        const depot = form.querySelector('[data-depot]');
        if (depot) depot.dataset.partCimenterie = String(Math.max(0, montantTotal - commission));
    };

    form.addEventListener('input', recalculer);
    form.addEventListener('change', recalculer);
    recalculer();

    // Stock restant sur le semi choisi : indication et plafond des quantités.
    const afficherStock = () => {
        const stock = stocks[selectSemi?.value];

        types.forEach((type) => {
            const indication = form.querySelector(`[data-stock="${type}"]`);
            const champ = form.querySelector(`#quantite${type}`);
            const restant = stock ? stock[`restant${type}`] : null;

            if (!stock) {
                indication.textContent = '';
                champ.removeAttribute('max');
            } else if (!stock.renseigne) {
                indication.textContent = 'Chargement du semi non renseigné : pas de contrôle de stock.';
                indication.className = 'small text-secondary mt-2';
                champ.removeAttribute('max');
            } else if (!stock[`transporte${type}`]) {
                indication.textContent = 'Ce semi ne transporte pas ce type de ciment.';
                indication.className = 'small text-danger mt-2';
                champ.removeAttribute('max');
            } else {
                indication.textContent = `Disponible sur le semi : ${formatSacs(restant)} sac(s)`;
                indication.className = `small mt-2 ${restant > 0 ? 'text-success' : 'text-danger'}`;
                champ.max = restant;
            }
        });
    };

    const verifierDepassement = () => {
        const stock = stocks[selectSemi?.value];

        types.forEach((type) => {
            const champ = form.querySelector(`#quantite${type}`);
            const trop = stock?.renseigne && !champ.disabled && nombre(champ) > (stock[`restant${type}`] ?? 0);
            champ.classList.toggle('is-invalid', Boolean(trop));
        });
    };

    if (selectSemi) {
        selectSemi.addEventListener('change', () => {
            afficherStock();
            verifierDepassement();
        });
        form.addEventListener('input', verifierDepassement);
        form.addEventListener('change', verifierDepassement);
        afficherStock();
    }

    // Avance disponible du client choisi : elle sera prélevée automatiquement à l'enregistrement.
    const indication = form.querySelector('[data-avance-hint]');
    const selectClient = form.querySelector('#client_id');

    if (indication && selectClient) {
        const soldes = JSON.parse(indication.dataset.soldes || '{}');

        const afficherAvance = () => {
            const solde = soldes[selectClient.value] || 0;
            indication.hidden = solde <= 0;
            indication.querySelector('span').textContent = solde > 0
                ? `Ce client a une avance disponible de ${formatFcfa(solde)}. Elle sera prélevée automatiquement sur cette commande.`
                : '';
        };

        selectClient.addEventListener('change', afficherAvance);
        afficherAvance();
    }
}
