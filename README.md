# PlayCouple

Application de jeux entre amis ou en couple, développée en PHP et MySQL.

## Installation locale avec WAMP

1. Placez le dossier dans le répertoire `www` de WAMP.
2. Vérifiez les identifiants MySQL dans `config.php`. Les valeurs par défaut conviennent uniquement à une installation WAMP locale avec l'utilisateur `root` sans mot de passe.
3. Avant de lancer l'installation, définissez la variable d'environnement Windows `PLAYCOUPLE_ADMIN_PASSWORD` avec un mot de passe fort d'au moins 12 caractères, puis redémarrez Apache/WAMP.
4. Ouvrez `http://localhost/depot/setup.php`. Le compte administrateur créé utilise l'adresse `admin@playcouple.app` et le mot de passe défini à l'étape 3.
5. Ouvrez `http://localhost/depot/`.

Dans un salon, chaque joueur peut lancer une nouvelle carte ou changer l'ambiance et le type de jeu. Les réponses texte et vocales peuvent être modifiées ou supprimées par leur auteur; les vocaux sont envoyés automatiquement à l'arrêt de l'enregistrement.

Pour une installation déjà existante, ouvrez `setup.php` une fois afin d'ajouter les champs de manches et de modification des réponses.

Ne déployez pas cette configuration WAMP par défaut sur un serveur public. Configurez des identifiants MySQL dédiés et protégez ou retirez `setup.php` après l'installation.
