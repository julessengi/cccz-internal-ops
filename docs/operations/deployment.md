# Déploiement

## État actuellement observé

Le site est hébergé sur cPanel et la base de production déclarée est `ccclezoo_CZoo`. `db.php` lit les variables d'environnement et, si elles ne sont pas déjà définies par le serveur, charge le fichier `.env` situé un niveau au-dessus de `DOCUMENT_ROOT`. Sur un hébergement cPanel classique dont la racine publique est `public_html`, placer le fichier dans le dossier parent de `public_html`.

## Points à confirmer

- nom d'hôte MySQL indiqué dans cPanel,
- accès FTP/SSH ou gestionnaire d'hébergement,
- pipeline CI/CD,
- stratégie de backup,
- environnement de staging.

## Configuration des secrets sur cPanel

1. Dans le gestionnaire de fichiers cPanel, repérer `DOCUMENT_ROOT` du domaine et placer `.env` dans son dossier parent, jamais dans le dossier public.
2. Renseigner `APP_ENV=production`, `APP_URL`, `DB_HOST`, `DB_NAME=ccclezoo_CZoo`, `DB_USER`, `DB_PASS` et `DB_CHARSET=utf8mb4`. Utiliser l'hôte MySQL fourni par cPanel ; ne pas supposer qu'il est `localhost`.
3. Accorder à l'utilisateur MySQL les privilèges requis sur `ccclezoo_CZoo`.
4. Vérifier les permissions du fichier afin qu'il soit lisible par PHP, sans l'exposer aux autres utilisateurs de l'hébergement.
5. Ne pas copier le vrai fichier `.env` dans le dépôt et ne pas envoyer son contenu dans un ticket ou une conversation.
6. Après configuration, tester le site avec une requête qui utilise la base et consulter les journaux d'erreur cPanel en cas d'échec. Ne pas lancer de migration sur la production sans sauvegarde et vérification du schéma.

## Préproduction Docker sur le réseau local

Le dépôt inclut un environnement de préproduction destiné à un ordinateur du Centre avec Docker Desktop. Il sert le site PHP/Apache sur le port `8080` et utilise un conteneur MySQL isolé avec un volume persistant. Il ne se connecte pas à `ccclezoo_CZoo` et ne publie pas le port MySQL.

1. Installer et démarrer Docker Desktop sur l'ordinateur qui hébergera la préproduction.
2. Copier `.env.docker.example` en `.env.docker`. Garder les mots de passe de développement distincts des identifiants cPanel et les remplacer.
3. Garder `DOCKER_BIND_ADDRESS=127.0.0.1` pour un test sur l'ordinateur hôte. Pour le partage local, remplacer cette valeur par l'adresse IPv4 privée de l'ordinateur (visible avec `ipconfig`), et s'assurer que le réseau Windows est configuré en profil privé.
4. Depuis la racine du dépôt, démarrer la préproduction : `docker compose --env-file .env.docker up --build -d`.
5. Si Windows Firewall bloque l'accès, créer sur l'ordinateur hôte une règle entrante TCP `8080`, profil **Privé** uniquement et source limitée au sous-réseau local. Les collaborateurs ouvrent `http://<adresse-IPv4-privée>:8080`.
6. Vérifier l'état avec `docker compose --env-file .env.docker ps`; consulter les erreurs avec `docker compose --env-file .env.docker logs web db`.

Mettre à jour après un changement du dépôt avec `git pull`, puis relancer `docker compose --env-file .env.docker up --build -d`. Arrêter sans supprimer les données avec `docker compose --env-file .env.docker down`. Le volume MySQL survit à cette commande ; `down -v` le supprime et efface les données locales de préproduction. Ne jamais copier le `.env` de production dans `.env.docker`.

Ce service rend l'application accessible sur le réseau local ; il ne fournit pas de gestion collaborative des fichiers, un serveur Git, ni des agents IA. Les contributions au code restent gérées par GitHub et ses branches/PR. Ne pas transférer cette configuration telle quelle sur cPanel ou sur Internet.

La préproduction utilise HTTP sans chiffrement : rester sur un réseau privé de confiance et n'y saisir que des données de test, jamais des données personnelles réelles ni des mots de passe de production.

## Messagerie de préproduction

Le service Mailpit est ajouté à `compose.yaml` pour capturer les messages émis par PHP en développement. Son interface est disponible sur `http://127.0.0.1:8025` et son port SMTP est lié à localhost uniquement. Il ne doit pas être exposé à Internet ni être utilisé pour la production. Voir `docs/operations/newsletter.md` pour le parcours de test et la configuration cPanel.

## Recommandation

Conserver une stratégie de déploiement simple, documentée et reproductible, sans sur-architecture :

- environnement unique de production,
- scripts simples de publication,
- validation des pages critiques,
- logs et rollback documentés.
