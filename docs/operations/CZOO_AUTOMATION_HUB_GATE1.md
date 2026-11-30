# Audit technique — CZOO Automation Hub — GATE 1

**Date :** 19 novembre 2026  
**Statut :** rapport préparé — validation humaine requise  
**Périmètre :** audit en lecture seule du dépôt Newsletter, de Docker, des migrations MySQL, des dépôts GitHub visibles et proposition de structure/plan VPS.

> Aucune création GitHub, connexion à la base de production, migration, modification DNS, transfert ou déploiement n’a été effectué.

## 1. Résumé exécutif

Le dépôt courant est le site public CCCZ et son module Newsletter PHP/MySQL. Il contient une configuration Docker locale pour le site, MySQL et Mailpit, mais aucun n8n, PostgreSQL, reverse proxy, workflow d’automatisation ni outil de sauvegarde. Il ne doit pas devenir le dépôt Automation Hub.

Le dépôt à créer doit être indépendant et privé, avec n8n et PostgreSQL exclusivement pour l’orchestration et l’état n8n. La base métier Newsletter reste le MySQL cPanel existant. Les workflows ne doivent pas exécuter les migrations Newsletter.

La création sous le compte GitHub `centre-cccz` est une option cohérente au vu des dépôts visibles, mais le détenteur et le niveau de visibilité doivent être confirmés. Le compte est présenté comme un compte utilisateur GitHub, pas comme une organisation. Les permissions disponibles sur le dépôt courant ne démontrent pas un droit d’administration ou de création de dépôts.

## 2. Audit du projet Newsletter

### État observé
- Interface statique `actualites.html`; endpoints PHP dans `newsletter/`.
- PDO MySQL dans `db.php`; l’application se connecte au MySQL configuré, sans base PostgreSQL métier.
- `newsletter_subscribers` est définie par la migration `migrations/0004_newsletter_subscribers.sql`.
- Inscription et confirmation emploient des requêtes préparées; les jetons sont générés avec `random_bytes()` et conservés sous forme de hash.
- Le lien de confirmation est refusé après 24 heures à partir de `created_at`; le retrait demande un POST de confirmation.
- L’envoi courant s’appuie sur `mail()` et le transport PHP configuré par l’hébergement. SMTP/OpenAI n8n ne sont pas présents dans ce code.
- `.env` et `.env.docker` existent localement, sont ignorés par Git et ne sont pas suivis. Leurs valeurs n’ont pas été incluses dans cet audit.

### Points de vigilance
- Pas de limite de débit visible sur les inscriptions; le honeypot seul n’empêche pas l’abus automatisé.
- Le contrôle Origin à l’inscription ne rejette que les origines présentes et incorrectes; l’absence d’Origin est acceptée. À compléter avant une exposition plus large si le risque le justifie.
- La documentation [newsletter.md](./newsletter.md) décrit encore la création automatique de table dans `db.php` et suggère de configurer/modifier SPF, DKIM et DMARC. Ces affirmations ne constituent pas une procédure valable pour le nouvel objectif; aucun DNS ne doit être changé.
- La connexion MySQL de production et les droits effectifs de `ccclezoo_UserCZoo` n’ont pas été vérifiés. Les informations disponibles ne suffisent pas à confirmer l’hôte, TLS ni la liste des privilèges.
- L’intégration n8n devra recevoir uniquement les droits métier nécessaires sur la table Newsletter. Aucun droit DDL ni exécution de migration ne doit être accordé au workflow.

## 3. Audit Docker local

### Présent
- `compose.yaml` : service web PHP/Apache, MySQL 8.4 et Mailpit.
- `Dockerfile` : image PHP 8.4 Apache et extension PDO MySQL.
- `.env.docker.example` documente l’adresse de binding, l’application et les paramètres de base.
- Les ports web dépendent de `DOCKER_BIND_ADDRESS`; l’exemple choisit `127.0.0.1`.
- Les ports Mailpit 8025 et 1025 sont publiés sur `127.0.0.1`.
- Le service MySQL n’a pas de port publié sur l’hôte; les volumes locaux sont persistants.
- `.dockerignore` exclut les fichiers `.env*`, `compose.yaml`, les migrations et la documentation de l’image construite.

