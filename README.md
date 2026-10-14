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

## Gestion des semis (bordereaux de livraison)

- Un semi correspond à un bordereau de livraison de la cimenterie : numéro du bordereau, date,
  client au nom duquel il est établi (choisi dans la liste des clients), types et quantités de ciment,
  prix cimenterie du sac par type et destination
- La cimenterie ne connaît que le client du bordereau : le ciment peut être distribué à ce client et/ou
  à d'autres (une commande par client servi), le bordereau reste au nom de son titulaire
- Attribution d'une période ; suivi des commandes liées à chaque semi

## Rapport mensuel

- Menu « Rapport mensuel » : aperçu et fichier Excel (.xlsx) du suivi des ventes remis à la cimenterie,
  une ligne par bordereau du mois (client du bordereau, contact, date, n° du B.L, tonnes, types, destination,
  prix, montant = sacs × prix cimenterie), total des sacs et des tonnes, objectif et pourcentage de
  réalisation, notes et remarques
- Nom de la cimenterie, destination et prix proposés par défaut : `config/cimenterie.php`
  (`CIMENTERIE_NOM`, `CIMENTERIE_DESTINATION` dans `.env`)

## Gestion des commandes

- Gestion du ciment CPJ 32.5 et CPJ 42.5
- Calcul automatique du montant total
- Calcul des commissions
- Suivi du statut :

  - Payée
  - Partielle
  - Impayée

## Gestion des paiements

- Enregistrement des paiements clients (sur la commande, ou directement à la création de la commande)
- Suivi du reste à payer
- N° de BV (bordereau de versement bancaire) facultatif avec chaque paiement : montant déposé à la banque,
  boutons « Déposer la part cimenterie » (le commercial garde sa commission) ou « Déposer tout »

## Compte cimenterie (BV)

- La cimenterie ne connaît que les paiements sur bordereaux (semis) : un BV paie le bordereau sur lequel il est
  déposé, quel que soit le client qui a payé (le ciment du bordereau de SKZ payé par FONKOU paie SKZ)
- BV saisis avec un paiement client ou directement sur la fiche du bordereau (dépôt regroupé)
- Un BV qui dépasse ce que doit son bordereau devient un avoir qui paie les livraisons suivantes, dans l'ordre
  chronologique (report recalculé, jamais saisi)
- Fiche bordereau : dû, BV, reports d'avoir, reste, statut (soldé, partiel, non soldé) ; colonne « Cimenterie »
  dans la liste des semis ; colonnes « N° du BV bancaire » et « Mode achat » du rapport mensuel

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
- Versement supérieur à la dette : la part nécessaire solde la commande, l'excédent devient une avance du client.
- Chargement des semis : types de ciment transportés et sacs par type ; une commande ne peut pas dépasser
  le stock restant du semi pour chaque type (les semis non renseignés sont signalés « À compléter »).
- Prix de vente d'un sac = prix cimenterie du bordereau + commission par sac : on saisit la commission,
  le prix se calcule (corriger le prix cimenterie d'un bordereau recalcule ses commandes).
  Part cimenterie d'une commande = sacs × prix cimenterie = montant total − commission.
- Règle « la cimenterie d'abord » : le paiement d'un client couvre d'abord la part cimenterie de sa commande,
  le surplus est la commission encaissée (rien n'est saisi à la main).
- Commissions masquées par défaut (écrans, export ; la commission par sac reste saisie dans la commande) : bouton cadenas de la barre supérieure,
  confirmation du mot de passe, affichage pendant 5 minutes. Elles ne sont jamais imprimées.
- Menu « Privés » (mot de passe exigé) : caisse toutes périodes (encaissé auprès des clients − versé à la
  cimenterie = argent en main, dont à verser, avances des clients et commission), reste dû et avoir chez la
  cimenterie ; commission calculée, encaissée, reste et pourcentage par commande.
- Export CSV (Excel) des commandes de la période, impression d'une commande
- Clients et semis protégés contre la suppression tant qu'ils ont des commandes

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
