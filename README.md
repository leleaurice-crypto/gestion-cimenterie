# Gestion Cimenterie

## Description

Gestion Cimenterie est une application web développée avec Laravel permettant le suivi commercial d'une activité de distribution de ciment.

L'application permet de gérer les livraisons, les clients, les commandes, les paiements et les commissions avec une organisation par période mensuelle.

---

## Objectifs

- Centraliser la gestion commerciale
- Suivre les livraisons de ciment
- Contrôler les paiements clients
- Suivre les créances
- Calculer automatiquement les commissions
- Analyser l'activité mois par mois

---

# Fonctionnalités

## Gestion des clients

- Ajout des clients
- Modification des informations clients
- Consultation des historiques de commandes

## Bordereaux de livraison (semis)

- Chaque semi est un bordereau de livraison (B.L) de la cimenterie, établi au nom d'un client (liste des clients)
- Attribution d'une période
- Suivi des commandes liées à chaque bordereau (le ciment peut être distribué à d'autres clients)

## Rapport mensuel des ventes

- Une ligne par bordereau du mois, au nom du client titulaire : contact, date, n° du B.L, tonnes, types,
  destination, prix, montant, n° du BV bancaire, mode d'achat
- Prix cimenterie saisi dans le menu « Prix cimenterie » (par type, avec une date d'application) ;
  à défaut, pour les anciens bordereaux, déduit des commandes
- Jamais de commission dans le rapport (écran, Excel, impression)
- N° du BV bancaire saisi sur chaque paiement
- Aperçu à l'écran et fichier Excel (objectif mensuel et remarques facultatifs)

## Gestion des commandes

- Gestion du ciment CPJ 32.5 et CPJ 42.5
- Calcul automatique du montant total
- Commission calculée automatiquement, par type : (prix de vente − prix cimenterie) × sacs.
  Le prix cimenterie retenu est celui en vigueur à la date du bordereau ; le prix de vente ne peut pas être inférieur
- Suivi du statut :

  - Payée
  - Partielle
  - Impayée

## Gestion des paiements

- Enregistrement des paiements clients
- Suivi du reste à payer
- Commission prélevée saisie à chaque paiement (proposée au prorata du versement, modifiable)

## Gestion par période

L'application fonctionne avec une organisation mensuelle.

Chaque période contient ses semis, et donc les commandes et paiements qui y sont rattachés.
La période active se change à tout moment depuis la barre supérieure. Une année complète
(12 mois) s'ajoute depuis la page **Périodes**.

## Autres fonctionnalités

- Plusieurs commerciaux : chacun ne voit que ses propres clients, semis, commandes, paiements, avances
  et commissions (les périodes sont communes). L'administrateur crée, modifie et désactive les comptes
  (menu « Comptes ») ; page « Mon profil » pour changer son mot de passe.
- Tableau de bord : indicateurs financiers, commissions, livraisons, impayés par client,
  commandes et paiements récents, graphique d'encaissement par semi
- Recherche, filtres et tri des listes ; pagination des clients
- Fiche client avec historique toutes périodes et solde dû
- Avances de paiement : un versement est enregistré sur le client, puis prélevé automatiquement
  (les plus anciennes d'abord) à la création de ses commandes, ou à la demande sur une commande existante.
  Chaque prélèvement est un paiement de la commande lié à l'avance ; le supprimer rend le montant à l'avance.
- Versement supérieur à la dette : la part nécessaire solde la commande, le surplus paie les autres commandes
  impayées du client (les plus anciennes d'abord, même date et même n° de BV, commission à 0), puis le reste
  devient une avance du client.
- Clôture automatique d'un mois quand il est terminé, tout encaissé (chiffre d'affaires = montant encaissé) et
  toutes les commissions prélevées : consultation seule. L'administrateur peut le rouvrir avec son mot de passe.
- L'application s'ouvre sur le tableau de bord du mois actif (le mois en cours si aucun n'est choisi).
- Sauvegarde Excel mensuelle automatique de toutes les données (menu « Sauvegardes », administrateur).
- Chargement des semis : types de ciment transportés et sacs par type ; une commande ne peut pas dépasser
  le stock restant du semi pour chaque type (les semis non renseignés sont signalés « À compléter »).
- Montant banque = montant total − commissions (la commission revient au commercial).
- Visibilité des commissions réglée par compte (case « Voit les commissions », menu « Comptes ») :
  affichées sur le tableau de bord, les commandes, les paiements et l'export pour un compte qui les voit ;
  invisibles partout pour un compte de démonstration. Jamais sur les reçus imprimés ni dans le rapport mensuel.
- Menu « Privés » (mot de passe exigé, 5 minutes) : rapport des commissions — calculée, prélevée, reste et
  pourcentage, par commande ; derniers paiements : valider la part proposée ou saisir le montant prélevé, annuler.
- Export CSV (Excel) des commandes de la période, impression d'une commande
- Clients et semis protégés contre la suppression tant qu'ils ont des commandes (ou des bordereaux à leur nom)

---

# Installation

Prérequis : PHP 8.2+, Composer, Node.js 20+, MySQL (XAMPP).

```bash
composer install
cp .env.example .env          # puis renseigner DB_* si besoin
php artisan key:generate
php artisan migrate
php artisan db:seed           # crée les 12 périodes de l'année en cours
npm install
npm run build                 # à relancer après toute modification de resources/js ou resources/scss
php artisan utilisateur:creer admin@exemple.com --nom="Administrateur"
```

En développement : `npm run dev` (rechargement automatique des styles et scripts).

Mise en ligne gratuite et installation sur téléphone (application installable, APK) : voir [docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md).

# Architecture front-end

- Bootstrap 5.3 compilé via Vite (`resources/scss/app.scss`), Bootstrap Icons, police Inter
  (servis localement, aucune dépendance à un CDN) ; Chart.js chargé uniquement sur le tableau de bord
- Layout : `resources/views/layouts/app.blade.php` + `layouts/partials/` (sidebar, barre supérieure,
  notifications, modale de confirmation)
- Composants Blade : `resources/views/components/` (`x-page-header`, `x-stat-card`, `x-money`,
  `x-statut-badge`, `x-empty-state`, `x-delete-button`, `x-form.input`, `x-form.select`…)
- JavaScript : `resources/js/modules/` (confirmations, formulaires, récapitulatif de commande,
  recherche/tri des tableaux, graphiques)

# Tests

```bash
php artisan test
```
