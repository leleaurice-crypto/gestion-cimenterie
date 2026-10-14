import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

import * as bootstrap from 'bootstrap';

import { initConfirmations } from './modules/confirm';
import { initFormulaires } from './modules/forms';
import { initBlocsCiment } from './modules/ciment-toggle';
import { initCommandeForm } from './modules/commande-form';
import { initDepotsBancaires } from './modules/depot-bv';
import { initTableaux } from './modules/table-tools';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    // Notifications (toasts) générées par le serveur
    document.querySelectorAll('.toast').forEach((el) => bootstrap.Toast.getOrCreateInstance(el).show());

    // Info-bulles
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    initConfirmations();
    initFormulaires();
    initBlocsCiment();
    initCommandeForm();
    initDepotsBancaires();
    initTableaux();

    // Graphiques : chargés uniquement sur les pages qui en contiennent
    if (document.querySelector('[data-chart]')) {
        import('./modules/charts').then(({ initGraphiques }) => initGraphiques());
    }
});
