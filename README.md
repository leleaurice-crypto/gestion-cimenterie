# Gestion Cimenterie

Application web **Laravel 12** de suivi commercial pour un commercial en distribution de ciment : semis (camions), commandes des clients, paiements, créances et commissions, le tout organisé **mois par mois**.

Née d'un besoin réel : ne plus se perdre dans les calculs de ventes, de dettes clients et de commissions.

## Fonctionnalités

- **Périodes mensuelles** : on choisit un mois de travail et on passe au mois précédent / suivant d'un clic, sans quitter la page. Les 12 mois de l'année en cours sont créés automatiquement.
- **Tableau de bord** du mois : semis, commandes, sacs vendus (32.5 / 42.5), chiffre d'affaires, encaissé, reste à encaisser, montant banque, commissions, et la liste des clients qui doivent encore payer.
- **Semis** : chaque camion livré, avec les clients qu'il a servis et ses totaux.
- **Commandes** : ciment CPJ 32.5 et/ou 42.5, montant et commission **calculés en direct** pendant la saisie, prix pré-remplis avec ceux de la dernière commande, filtre par statut (payée, partielle, impayée).
- **Paiements** : paiements partiels ou complets ; la commission prélevée est proposée au prorata du montant payé ; aperçu du reste et du montant à verser en banque avant d'enregistrer.
- **Clients** : recherche, fiche client avec l'historique de toutes ses commandes et sa dette totale.
- **Contrôles** : impossible de payer plus que le reste dû, de prélever plus de commission que prévu, de supprimer un client ou un semi qui a des commandes, etc.

## Règles de calcul

Toutes les règles sont centralisées dans `app/Models/Commande.php`.

| Valeur | Calcul |
|---|---|
| Montant 32.5 | sacs 32.5 × prix du sac 32.5 (seulement si le type est coché) |
| Montant 42.5 | sacs 42.5 × prix du sac 42.5 (seulement si le type est coché) |
| **Montant total** | montant 32.5 + montant 42.5 |
| **Commission totale** | nombre total de sacs × commission par sac |
| Total payé | somme des paiements du client |
| **Reste à payer** | montant total − total payé |
| Commission prélevée | somme des commissions retenues sur les paiements |
| Commission restante | commission totale − commission prélevée |
| **Montant banque** | total payé − commission prélevée |

Statut d'une commande : **payée** quand le reste à payer est nul, **partielle** si une partie est payée, **impayée** sinon.

## Utilisation au quotidien

1. **Périodes** → choisir le mois de travail.
2. **Nouveau semi** → enregistrer le camion livré.
3. Depuis le semi, **Ajouter une commande** pour chaque client servi.
4. Depuis la commande, **Enregistrer un paiement** à chaque versement du client.
5. Le **tableau de bord** donne la situation du mois.

## Installation

Prérequis : PHP 8.2+, Composer, et SQLite ou MySQL.

```bash
git clone https://github.com/leleaurice-crypto/gestion-cimenterie.git
cd gestion-cimenterie
composer install
cp .env.example .env        # puis configurer la base (DB_CONNECTION, ...)
php artisan key:generate
php artisan migrate
php artisan serve           # http://127.0.0.1:8000
```

Données de démonstration (uniquement sur une base de test) :

```bash
php artisan db:seed --class=DemoSeeder
```

### Mise à jour d'une installation existante

```bash
git pull
composer install
php artisan migrate
php artisan commandes:recalculer --simuler   # affiche les montants qui seraient corrigés
php artisan commandes:recalculer             # applique les corrections
```

Pensez à mettre `APP_LOCALE=fr` dans votre `.env` pour avoir les messages d'erreur en français.

## Tests

```bash
php artisan test
```

Les tests (`tests/Feature/GestionCimenterieTest.php`) couvrent les calculs, les paiements, les contrôles de saisie et l'affichage de toutes les pages.

## Technologies

Laravel 12 · PHP 8.2+ · Blade · Bootstrap 5 · SQLite / MySQL · PHPUnit
