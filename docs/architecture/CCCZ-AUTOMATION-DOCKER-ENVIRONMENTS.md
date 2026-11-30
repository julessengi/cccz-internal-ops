# CCCZ Automation Hub — Docker & Environnements

**Gate :** 3 — conception seulement
**Important :** aucun fichier Compose opérationnel n’est créé par ce document.

## 1. Objectifs

- Isoler l’Automation Hub du site vitrine, de son MySQL et de ses volumes.
- Fournir un environnement local reproductible, testable et sans envoi réel.
- Préparer une production Compose privée derrière un reverse proxy HTTPS, si un hôte compatible est approuvé.
- Conserver les données n8n et PostgreSQL de façon persistante, sauvegardée et restaurable.

## 2. Topologie de services proposée

| Service | Local | Production cible | Persistance / exposition |
|---|---|---|---|
| `n8n` | Image versionnée; URL locale `127.0.0.1:5680` | Image identique à la version testée | Volume n8n pour fichiers binaires si activés; port interne seul en production. |
| `postgres` | Version majeure supportée par la version n8n choisie | Même majeure testée; patch/digest figé | Volume de données dédié; aucun port hôte publié. |
| `mailpit` | Version figée et boîte de test isolée | Absent | SMTP interne; UI loopback seulement si opérateur en a besoin. |
| `nginx` | Absent ou proxy local non requis | Reverse proxy TLS | Seul service qui publie 80/443; configuration versionnée sans certificats privés. |
| `backup` | Script/exercice manuel ou planifié local | Tâche indépendante, privilèges limités | Écrit vers stockage chiffré hors hôte; ne supprime pas automatiquement les seules copies. |

Ne pas ajouter Redis, queue mode, workers, stockage objet ou haute disponibilité à la première version. Ces composants nécessitent des objectifs de capacité/disponibilité et une décision d’architecture.

## 3. Ports proposés

Ces ports sont des propositions à vérifier au Gate d’implémentation, pas des changements en cours.

| Usage | Binding local recommandé | Production |
|---|---|---|
| n8n UI / webhooks de test | `127.0.0.1:5680` → `5678` interne | Aucun mapping direct; reverse proxy uniquement |
| PostgreSQL | Aucun mapping hôte | Aucun mapping hôte |
| Mailpit UI | `127.0.0.1:8027` → port UI interne | Aucun service Mailpit |
| Mailpit SMTP | `127.0.0.1:1027` uniquement si nécessaire depuis l’hôte; sinon aucun mapping | Aucun service Mailpit |
| Nginx | Absent localement | Ports hôte 80/443 après approbation |

Le port 5678 est rapporté comme utilisé par une instance n8n personnelle, et Mailpit du site vitrine utilise 1025/8025. Il faut vérifier tous les bindings avant création; ne pas interrompre un autre projet pour libérer un port.

## 4. Réseaux et dépendances

- PostgreSQL rejoint seulement un réseau `automation-backend` interne.
- n8n rejoint `automation-backend` et un réseau de sortie contrôlé. En production, il rejoint aussi un réseau privé partagé avec Nginx.
- Nginx ne rejoint pas le réseau de base de données.
- Mailpit local ne reçoit du courrier que depuis le réseau local de développement.
- Le MySQL vitrine reste sur le réseau de son application; aucun `external: true`, volume partagé ou hostname transversal ne doit l’exposer à n8n.
- La base métier Newsletter n’est pas un service du Compose Automation. Son intégration future passe par une décision dédiée et un compte restreint.

`depends_on` seul ne prouve pas qu’un service est prêt. L’application doit attendre un healthcheck PostgreSQL réussi; les échecs de connexion doivent rester visibles et réessayables sans créer de doublons métier.

## 5. Volumes et stockage

Volumes nommés séparés :

- `automation-n8n-data` pour les fichiers gérés par n8n qui ne résident pas dans PostgreSQL;
- `automation-postgres-data` pour les fichiers de la base;
- aucun volume du site ou d’une instance personnelle monté dans le projet Hub.

Les sauvegardes ne sont pas des volumes de production : elles sont transférées vers un emplacement chiffré, distinct du disque de l’hôte. Ne pas versionner les répertoires de volume, fichiers binaires reçus ou backups.

Si les workflows n’utilisent jamais de données binaires, documenter explicitement la décision; s’ils en utilisent, la sauvegarde et la purge du stockage n8n font partie du runbook. Limiter les tailles de fichiers et valider le type du document avant ingestion.

## 6. Healthchecks et politique de redémarrage

Contrôles prévus, à valider contre les images sélectionnées :

- PostgreSQL : disponibilité via `pg_isready`, avec utilisateur/base de santé non privilégiés si possible.
- n8n : endpoint de santé local, plus vérification fonctionnelle distincte d’un simple démarrage du conteneur.
- Nginx : configuration valide avant reload et endpoint TLS vérifié.
- Backups : fichier présent, taille plausible, chiffrement et test de lecture/restore; un simple code de sortie ne prouve pas l’intégrité.

Politique de redémarrage raisonnable pour panne hôte, avec alertes et limites pour éviter une boucle silencieuse. Les scripts ne doivent pas masquer un healthcheck en échec.