### Résultats et limites
- `docker compose --env-file .env.docker config --quiet` a terminé sans erreur.
- Le build, le démarrage des services, les journaux, les tests HTTP et la boîte Mailpit n’ont pas été exécutés pour ce GATE.
- Le tag Mailpit `latest` est mutable : en environnement Hub, fixer une version contrôlée et planifier ses mises à jour.
- La configuration est une préproduction du site, pas un modèle de déploiement n8n. Ne pas la copier en production ni réutiliser ses identifiants.

## 4. Audit des migrations MySQL

| Fichier | Portée observée | Risque / précaution |
|---|---|---|
| `0001_internal_schema.sql` | Création de 9 tables internes avec `CREATE TABLE` sans `IF NOT EXISTS` | Migration initiale non idempotente; ne pas relancer sur un schéma déjà créé. |
| `0002_content_media_events.sql` | 28 tables métier/liaison au plus d’après les blocs DDL; seeds de statuts/catégories; désactive puis réactive `FOREIGN_KEY_CHECKS` | Migration large; nécessite revue, sauvegarde et environnement compatible avant exécution. |
| `0003_seed_roles_permissions.sql` | Seeds de rôles, permissions et liaisons; `INSERT IGNORE`; bascule des contrôles FK | Modifie des données de référence, bien que réexécutable; sans rapport avec le module n8n. |
| `0004_newsletter_subscribers.sql` | `CREATE TABLE IF NOT EXISTS newsletter_subscribers` uniquement | Seule migration liée à la Newsletter; ne fait aucun seed ni changement aux autres tables. Exécution manuelle contrôlée, jamais par n8n. |

`db.php` ouvre maintenant PDO sans appeler automatiquement `initSchema()`, mais conserve une méthode privée qui contient encore des créations et seeds pour le portail. Sa suppression ou son remplacement est hors du périmètre de l’Automation Hub et doit être traité comme changement distinct, avec vérification des dépendances du site.

## 5. Dépôt GitHub proposé

Une recherche GitHub sous `centre-cccz` a retourné six dépôts visibles : deux publics (`vitrine_czoo`, `czoo`) et quatre privés (`ccczz-portal`, `ccc_le_zoo-2024`, `ENVIRONNEMENT-DE-BASE`, `ccclezoo_2026`). Le dépôt exact `CZOO-AUTOMATION-HUB` n’apparaît pas dans la recherche. Cela ne garantit ni sa disponibilité définitive ni l’autorisation de le créer.

**Proposition à confirmer :**
- Nom : `CZOO-AUTOMATION-HUB`.
- Propriétaire candidat : compte `centre-cccz`, sous réserve que ce soit le bon propriétaire institutionnel et que son administrateur autorise la création.
- Visibilité : privée, recommandée car le dépôt contiendra la configuration opérationnelle des intégrations. Ne jamais versionner les valeurs de secrets, même dans un dépôt privé.
- Dépôt séparé de `vitrine_czoo`; ne pas fusionner ni copier tout le site.

### Structure initiale proposée

```text
CZOO-AUTOMATION-HUB/
├── .github/workflows/       # validation statique/CI, sans déploiement automatique initial
├── compose/
│   ├── local/               # n8n + PostgreSQL pour Windows/Docker Desktop
│   └── production/          # services Linux; références de secrets seulement
├── proxy/
│   └── nginx/               # reverse proxy TLS, redirection et règles d’accès
├── n8n/workflows/           # JSON exportés, expurgés de secrets et données personnelles
├── scripts/                 # sauvegarde/restauration PostgreSQL et données n8n
├── tests/                   # validation JSON, configuration et tests de workflow
├── docs/                    # architecture, sécurité, exploitation, déploiement
├── .env.example             # noms des variables et valeurs vides/descriptives uniquement
└── README.md
```

Le Compose de production ne doit pas devenir une voie de déploiement automatique avant validation. Les fichiers d’exemple et tests ne doivent contenir ni fausse clé utilisable ni secret réel.

## 6. Architecture et sécurité proposées

