# CCCZ Automation Hub — Structure du repository

**Gate :** 3 — proposition, dépôt non créé
**Repository cible :** `cccz-automation-hub` (privé, propriétaire institutionnel à confirmer)
**Source de travail :** aucun fichier de ce document ne doit être confondu avec une autorisation de création GitHub.

## 1. Principes

- Créer un dépôt séparé du site `vitrine_czoo`; ne pas en faire un sous-dossier de ce dernier.
- Séparer les sources n8n, exports générés, documentation, tests, configuration et données opérationnelles.
- Versionner les définitions de workflows et manifestes, jamais les secrets, données de production, fichiers `.env`, backups ou exécutions.
- Garder les fichiers Compose comme code révisable, avec variantes local/prod distinctes; cette arborescence est une proposition et ne crée aucun fichier opérationnel.
- Ne pas gérer manuellement les tables internes de n8n comme si elles étaient un schéma métier.

## 2. Arborescence proposée

```text
cccz-automation-hub/
├── README.md
├── AGENTS.md
├── .gitignore
├── .env.example
├── .github/
│   ├── CODEOWNERS
│   ├── pull_request_template.md
│   └── workflows/
│       ├── docs-and-lint.yml
│       ├── workflow-validation.yml
│       └── secret-scan.yml
├── compose/
│   ├── local/
│   │   ├── compose.yaml
│   │   └── README.md
│   └── production/
│       ├── compose.yaml
│       └── README.md
├── config/
│   ├── environments.example.yaml
│   ├── monitoring/
│   └── policies/
├── proxy/
│   └── nginx/
│       ├── README.md
│       └── templates/
├── workflows/
│   ├── CCCZ-001-workflow-architect/
│   │   ├── CCCZ-001.workflow.ts
│   │   ├── README.md
│   │   ├── tests/
│   │   └── exports/              # JSON expurgé, généré après revue
│   ├── CCCZ-002-newsletter-registration/
│   └── ...
├── schemas/
│   ├── webhook/
│   └── reports/
├── tests/
│   ├── fixtures/                 # données synthétiques uniquement
│   ├── contracts/
│   ├── security/
│   └── integration/
├── scripts/
│   ├── powershell/
│   │   ├── Test-Prerequisites.ps1
│   │   ├── Backup-Local.ps1
│   │   ├── Restore-Test.ps1
│   │   └── Export-Workflows.ps1
│   └── README.md
├── database/
│   ├── README.md                 # PostgreSQL interne n8n : sauvegarde/maintenance
│   └── app-data/                 # uniquement si un stockage métier est approuvé
├── monitoring/
│   ├── README.md
│   ├── healthchecks/
│   └── alerts/
├── backups/
│   ├── README.md                 # procédures seulement; aucune archive versionnée
│   └── .gitkeep                  # facultatif, jamais de backup réel
└── docs/
    ├── architecture/
    ├── security/
    ├── backups/
    ├── workflows/
    ├── operations/
    └── decisions/
```

`database/app-data/` n’est pas PostgreSQL n8n. Il ne doit être ajouté que si un besoin métier distinct, propriétaire des données et schéma approuvés le justifie. Les données de newsletter, événement ou contact restent dans le système institutionnel autorisé; aucun miroir ne doit apparaître par défaut.

## 3. Où se trouve la source de vérité d’un workflow ?

1. Une définition `.workflow.ts` dans le dossier du workflow est la source de conception/versionnement lorsqu’un outillage n8n-as-code approuvé est utilisé.
2. L’export JSON est une représentation n8n révisable, expurgée des valeurs de credentials, données d’exécution et payloads personnels. Il est généré après validation; il ne remplace pas la source TypeScript.
3. L’état en direct de n8n est un environnement d’exécution, pas la seule copie du workflow.
4. Les IDs, noms de credentials et liens aux environnements sont des métadonnées; aucune valeur secrète de credential n’est exportée.
5. Les nodes et versions de node doivent être validés contre la version n8n du profil cible avant import/push.