## 7. Variables d’environnement

Les noms suivants sont des candidats de conception; leur compatibilité et disponibilité doivent être confirmées dans la documentation de la version n8n retenue.

| Variable / groupe | Rôle | Gestion |
|---|---|---|
| `DB_TYPE` | Sélection du backend PostgreSQL | Valeur non secrète; version n8n à vérifier |
| `DB_POSTGRESDB_HOST`, `DB_POSTGRESDB_PORT`, `DB_POSTGRESDB_DATABASE`, `DB_POSTGRESDB_USER` | Connexion interne n8n → PostgreSQL | Référence non secrète; base/service dédié |
| `DB_POSTGRESDB_PASSWORD` | Mot de passe DB n8n | Secret distinct par environnement |
| `N8N_ENCRYPTION_KEY` | Chiffrement des credentials enregistrés | Secret stable, unique par environnement, sauvegardé séparément |
| `N8N_HOST`, `N8N_PORT`, `N8N_PROTOCOL` | URL interne et binding | Local/production distincts |
| `N8N_EDITOR_BASE_URL`, `WEBHOOK_URL` | URLs externes reconnues par n8n | HTTPS public en production seulement |
| `N8N_PROXY_HOPS` | Nombre de proxies de confiance | Définir selon le chemin réseau réel, pas par défaut |
| `N8N_SECURE_COOKIE` | Cookies sécurisés | Activé derrière HTTPS; exception locale HTTP limitée à loopback |
| `N8N_ENFORCE_SETTINGS_FILE_PERMISSIONS` | Permissions du fichier de configuration | Activer si supporté par l’image |
| `EXECUTIONS_DATA_*` / paramètres d’élagage | Rétention des données d’exécution | Régler selon classification et politique approuvée |
| `TZ` | Fuseau horaire planifié | Europe/Kinshasa à confirmer pour l’usage métier; éviter les horaires ambigus |
| `N8N_DIAGNOSTICS_ENABLED` | Diagnostics/telemetry | Décision documentée avant tout envoi externe |

Les secrets ne sont pas saisis dans un fichier versionné. Localement, `.env.local` est ignoré et généré à partir d’un exemple vide; en production, préférer le magasin de secrets de la plateforme ou un fichier hors dépôt aux permissions strictes. Les secrets ne sont jamais affichés dans les sorties Compose ou les journaux partagés.

## 8. Images et mises à jour

- Interdire `latest` et les tags flottants.
- Fixer l’image n8n à une version et, pour les environnements sensibles, à un digest après revue.
- Fixer PostgreSQL sur une majeure compatible avec n8n; tester les mises à jour mineures et de sécurité en local avant production.
- Déployer d’abord une copie non productive et sauvegarder avant toute mise à jour; ne pas laisser l’image effectuer une migration non testée sur la seule production.
- Maintenir n8n et ses nodes communautaires au minimum nécessaire. Les nodes approuvés doivent être inventoriés et leur compatibilité mise à l’épreuve.
- Ne pas installer de package/extension dans cette phase documentaire.

## 9. Mailpit et séparation des environnements

**Local uniquement :** n8n envoie vers Mailpit via le hostname de service et le port SMTP interne. Le port UI est lié au loopback. Aucun secret SMTP de production n’est disponible dans les tests. Les workflows de campagne sont désactivés ou reçoivent uniquement des destinataires de test.

**Production :** Mailpit est absent. Le transport réel passe par un fournisseur SMTP/API approuvé, stocké dans les credentials n8n de production. Le workflow applique listes autorisées, consentement, désinscription, limites et validation humaine.

Les clés, comptes, endpoints, URLs et bases de chaque environnement sont distincts. Aucune sauvegarde de production n’est restaurée dans la machine de développement sans procédure d’anonymisation et autorisation.

## 10. Stratégie de migration

1. Vérifier version Docker/Compose, mémoire/disque, ports, DNS, capacités d’hébergement et contrôles d’accès.
2. Créer le dépôt et les fichiers Compose locaux uniquement après approbation; aucune ressource existante n’est remplacée.
3. Démarrer n8n et PostgreSQL dédiés, créer une clé locale, valider healthchecks et sauvegarde/restauration synthétique.
4. Ajouter les workflows inactifs en local et tester avec fixtures et Mailpit.
5. Geler une version approuvée, sauvegarder, comparer n8n/PG et effectuer l’import sur préproduction isolée.
6. Exécuter des tests de permissions, webhooks, erreurs, reprise et restauration; faire signer le responsable métier et le responsable sécurité.
7. Préparer séparément la cible Linux, reverse proxy, certificats et sauvegardes; obtenir approbation de production et DNS avant toute publication.
8. Revenir à la version précédente selon un runbook approuvé si migration ou test échoue; ne pas restaurer par-dessus sans sauvegarder l’état courant.

Les workflows exportés peuvent être portables; les credentials, IDs, expressions pointant vers des hôtes et paramètres d’environnement doivent être revus manuellement à chaque environnement. La migration PostgreSQL concerne l’état interne de n8n et ne doit jamais exécuter les migrations MySQL de la vitrine.
