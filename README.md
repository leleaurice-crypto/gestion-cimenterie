# Gestion Cimenterie

> Application web de suivi commercial pour un commercial en distribution de ciment : chiffre d'affaires, encaissements, créances, commissions et livraisons, mois par mois.

![Tableau de bord](docs/captures/tableau-de-bord.png)

## Le problème

Un commercial de cimenterie suit chaque mois des dizaines de commandes, de camions (semi-remorques) et de paiements clients. Sur papier ou sur tableur, il est difficile de savoir rapidement **combien a été vendu, combien a été encaissé, qui doit encore payer et quelle commission revient au commercial**.

## La solution

Gestion Cimenterie centralise toute l'activité et la présente dans un **tableau de bord par période mensuelle** :

- chiffre d'affaires, montant encaissé, reste à payer et montant en banque ;
- commissions totales, prélevées et restantes ;
- activité du mois : semis, commandes, clients servis, sacs vendus par type de ciment (CPJ 32.5 et CPJ 42.5) ;
- encaissement par semi, statut des paiements (payées, partielles, impayées) et suivi des livraisons ;
- clôture automatique du mois.

![Encaissements et statut des paiements](docs/captures/encaissements.png)

## Fonctionnalités

| Module | Ce qu'il permet |
|---|---|
| **Périodes** | Travailler mois par mois ; chaque donnée est rattachée à une période active |
| **Clients** | Ajouter, modifier et consulter les clients et leur historique de commandes |
| **Semis** | Enregistrer les camions / semi-remorques, leur date de livraison et leurs commandes |
| **Commandes** | Ciment CPJ 32.5 et CPJ 42.5, calcul automatique du montant et de la commission, statut payée / partielle / impayée |
| **Paiements** | Enregistrer les paiements clients et suivre le reste à payer |
| **Tableau de bord** | Indicateurs et graphiques de la période |

## Technologies

- **Back-end** : PHP 8.2, Laravel 12 (MVC, Eloquent, migrations, middleware de période)
- **Front-end** : Blade, Tailwind CSS 4, Vite
- **Base de données** : SQLite (configurable vers MySQL)

## Installation locale

```bash
git clone https://github.com/leleaurice-crypto/gestion-cimenterie.git
cd gestion-cimenterie
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Puis ouvrir http://localhost:8000.

## Comment ce projet a été construit

J'ai conçu cette application pour répondre à un besoin réel de suivi commercial, en m'appuyant sur des outils d'**intelligence artificielle générative** pour accélérer le développement. Ce projet fait partie de ma démarche : apprendre à concevoir des **agents IA** capables d'automatiser ce type de tâches pour les entreprises (par exemple, générer automatiquement le rapport mensuel ou relancer les clients avec impayés).

Les captures d'écran ont été recadrées pour ne pas montrer de données de clients.

## Auteur

**Aurice LELE MEKONGUET**, informaticien, titulaire d'un BTS en Génie logiciel. [Profil GitHub](https://github.com/leleaurice-crypto) · [leleaurice@gmail.com](mailto:leleaurice@gmail.com)
