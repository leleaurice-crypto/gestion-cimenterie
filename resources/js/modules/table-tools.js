const normaliser = (texte) =>
    (texte || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');

/**
 * Recherche, filtres et tri côté navigateur pour les tableaux [data-table="id"].
 *
 *  - Champ de recherche : [data-table-search="id"], compare à data-search de chaque ligne.
 *  - Filtre : <select data-table-filter="id" data-filter-key="statut">, compare à data-statut.
 *    La valeur spéciale « non-soldee » regroupe les statuts partielle et impayee.
 *  - Tri : <th data-sort="n°colonne" data-sort-type="number|text">, valeur lue dans data-sort-value de la cellule.
 *  - Compteur : [data-table-count="id"] ; ligne vide : [data-table-empty="id"].
 */
export function initTableaux() {
    document.querySelectorAll('table[data-table]').forEach((table) => {
        const id = table.dataset.table;
        const tbody = table.tBodies[0];
        const lignes = () => Array.from(tbody.querySelectorAll('tr[data-row]'));
        const recherche = document.querySelector(`[data-table-search="${id}"]`);
        const filtres = Array.from(document.querySelectorAll(`[data-table-filter="${id}"]`));
        const compteur = document.querySelector(`[data-table-count="${id}"]`);
        const vide = document.querySelector(`[data-table-empty="${id}"]`);

        // Filtre initial depuis l'URL (ex. ?statut=non-soldee depuis une notification)
        const params = new URLSearchParams(window.location.search);
        filtres.forEach((select) => {
            const valeur = params.get(select.dataset.filterKey);
            if (valeur && select.querySelector(`option[value="${CSS.escape(valeur)}"]`)) {
                select.value = valeur;
            }
        });

        const appliquer = () => {
            const terme = normaliser(recherche?.value.trim());
            let visibles = 0;

            lignes().forEach((ligne) => {
                let visible = !terme || normaliser(ligne.dataset.search).includes(terme);

                filtres.forEach((select) => {
                    const attendu = select.value;
                    if (!attendu) return;

                    const valeur = ligne.dataset[select.dataset.filterKey] || '';
                    const correspond = attendu === 'non-soldee'
                        ? valeur === 'partielle' || valeur === 'impayee'
                        : valeur.split(' ').includes(attendu);

                    visible = visible && correspond;
                });

                ligne.hidden = !visible;
                visibles += visible ? 1 : 0;
            });

            if (compteur) compteur.textContent = visibles;
            if (vide) vide.hidden = visibles > 0;
        };

        recherche?.addEventListener('input', appliquer);
        filtres.forEach((select) => select.addEventListener('change', appliquer));

        // Tri
        table.querySelectorAll('th[data-sort]').forEach((th) => {
            th.tabIndex = 0;

            const trier = () => {
                const colonne = Number(th.dataset.sort);
                const numerique = th.dataset.sortType === 'number';
                const ordre = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';

                table.querySelectorAll('th[data-sort]').forEach((autre) => autre.removeAttribute('aria-sort'));
                th.setAttribute('aria-sort', ordre);

                const valeur = (ligne) => {
                    const cellule = ligne.cells[colonne];
                    const brute = cellule?.dataset.sortValue ?? cellule?.textContent ?? '';
                    return numerique ? parseFloat(brute) || 0 : normaliser(brute.trim());
                };

                lignes()
                    .sort((a, b) => {
                        const va = valeur(a);
                        const vb = valeur(b);
                        const resultat = numerique ? va - vb : va.localeCompare(vb, 'fr');
                        return ordre === 'ascending' ? resultat : -resultat;
                    })
                    .forEach((ligne) => tbody.appendChild(ligne));

                if (vide) tbody.appendChild(vide);
            };

            th.addEventListener('click', trier);
            th.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    trier();
                }
            });
        });

        appliquer();
    });
}
