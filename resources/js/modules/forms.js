/**
 * Comportements communs des formulaires :
 *  - état de chargement et protection contre le double envoi ;
 *  - envoi automatique des listes [data-auto-submit] ;
 *  - boutons [data-fill-target] qui remplissent un champ (ex. « Solder le reste »).
 */
export function initFormulaires() {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.envoye === '1') {
                event.preventDefault();
                return;
            }

            form.dataset.envoye = '1';

            const bouton = event.submitter || form.querySelector('[type="submit"]');
            if (bouton && !bouton.hasAttribute('data-no-loading')) {
                bouton.dataset.texteOriginal = bouton.innerHTML;
                bouton.disabled = true;
                bouton.innerHTML = `<span class="spinner-border me-2" aria-hidden="true"></span>${bouton.dataset.loadingText || 'Enregistrement…'}`;
            }
        });
    });

    // Retour arrière du navigateur : on réactive les boutons restés désactivés.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        document.querySelectorAll('form[data-envoye="1"]').forEach((form) => {
            delete form.dataset.envoye;
            form.querySelectorAll('[data-texte-original]').forEach((bouton) => {
                bouton.innerHTML = bouton.dataset.texteOriginal;
                bouton.disabled = false;
            });
        });
    });

    document.querySelectorAll('[data-auto-submit]').forEach((champ) => {
        champ.addEventListener('change', () => champ.form?.requestSubmit());
    });

    // Paiement supérieur au reste : on annonce l'excédent qui deviendra une avance.
    const indicationExcedent = document.querySelector('[data-excedent-hint]');
    const champVerse = document.querySelector('input[data-reste]');

    if (indicationExcedent && champVerse) {
        const fcfa = (n) => `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n)} FCFA`;

        // Le surplus paie d'abord les autres commandes impayées du client, puis devient une avance.
        const afficherExcedent = () => {
            const excedent = (parseFloat(champVerse.value) || 0) - parseFloat(champVerse.dataset.reste);
            const autresDettes = parseFloat(champVerse.dataset.autresDettes) || 0;
            const pourAutres = Math.min(Math.max(excedent, 0), autresDettes);
            const avance = excedent - pourAutres;
            const parties = [];

            if (pourAutres > 0) parties.push(`${fcfa(pourAutres)} paieront ses autres commandes impayées (les plus anciennes d'abord)`);
            if (avance > 0) parties.push(`${fcfa(avance)} seront enregistrés comme avance du client`);

            indicationExcedent.hidden = excedent <= 0;
            indicationExcedent.querySelector('span').textContent = excedent > 0
                ? `La commande sera soldée : ${parties.join(' et ')}.`
                : '';
        };

        champVerse.addEventListener('input', afficherExcedent);
        afficherExcedent();
    }

    // Commission prélevée : proposée au prorata du versement tant que l'utilisateur ne l'a pas saisie lui-même.
    const champCommission = document.querySelector('input[data-commission-taux]');
    const champMontant = document.getElementById('montant_paye');

    if (champCommission && champMontant) {
        let saisieManuelle = champCommission.value !== '';

        const proposer = () => {
            if (saisieManuelle) return;

            const verse = Math.min(parseFloat(champMontant.value) || 0, parseFloat(champCommission.dataset.resteCommande) || 0);
            const part = Math.round(verse * parseFloat(champCommission.dataset.commissionTaux));
            champCommission.value = Math.max(0, Math.min(part, parseFloat(champCommission.dataset.commissionMax) || 0));
        };

        champCommission.addEventListener('input', () => { saisieManuelle = champCommission.value !== ''; });
        champMontant.addEventListener('input', proposer);
        proposer();
    }

    document.querySelectorAll('[data-fill-target]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const cible = document.getElementById(bouton.dataset.fillTarget);
            if (!cible) return;

            cible.value = bouton.dataset.fillValue;
            cible.dispatchEvent(new Event('input', { bubbles: true }));
            cible.focus();
        });
    });
}
