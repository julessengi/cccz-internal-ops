# CCCZ Automation Hub — Architecture technique

**Gate :** 3 — conception
**Statut :** proposition soumise à approbation
**Date :** 29 novembre 2026
**Périmètre :** plateforme distincte du site public, non déployée

> Ce document ne constitue pas une autorisation d’achat, de création de dépôt, de modification Docker, de DNS ou de production. Aucun service n’a été démarré, arrêté ou configuré pendant le Gate 3.

## 1. Résumé de décision

Créer un dépôt privé dédié `cccz-automation-hub`, séparé de `vitrine_czoo`, et concevoir une plateforme à deux environnements :

- **Local / development :** Docker Desktop sur Windows, n8n et PostgreSQL dédiés, Mailpit isolé, données synthétiques, accès en boucle locale.
- **Production :** hôte Linux à confirmer, n8n et PostgreSQL privés sur Docker Compose, reverse proxy HTTPS, sauvegardes chiffrées hors hôte et supervision.

PostgreSQL sert exclusivement à l’état interne de n8n. Il ne remplace pas le MySQL du site ou de la Newsletter et ne doit pas être partagé avec ceux-ci. L’accès éventuel aux données Newsletter est une intégration métier distincte, à autoriser et limiter séparément.

**Recommandation d’instance locale :** créer, après approbation, une instance dédiée `cccz-automation-n8n-dev` sur le port hôte `127.0.0.1:5680`. Ne pas promouvoir les instances personnelles existantes en production. Leur rationalisation est soumise au plan du document [CCCZ-N8N-TEST-INSTANCES-CONSOLIDATION](./CCCZ-N8N-TEST-INSTANCES-CONSOLIDATION.md).

**Production : NO-GO** tant que la capacité d’hébergement, le propriétaire DNS, l’authentification, les sauvegardes restaurables, le responsable opérationnel et les accès MySQL/SMTP ne sont pas confirmés.

## 2. État observé et limites de l’audit

### Éléments documentés

- Le dépôt courant est le site institutionnel, principalement HTML/CSS/JavaScript, avec PHP et MySQL.
- [Le Gate 1](../operations/CZOO_AUTOMATION_HUB_GATE1.md) décrit un Compose local du site vitrine avec PHP/Apache, MySQL 8.4 et Mailpit. Ce Compose n’est pas un modèle de production Automation Hub.
- La Newsletter utilise des endpoints PHP et la table `newsletter_subscribers` côté MySQL. Son transport local est Mailpit; l’envoi de production dépend des capacités cPanel et reste à confirmer.
- `workflows/cccz-dev/` contient actuellement `tsconfig.json` et des déclarations TypeScript générées, mais aucun workflow métier `.workflow.ts` n’a été trouvé lors de cet audit.
- Le worktree contient des changements locaux préexistants, notamment des éléments n8n-as-code non suivis. Ils ne sont ni déplacés, ni réécrits, ni utilisés comme preuve d’un environnement effectif.

### Éléments non vérifiés

Les cinq conteneurs n8n, leur contenu, version, volumes, clés, bases, réseaux et dépendances sont rapportés par le propriétaire, mais n’ont pas été inspectés en direct pendant ce Gate documentaire. De même, l’offre cPanel n’a pas été vérifiée pour Docker, services persistants, ports, reverse proxy, certificats, stockage et accès réseau.

Les noms exacts des variables, versions d’images, réglages n8n, types/versions de nodes et options PostgreSQL devront être validés sur la version retenue avant implémentation.

## 3. Architecture globale

```mermaid
flowchart LR
    P[Équipe CCCZ / responsables métier]
    GH[Git privé<br/>cccz-automation-hub]
    DEV[Poste Windows 10<br/>Docker Desktop]
    PROD[Hôte Linux de production<br/>à choisir et vérifier]
    DNS[DNS automation.ccclezoo.cd<br/>non configuré]

    P -->|conception, revue, approbation| GH
    GH -->|promotion contrôlée<br/>pas de déploiement automatique initial| PROD
    GH -->|développement et tests| DEV
    DNS -->|HTTPS après autorisation| PROD

    subgraph Local[Environnement local isolé]
        N8NL[n8n dev<br/>127.0.0.1:5680]
        PGL[(PostgreSQL dev<br/>réseau privé)]
        MAIL[Mailpit dev<br/>boucle locale]
        N8NL --> PGL
        N8NL --> MAIL
    end

    subgraph Production[Production proposée]
        RP[Reverse proxy Nginx<br/>80/443]
        N8NP[n8n production<br/>réseau privé]
        PGP[(PostgreSQL production<br/>réseau privé)]
        BACKUP[Stockage de sauvegarde chiffré<br/>hors hôte]
        MON[Supervision et alertes]
        RP --> N8NP
        N8NP --> PGP
        PGP --> BACKUP
        N8NP --> MON
    end

    DEV --> Local
    PROD --> Production
    P -->|UI restreinte; webhooks minimaux| RP
```