- **Local :** Windows 10 + Docker Desktop, n8n et PostgreSQL locaux avec volumes locaux; tests sur données synthétiques, SMTP de test et clés propres au poste/environnement.
- **Production :** VPS Linux à confirmer, Compose, n8n, PostgreSQL et reverse proxy; environnements et secrets configurés indépendamment.
- PostgreSQL ne conserve que l’état n8n, ses workflows et ses références/credentials. Il ne remplace pas le MySQL Newsletter.
- Une clé `N8N_ENCRYPTION_KEY` distincte par environnement, produite et conservée par l’administrateur dans le stockage de secrets de l’environnement. Ne pas partager les clés local/production ou les écrire dans Git.
- Credentials SMTP, MySQL et OpenAI saisis directement dans n8n ou provisionnés par un mécanisme de secrets approuvé; aucun identifiant dans les exports JSON, le dépôt, les logs ou les rapports.
- MySQL : connexion TLS si prise en charge par cPanel; compte dédié, source réseau limitée si le fournisseur le permet, privilèges minimum sur les seules tables et opérations requises. Confirmer l’accès réseau distant, les certificats et les privilèges avec l’administrateur avant tout test.
- Interface n8n : authentification n8n activée, accès d’administration limité (VPN/allowlist si possible), cookies sécurisés derrière HTTPS; distinguer les routes UI des webhooks nécessaires.
- PostgreSQL et le port n8n interne ne doivent pas être publiés directement. Exposer uniquement 80/443 au reverse proxy; accès SSH limité selon la politique VPS. HTTPS obligatoire pour UI et webhooks, HTTP redirigé vers HTTPS.
- Sauvegardes chiffrées hors VPS de PostgreSQL et du volume/dossier de données n8n, rotation et durée de rétention approuvées, copie protégée de la clé de chiffrement, tests de restauration périodiques.
- Versions d’images fixées et mises à jour planifiées; contrôles CI pour la validité Compose et l’absence de secrets dans les JSON et exemples.

## 7. Plan DNS et VPS — sans action

1. L’administrateur fournit l’adresse IP publique stable du VPS et confirme le fournisseur DNS ainsi que les droits d’administration. **Aucune IP n’est déduite ou proposée dans ce rapport.**
2. Vérifier les enregistrements existants et le TTL; convenir d’une fenêtre de changement et d’un plan de retour arrière.
3. Après autorisation, créer l’enregistrement A `automation.ccclezoo.cd` vers l’IP confirmée. Ne créer d’AAAA que si le VPS dispose d’une IPv6 publique opérationnelle et autorisée.
4. Installer/configurer Nginx (ou Traefik si l’exploitation le choisit), publier uniquement les ports 80/443 et protéger SSH et l’accès administrateur.
5. Valider le routage, obtenir un certificat TLS valide, vérifier renouvellement et redirection HTTP→HTTPS.
6. Vérifier les webhooks HTTPS, l’authentification UI, l’accès MySQL sécurisé et la réception SMTP/OpenAI avec des comptes production fournis par les responsables.
7. Activer les sauvegardes chiffrées, puis exécuter un exercice de restauration avant toute exploitation.

Les étapes 3 à 7 sont bloquées jusqu’à validation explicite; aucune modification DNS/VPS n’a été effectuée.

## 8. Tests et état de validation

| Contrôle | Résultat observé |
|---|---|
| Configuration Compose locale | PASS — validation silencieuse terminée sans erreur |
| Fichiers `.env`/`.env.docker` ignorés et non suivis | PASS — règles Git confirmées; valeurs non affichées |
| Ports MySQL publiés dans Compose | Aucun mapping de port hôte observé |
| Ports Mailpit | Binding `127.0.0.1` observé |
| Build et démarrage Docker | NON EXÉCUTÉS |
| Tests fonctionnels Newsletter et workflows | NON EXÉCUTÉS |
| Connexion à MySQL/cPanel | NON EFFECTUÉE |
| Migration Newsletter | NON EFFECTUÉE |
| GitHub : création du dépôt | NON EFFECTUÉE |
| DNS, VPS, transfert ou déploiement | NON EFFECTUÉS |

## 9. Décisions demandées pour fermer GATE 1

1. Confirmer que le propriétaire GitHub doit être le compte `centre-cccz` ou indiquer l’organisation/compte institutionnel correct.
2. Confirmer la visibilité privée et la création du dépôt `CZOO-AUTOMATION-HUB`.
3. Confirmer le choix du reverse proxy (Nginx recommandé si déjà exploité; sinon décider Nginx/Traefik).
4. Fournir l’IP publique du VPS uniquement à l’étape de préparation DNS, sans la publier dans Git.
5. Confirmer la politique d’accès UI n8n (VPN/allowlist ou autre mécanisme institutionnel) et de sauvegarde/rétention.
6. Autoriser ou refuser explicitement la phase suivante après examen du présent rapport.

**GATE 1 : en attente d’approbation humaine.** Aucun travail de création du dépôt ou de mise en œuvre VPS/DNS ne commence avant cette approbation.
