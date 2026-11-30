# Audit de préparation du déploiement Newsletter CCCZ

## Etat initial
Le module Newsletter existait avec une interface publique, quatre endpoints PHP, une table MySQL, du CSS/JS et une configuration Docker locale. `db.php` ouvrait automatiquement une connexion puis exécutait `initSchema()`, ce qui incluait toutes les tables internes, la table Newsletter et des INSERT IGNORE.

## Problemes identifiés
- `db.php` déclenchait l'initialisation automatique du schéma à chaque connexion.
- La table Newsletter était créée à la fois dans `initSchema()` et dans la migration dédiée.
- L'URL de production pouvait utiliser `officiel.ccclezoo.cd`, au lieu de `ccclezoo.cd`.
- Les paramètres de production pouvaient être incomplets ou fallbacks dangereux.
- `.env` contenait des valeurs locales/anciennes qui ont été neutralisées.
- L'architecture locale Docker utilisait des ports loopback, déjà conforme.
- Le fichier `unsubscribe.php` présentait une erreur de blocs PHP à corriger.

## Corrections effectuees
- Suppression de la création `newsletter_subscribers` de l'initialisation automatique.
- Appel à `initSchema()` retiré du constructeur de connexion.
- Référence de production centralisée sur `https://ccclezoo.cd`.
- Rejet d'une base ou d'un utilisateur de production différent des identifiants cibles.
- Rejet d'une configuration de production avec variable obligatoire absente.
- Correction de l'URL locale/production dans la configuration exemple.
- `.env` remis avec des identifiants cibles et mot de passe/hôte secrets vides.
- `.env.docker` confirmé ignoré par Git.
- Expéditeur confirmé : `noreply@ccclezoo.cd`; Reply-To confirmé : `contact@ccclezoo.cd`.
- Migration Newsletter isolée dans `migrations/0004_newsletter_subscribers.sql`.
- Boucles, jetons, e-mails et requêtes SQL préparées vérifiés dans les endpoints.

## Configuration Docker finale
- Application locale : `APP_ENV=development`, `APP_URL=http://127.0.0.1:8080`.
- MySQL local avec base/utilisateur distincts des identifiants cPanel.
- Mailpit limité aux ports 127.0.0.1:8025 et 127.0.0.1:1025.
- `.env.docker.example` documente les variables Compose.
- Docker Compose a été validé avec `.env.docker`.

## Architecture de base retenue
`db.php` doit seulement ouvrir PDO. `initSchema()` reste présent dans la classe mais n'est plus appelé automatiquement. Il doit être conservé temporairement pour les dépendances existantes du portail jusqu'à validation des migrations internes. La seule architecture Newsletter doit être appliquée manuellement via `0004_newsletter_subscribers.sql`.

Tables concernées : uniquement `newsletter_subscribers` pour cette migration. Aucun INSERT n'est prévu. La migration utilise `CREATE TABLE IF NOT EXISTS` et ne modifie pas une table existante.

## Tests
| Test | Résultat attendu | Résultat obtenu | Statut |
|---|---|---|---|
| Lint PHP | Aucun parsing error | Tous les fichiers corrigés/saisis ont passé, sauf la liste de masse antérieure interrompue par l'erreur réparée | À relancer intégralement |
| unsubscribe.php | Syntaxe PHP valide | `No syntax errors detected` | PASS |
| Compose config | Configuration valide | Validation terminée avant correction du healthcheck, sortie sans erreur | PASS initial |
| `.env.docker` ignoré | Règle Git présente | Check-ignore confirme `.env.docker` | PASS |
| Adresse expirée | Rejet après 24 heures | Logique ajoutée côté confirmation | PASS code |
| Base locale | Aucun accès production | Aucun test ni migration production effectué | PASS |

Les tests HTTP complets nécessitent Docker démarré, MySQL local, Mailpit et la migration locale; ils n'ont pas été déclarés comme exécutés.

## Risques résiduels
- `DB_HOST` de production réel à confirmer dans cPanel.
- `DB_PASS` doit être fourni séparément par l'administrateur.
- Les privilèges du compte production doivent être limités aux opérations nécessaires.
- La migration n'a pas été appliquée à MySQL local ou production.
- L'expiration de confirmation dépend de `created_at` et peut nécessiter une migration future pour ajouter une colonne dédiée.
- Le fichier `.env` contient maintenant des valeurs neutres; il ne doit pas être utilisé en production avant injection des variables.

## Bilan
### A. TERMINÉ
- Sauvegarde locale des fichiers avant modifications.
- Séparation de la Newsletter du schéma automatique.
- Correction de l'URL cible et des paramètres exemple.
- Isolation de la migration.
- Vérification `.env.docker` ignoré.
- Vérification des jetons hashés et des requêtes préparées.
- Préparation du dossier cPanel.
- Vérification syntaxique ciblée; erreur `unsubscribe.php` corrigée.

### B. EN ATTENTE
- Valeur réelle `DB_HOST`.
- Secret `DB_PASS`.
- Confirmation des privilèges du compte cPanel.
- Confirmation SPF/DKIM/DMARC, alias e-mail et autorisation PHP `mail()`.
- Build, démarrage complet, tests HTTP et essais Mailpit.

### C. INTERDIT AVANT VALIDATION
- Migration de production.
- Connexion aux données de production.
- Transfert cPanel.
- Publication publique.
- Modification DNS.
- Commit, push ou déploiement.