Le schéma représente une cible, non des services actuellement installés. En particulier, il ne démontre ni la résolution DNS ni la compatibilité cPanel.

## 4. Composants

| Composant | Local | Production cible | Règle |
|---|---|---|---|
| n8n | Instance de développement isolée | Instance dédiée | Version figée; aucun tag `latest`; aucun accès public direct au port interne. |
| PostgreSQL | Base exclusivement destinée à n8n | Base exclusivement destinée à n8n | Réseau privé; données persistantes; compte de service dédié; aucun port hôte publié. |
| Reverse proxy | Inutile pour un accès loopback local | Nginx proposé, après validation | Seul point d’entrée réseau public; TLS; route UI restreinte; routes webhook explicitement autorisées. |
| Mailpit | Instance propre au Hub | Absent | Capture SMTP locale seulement; jamais transport de production. |
| Git | Repository privé proposé | Source approuvée de promotion | Aucun secret ou export contenant des données personnelles. |
| Sauvegardes | Exercice local facultatif | PostgreSQL, données n8n et configuration, chiffrés hors hôte | La clé de chiffrement doit être conservée dans un emplacement séparé et contrôlé. |
| Monitoring | Contrôles de santé et tests | Disponibilité, erreurs, certificats, espace disque, sauvegardes | Les alertes ne déclenchent pas de réparation destructive automatique. |

### Réseaux logiques

- `automation-backend` : réseau privé entre n8n et PostgreSQL; PostgreSQL ne rejoint aucun réseau exposé.
- `automation-egress` : sortie réseau de n8n, nécessaire seulement aux API explicitement approuvées.
- `automation-proxy` : réseau d’entrée partagé uniquement entre le proxy et n8n en production.
- Mailpit local est joignable depuis n8n par le réseau de test; son interface d’administration reste liée à `127.0.0.1`.
- Le site CCCZ, son MySQL et le Hub ne partagent ni volume, ni réseau Docker, ni compte de service.

## 5. Environnement local

Le développement utilise un projet Compose indépendant et un nom de projet propre, une instance n8n vierge et un volume PostgreSQL neuf. La configuration complète reste à écrire après Gate 4; le document [Docker & Environnements](./CCCZ-AUTOMATION-DOCKER-ENVIRONMENTS.md) décrit cette conception sans fournir de Compose opérationnel.

Proposition de ports hôte, tous à valider avant implémentation :

| Service | Binding proposé | Raison |
|---|---|---|
| UI et endpoints n8n de test | `127.0.0.1:5680` → port applicatif interne | Éviter le port `5678` rapporté comme occupé par une instance personnelle; ne pas écouter sur toutes les interfaces. |
| PostgreSQL | Aucun port hôte | Accès n8n uniquement via le réseau privé du projet. |
| Mailpit UI | `127.0.0.1:8027` | Ne pas réutiliser les ports Mailpit du site ou d’autres tests. |
| Mailpit SMTP | `127.0.0.1:1027` si un client hôte doit l’utiliser; sinon aucun port hôte | SMTP accessible entre conteneurs sans exposition réseau inutile. |

Un contrôle de disponibilité des ports, réseaux et noms de volumes est obligatoire avant toute création. Les données de test sont synthétiques; les envois réels sont interdits.

## 6. Production cible et domaine

Le domaine demandé est `https://automation.ccclezoo.cd`. Il s’agit d’une cible, pas d’un domaine vérifié ou configuré.

1. Confirmer le propriétaire et l’administrateur DNS, l’adresse publique de l’hôte et le plan de retour arrière.
2. Demander à l’hébergeur cPanel si l’offre permet réellement Docker, des processus persistants, les volumes, le reverse proxy, les certificats, les ressources et les connexions sortantes requises.
3. Si cPanel ne fournit pas ces capacités, soumettre une option d’hébergement distincte à approbation. Aucun VPS n’est choisi, acheté ou configuré dans ce Gate.
4. N’ouvrir publiquement que 80/443 via le reverse proxy. PostgreSQL et le port n8n interne restent privés.
5. Restreindre l’éditeur n8n au VPN/allowlist ou à un contrôle d’accès approuvé. Les webhooks éventuels sont publiés route par route avec authentification, quotas et validation.
6. Utiliser un certificat valide et automatiser son renouvellement; tester le renouvellement avant production.

Le site public continue de fonctionner indépendamment. Une panne de n8n, PostgreSQL, DNS ou reverse proxy Automation ne doit pas interrompre le site vitrine.

## 7. Données, credentials et intégrations

