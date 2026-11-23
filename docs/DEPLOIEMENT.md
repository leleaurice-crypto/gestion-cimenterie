# Mise en ligne sur alwaysdata (gratuit), clic par clic

Durée : environ 15 minutes. Remplacez partout `MONCOMPTE` par le nom de votre compte alwaysdata
(il apparaît en haut à gauche de l'espace d'administration, et dans l'adresse `MONCOMPTE.alwaysdata.net`).

Fichier à envoyer : `C:\xampp\htdocs\Lavarel-project\cimenterie-en-ligne.tar.gz`
(il contient tout : code, dépendances, fichiers compilés et script d'installation ; pas vos mots de passe).

---

## A. Dans l'espace d'administration alwaysdata (admin.alwaysdata.com)

**1. Base de données**
1. Menu de gauche : **Bases de données › MySQL**.
2. Onglet **Utilisateurs** : sur l'utilisateur `MONCOMPTE`, cliquez sur le crayon, choisissez un
   **mot de passe**, notez-le, **Enregistrer**.
3. Onglet **Bases de données** : **+ Ajouter une base de données**, nom : `cimenterie`
   (elle s'appellera `MONCOMPTE_cimenterie`). Donnez **tous les droits** à l'utilisateur `MONCOMPTE`. **Enregistrer**.

**2. Accès SSH**
1. Menu : **Accès distant › SSH**.
2. Crayon sur l'utilisateur `MONCOMPTE` : cochez **Activer la connexion par mot de passe**,
   choisissez un mot de passe, notez-le. **Enregistrer**.

**3. Version de PHP**
1. Menu : **Environnement** (ou **Web › Configuration › PHP**).
2. Choisissez une version **8.2 ou plus récente** (la plus récente proposée). **Enregistrer**.

**4. Le site**
1. Menu : **Web › Sites**.
2. Crayon sur le site `MONCOMPTE.alwaysdata.net`.
3. Type : **PHP**. Répertoire racine : `/cimenterie/public`. **Enregistrer**.

## B. Sur votre PC : envoyer et installer (3 commandes)

1. Touche **Windows**, tapez `cmd`, ouvrez **Invite de commandes**.
2. Copiez-collez, **une ligne à la fois** (Entrée après chacune) :

```
cd C:\xampp\htdocs\Lavarel-project
scp cimenterie-en-ligne.tar.gz MONCOMPTE@ssh-MONCOMPTE.alwaysdata.net:
ssh MONCOMPTE@ssh-MONCOMPTE.alwaysdata.net
```

   - À la première connexion, répondez `yes`.
   - Le mot de passe demandé est celui du **SSH** (étape A.2). Rien ne s'affiche pendant la frappe : c'est normal.

3. Vous êtes maintenant sur le serveur. Copiez-collez :

```
tar -xzf cimenterie-en-ligne.tar.gz && bash cimenterie/deploiement/installer.sh
```

4. Répondez aux questions :
   - nom de la base et utilisateur : appuyez simplement sur **Entrée** (valeurs proposées) ;
   - **mot de passe MySQL** : celui de l'étape A.1 ;
   - **votre e-mail** puis **un mot de passe** (8 caractères minimum) : ce seront vos identifiants
     de connexion à l'application.

5. Le message `=== Terminé ===` s'affiche. Tapez `exit` pour quitter.

Ouvrez **https://MONCOMPTE.alwaysdata.net** : la page de connexion apparaît.

## C. Installer sur le téléphone

- **Android (Chrome)** : ouvrez l'adresse, menu **⋮** › **Installer l'application**.
- **iPhone (Safari)** : bouton **Partager** › **Sur l'écran d'accueil**.

Pour un fichier **APK** : sur <https://www.pwabuilder.com>, saisissez l'adresse du site,
puis **Package for stores › Android** (gratuit ; publication Play Store facultative, 25 $).

---

## Mise à jour après une modification

Demandez un nouveau fichier `cimenterie-en-ligne.tar.gz`, puis refaites l'étape B avec, sur le serveur :

```
tar -xzf cimenterie-en-ligne.tar.gz && bash cimenterie/deploiement/installer.sh
```

Le script garde votre configuration et vos données ; il applique seulement les changements.

## En cas de problème

| Message | Solution |
|---|---|
| `Permission denied` à la connexion SSH | Vérifiez l'étape A.2 (connexion par mot de passe activée) et le mot de passe SSH. |
| `Access denied for user` pendant l'installation | Mauvais mot de passe MySQL : supprimez `cimenterie/.env` (`rm cimenterie/.env`) et relancez la commande de l'étape B.3. |
| `requires php >= 8.2` | Choisissez une version de PHP plus récente (étape A.3), puis relancez. |
| Page « 403 » ou « 404 » sur le site | Vérifiez le répertoire racine `/cimenterie/public` (étape A.4). |
| Page « 500 » | Sur le serveur : `tail -30 cimenterie/storage/logs/laravel.log`, puis envoyez-moi le résultat. |

## Sauvegardes

alwaysdata sauvegarde automatiquement fichiers et bases. Pour garder aussi une copie chez vous,
sur le serveur : `mysqldump -h mysql-MONCOMPTE.alwaysdata.net -u MONCOMPTE -p MONCOMPTE_cimenterie > sauvegarde.sql`,
puis sur le PC : `scp MONCOMPTE@ssh-MONCOMPTE.alwaysdata.net:sauvegarde.sql .`

### Sauvegarde Excel mensuelle (dans l'application)

Chaque mois, l'application crée une sauvegarde Excel de toutes les données (menu **Sauvegardes**,
réservé à l'administrateur) : elle se fait dès que l'administrateur ouvre l'application dans le mois.
Pour qu'elle se fasse même si personne ne se connecte, ajoutez une tâche planifiée dans alwaysdata
(**Avancé › Tâches planifiées**, type « Commande », le 1er de chaque mois) :

```
cd ~/cimenterie && php artisan sauvegarde:mensuelle
```

Téléchargez la sauvegarde de chaque mois et gardez-la sur votre PC ou une clé USB.