Les stubs existants dans `workflows/cccz-dev/` du dépôt vitrine ne sont pas le repository Automation Hub définitif. Leur statut réel doit être résolu après Gate 3, sans copier ni déplacer des données locales non auditées.

## 4. Scripts PowerShell

Les scripts sont nommés `Verbe-Nom.ps1`, documentés, idempotents lorsque possible et conçus avec `-WhatIf`/mode lecture seule pour toute action potentiellement destructive. Ils doivent :

- vérifier les ports, versions et Docker Desktop sans démarrer de service à l’insu de l’opérateur;
- exiger une confirmation explicite pour démarrer/arrêter Compose;
- prendre une sauvegarde vérifiable avant toute opération de remplacement;
- employer des arguments sûrs et des entrées STDIN/secret store pour les secrets;
- contrôler les codes de sortie et journaliser des métadonnées sans credentials ni contenu personnel;
- ne jamais supprimer des volumes par `down -v`, glob ou nom de projet non vérifié;
- distinguer `Test`, `Backup`, `Restore` et `Deploy`; aucun script local ne doit déployer en production par défaut.

Les scripts d’exploitation et de test utilisent une version déclarée de PowerShell (Windows PowerShell 5.1 ou PowerShell 7 à choisir) et ne doivent pas dépendre de chemins absolus de poste.

## 5. Conventions de nommage

| Objet | Convention | Exemple |
|---|---|---|
| Workflow | ID stable `CCCZ-NNN`, titre lisible | `CCCZ-002 — Newsletter Registration & Confirmation` |
| Dossier/fichier | ID + kebab-case | `CCCZ-002-newsletter-registration/CCCZ-002.workflow.ts` |
| Node | action + objet métier, verbe explicite | `Validate Consent`, `Create Pending Subscriber` |
| Credential | environnement + système + usage + identifiant | `DEV / SMTP / Mailpit / Newsletter` |
| Variable | nom n8n/documenté, une valeur par environnement | `N8N_ENCRYPTION_KEY` |
| Test | workflow + cas + résultat attendu | `CCCZ-002-invalid-consent-rejected` |
| Export | ID + version du workflow + date de génération contrôlée | `CCCZ-002-v1.2.0.json` |
| Branche Git | type/scope concis | `feature/cccz-002-double-opt-in` |

Les noms de credentials ne contiennent ni adresse, ni mot de passe, ni token. Les variables de production utilisent les noms prescrits par n8n et les services, après vérification documentaire de leurs versions.

## 6. Git, revues et releases

- Dépôt privé recommandé; administrateurs nommés et accès nominatif/MFA selon les capacités GitHub approuvées.
- Branches protégées; pull request obligatoire, revue par propriétaire métier pour le workflow et par responsable technique/sécurité selon le risque.
- Commits cohérents, historiques lisibles, tags de release; pas de force-push sur les branches protégées.
- CI initiale : lint Markdown/TypeScript, validation statique des workflows, scan de secrets, tests de contrats avec fixtures synthétiques. CI n’accède à aucune production.
- Pas de déploiement automatique initial. La promotion est une procédure séparée, approuvée et journalisée.
- Toute modification d’effet métier (envoi, écriture, accès ou publication) augmente le niveau de revue et exige des scénarios de rollback/idempotence.
- Les JSON de workflow ne doivent pas être considérés comme sûrs simplement parce qu’ils sont dans un dépôt privé.

## 7. Éléments exclus du Git

`.env`, `.env.*` réel, clés n8n, exports credentials, dumps PostgreSQL, volumes, logs, exécutions, fichiers utilisateurs, documents confidentiels, données de newsletter/événements et backups. `.env.example` ne contient que des noms de variables et des valeurs fictives non authentifiables.

Le scan CI et la revue humaine doivent vérifier ces exclusions avant chaque release.