- PostgreSQL ne sert qu’au stockage opérationnel interne de n8n.
- La clé `N8N_ENCRYPTION_KEY` est unique et stable par environnement. La perdre rend les credentials sauvegardés inutilisables; l’associer à une copie de base compromise réduit la protection.
- Les credentials SMTP, fournisseurs IA et systèmes CCCZ sont enregistrés dans le gestionnaire n8n après approbation, jamais dans Git, les JSON exportés, les exemples `.env`, les logs ou les prompts.
- Les variables de configuration sont distinctes par environnement. Les valeurs de production viennent d’un gestionnaire de secrets ou d’un mécanisme hors dépôt contrôlé.
- Une intégration MySQL Newsletter est optionnelle et distincte de PostgreSQL n8n. Elle est bloquée jusqu’à confirmation de l’accès distant/TLS, d’un compte dédié, des opérations et tables nécessaires, du consentement/désinscription et de l’approbation du responsable des données. Aucun DDL ni migration ne passe par n8n.
- Préférer une API métier contrôlée si elle existe ou peut être approuvée. Ne pas exposer MySQL publiquement pour contourner les limites de cPanel.

## 8. Webhooks, sécurité et audit

Un webhook n’est pas protégé par le caractère non devinable de son URL seul. Pour chaque endpoint :

- définir un propriétaire, une finalité, le producteur autorisé, le schéma et la classification des données;
- exiger HTTPS en production, une preuve d’origine/signature ou un secret rotatif approprié, des limites de taille/débit et une protection anti-rejeu selon le cas;
- valider les types, formats, limites et champs autorisés avant toute action;
- refuser par défaut et journaliser un identifiant de corrélation, sans corps complet ni secret;
- empêcher l’accès au panneau d’édition par les routes webhook publiques;
- rendre toute action qui envoie, publie, modifie ou supprime des données soumise à validation humaine, jusqu’à approbation d’un workflow précis.

Appliquer le moindre privilège aux utilisateurs n8n, PostgreSQL, SMTP, MySQL et fournisseurs IA. Interdire par défaut les nodes d’exécution shell, d’accès arbitraire au système de fichiers et les nodes communautaires non approuvés. Les contrôles détaillés figurent dans [Sécurité](../security/CCCZ-AUTOMATION-SECURITY.md).

## 9. Sauvegardes, surveillance et exploitation

- Sauvegarder PostgreSQL avec une méthode cohérente, les données binaires n8n si elles sont utilisées, les exports de workflows expurgés, les manifestes de versions et la configuration non secrète.
- Chiffrer avant transfert hors hôte. Garder la clé n8n et la clé de sauvegarde séparées des archives; limiter leurs custodians.
- Surveiller la santé HTTP, la connexion PostgreSQL, les erreurs/exécutions échouées, l’espace disque, les certificats et l’âge du dernier backup. Ne jamais journaliser de payload sensible.
- Envoyer les alertes via un canal de test en local et un canal approuvé en production; éviter les alertes qui contiennent le contenu de workflows ou credentials.
- Restaurer dans un environnement isolé avant toute reprise; valider UI, workflows et credentials sans exécuter d’actions métier.

Voir [Sauvegardes et restauration](../backups/CCCZ-AUTOMATION-BACKUP-RESTORE.md).

## 10. Évolution par étapes

```mermaid
flowchart LR
    G3[Gate 3<br/>Conception] --> G4[Gate 4<br/>Décisions et inventaire vérifiés]
    G4 --> L[Local isolé<br/>Compose et tests synthétiques]
    L --> P[Préproduction restreinte<br/>approbation sécurité]
    P --> W[Workflows métier pilotes<br/>validation humaine]
    W --> R[Revue de restauration<br/>RPO/RTO approuvés]
    R --> PROD[Production<br/>hébergement, DNS, autorisation]
    PROD --> SCALE[Échelle et supervision<br/>selon charge mesurée]
```

Commencer en mode simple : un n8n, un PostgreSQL, aucun mode queue/worker et aucun cluster. N’ajouter exécuteurs, workers, Redis, stockage objet, HA ou services supplémentaires que sur métriques, exigences de disponibilité et décision ADR. Les tâches de publication, finance, droits d’accès et envois en masse nécessitent une approbation humaine explicite.

## 11. Documents associés

- [Structure du repository](./CCCZ-AUTOMATION-REPOSITORY-STRUCTURE.md)
- [Docker & Environnements](./CCCZ-AUTOMATION-DOCKER-ENVIRONMENTS.md)
- [Sécurité](../security/CCCZ-AUTOMATION-SECURITY.md)
- [Sauvegardes et restauration](../backups/CCCZ-AUTOMATION-BACKUP-RESTORE.md)
- [Catalogue des workflows](../workflows/CCCZ-AUTOMATION-WORKFLOW-CATALOG.md)
- [Standards n8n](../workflows/CCCZ-N8N-DEVELOPMENT-STANDARDS.md)
- [Conception CCCZ-001](../workflows/CCCZ-001-WORKFLOW-ARCHITECT-DESIGN.md)
- [Rationalisation des instances](./CCCZ-N8N-TEST-INSTANCES-CONSOLIDATION.md)
- [Rapport Gate 1](../operations/CZOO_AUTOMATION_HUB_GATE1.md)
