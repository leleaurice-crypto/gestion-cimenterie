const formatFcfa = (montant) =>
    `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(montant))} FCFA`;

const formatSacs = (n) => new Intl.NumberFormat('fr-FR').format(n);

const nombre = (champ) => {
    const valeur = parseFloat(champ?.value);
    return Number.isFinite(valeur) ? valeur : 0;
};

/**
 * Formulaire de commande : récapitulatif en direct, stock restant du semi, avance du client.
 *
 * Le récapitulatif n'est qu'un aperçu : le montant enregistré est toujours
 * recalculé par le serveur (Commande::calculerMontants), avec la même formule.
 * L'activation des champs par type de ciment est gérée par ciment-toggle.js.
 */
export function initCommandeForm() {
    const form = document.querySelector('[data-commande-form]');
    if (!form) return;

    const types = ['32', '42'];
    // Les lignes commission et banque sont absentes pour un compte qui ne voit pas les commissions.
    const sortie = (cle) => form.querySelector(`[data-recap="${cle}"]`) ?? {};
    const stocks = JSON.parse(form.dataset.stocks || '{}');
    const selectSemi = form.querySelector('#semi_id');

    const recalculer = () => {
        let montantTotal = 0;
        let sacs = 0;
        let commission = 0;
        const stock = stocks[selectSemi?.value];

        types.forEach((type) => {
            const actif = form.querySelector(`#ciment${type}`).checked;
            const quantite = actif ? nombre(form.querySelector(`#quantite${type}`)) : 0;
            const prix = actif ? nombre(form.querySelector(`#prix${type}`)) : 0;
            const montant = quantite * prix;
            const tarif = stock ? stock[`tarif${type}`] : null;

            montantTotal += montant;
            sacs += quantite;

            // Commission par sac = prix de vente − prix cimenterie (même formule que le serveur).
            const indicationTarif = form.querySelector(`[data-tarif="${type}"]`);
            if (indicationTarif) {
                if (!stock || !actif) {
                    indicationTarif.textContent = '';
                } else if (tarif === null || tarif === undefined) {
                    indicationTarif.textContent = 'Prix cimenterie non saisi pour la date de ce bordereau (menu « Prix cimenterie »).';
                    indicationTarif.className = 'small mb-2 text-danger';
                } else {
                    const parSac = prix - tarif;
                    commission += quantite * parSac;
                    indicationTarif.textContent = `Prix cimenterie : ${formatFcfa(tarif)} · commission : ${formatFcfa(parSac)} / sac`;
                    indicationTarif.className = `small mb-2 ${parSac < 0 ? 'text-danger' : 'text-warning'}`;
                }
                indicationTarif.style.marginTop = '-.5rem';
            }

            sortie(`montant${type}`).textContent = formatFcfa(montant);
            sortie(`detail${type}`).textContent = actif && quantite
                ? `${formatSacs(quantite)} sacs × ${formatFcfa(prix)}`
                : 'Non sélectionné';
        });

        sortie('sacs').textContent = formatSacs(sacs);
        sortie('total').textContent = formatFcfa(montantTotal);
        sortie('commission').textContent = formatFcfa(commission);
        sortie('banque').textContent = formatFcfa(montantTotal - commission);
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

    // Prix de vente du client choisi : repris dans la commande, sans écraser un prix tapé à la main.
    const prixClients = JSON.parse(form.dataset.prixClients || '{}');
    const choixClient = form.querySelector('#client_id');

    if (choixClient) {
        const dernierPrixRepris = {};

        choixClient.addEventListener('change', () => {
            const prix = prixClients[choixClient.value] || {};

            types.forEach((type) => {
                const champ = form.querySelector(`#prix${type}`);
                const valeur = prix[type];
                const tapeALaMain = champ.value !== '' && champ.value !== dernierPrixRepris[type];

                if (valeur === null || valeur === undefined || tapeALaMain) return;

                champ.value = String(valeur);
                dernierPrixRepris[type] = champ.value;
            });

            recalculer();
        });

        // Prix déjà présents au chargement (client choisi d'avance) : considérés comme repris.
        types.forEach((type) => {
            const champ = form.querySelector(`#prix${type}`);
            const valeur = (prixClients[choixClient.value] || {})[type];
            if (valeur !== null && valeur !== undefined && champ.value !== '' && parseFloat(champ.value) === valeur) {
                dernierPrixRepris[type] = champ.value;
            }
        });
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
