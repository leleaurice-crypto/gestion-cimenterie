#!/bin/bash
# Installation (ou mise à jour) de Gestion Cimenterie sur alwaysdata.
# Utilisation, depuis le dossier du projet sur le serveur : bash deploiement/installer.sh
set -e
cd "$(dirname "$0")/.."

COMPTE="$(whoami)"
echo
echo "=== Gestion Cimenterie : installation sur ${COMPTE}.alwaysdata.net ==="
echo

if [ ! -f .env ]; then
    read -r -p "Nom de la base MySQL [${COMPTE}_cimenterie] : " BASE
    BASE=${BASE:-${COMPTE}_cimenterie}
    read -r -p "Utilisateur MySQL [${COMPTE}] : " UTILISATEUR
    UTILISATEUR=${UTILISATEUR:-$COMPTE}
    read -r -s -p "Mot de passe MySQL : " MOTDEPASSE
    echo

    cp .env.example .env
    # Valeurs de production (le mot de passe est écrit tel quel, entre apostrophes).
    php -r '
        $c = file_get_contents(".env");
        $valeurs = [
            "APP_ENV" => "production",
            "APP_DEBUG" => "false",
            "APP_URL" => "https://".$argv[1].".alwaysdata.net",
            "LOG_LEVEL" => "error",
            "DB_HOST" => "mysql-".$argv[1].".alwaysdata.net",
            "DB_DATABASE" => $argv[2],
            "DB_USERNAME" => $argv[3],
            "DB_PASSWORD" => "'"'"'".$argv[4]."'"'"'",
        ];
        foreach ($valeurs as $cle => $valeur) {
            $c = preg_replace_callback("/^".$cle."=.*$/m", fn () => $cle."=".$valeur, $c);
        }
        file_put_contents(".env", $c);
    ' "$COMPTE" "$BASE" "$UTILISATEUR" "$MOTDEPASSE"

    php artisan key:generate --force
    PREMIERE_INSTALLATION=1
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R u+rwX storage bootstrap/cache

php artisan config:clear
php artisan migrate --force

if [ -n "$PREMIERE_INSTALLATION" ]; then
    php artisan db:seed --force
    echo
    echo "--- Création de votre compte de connexion ---"
    read -r -p "Votre adresse e-mail : " EMAIL
    php artisan utilisateur:creer "$EMAIL" --nom="Administrateur" --admin
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo
echo "=== Terminé. Ouvrez https://${COMPTE}.alwaysdata.net ==="
