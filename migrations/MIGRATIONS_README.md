Migrations — Mode d'emploi (CCCZ)

But: Ce document décrit l'ordre recommandé pour appliquer les migrations et les précautions à prendre avant d'exécuter les scripts fournis dans le dépôt.

Migrations disponibles :
- `0001_internal_schema.sql` — comptes, directions, rôles, permissions et tables internes de base.
- `0002_content_media_events.sql` — contenus, médias, événements, projets, activités et finances.
- `0003_seed_roles_permissions.sql` — rôles et permissions initiaux.
- `0004_newsletter_subscribers.sql` — table des abonnés à la newsletter.
- `0005_internal_portal_baseline.sql` — demandes de contact, directions de référence et permissions de création.

Pré-requis
1. Sauvegarder la base existante et vérifier qu'une restauration est possible avant toute modification.
2. Tester les migrations sur une base Docker vide ou une préproduction isolée, avec une version de MySQL/MariaDB proche de la cible.
3. Vérifier le moteur et la version : `JSON` requiert MySQL 5.7.8+ ou MariaDB 10.2.7+ ; demander la version exacte à l'hébergeur.
4. Pour une base déjà utilisée, comparer les colonnes, index et clés étrangères avant application. `CREATE TABLE IF NOT EXISTS` ne corrige jamais une table incompatible.

Les scripts de contenu utilisent `DATETIME(6)` avec des valeurs par défaut `CURRENT_TIMESTAMP(6)` et définissent `SET NAMES utf8mb4` pour préserver les libellés accentués. La compatibilité de ces détails est vérifiée dans l'environnement local MySQL 8.4 ; la version de production doit toujours être confirmée.

Ordre recommandé d'exécution
1. `0001_internal_schema.sql` sur une base vide seulement ; il ne peut pas être rejoué tel quel.
2. `0002_content_media_events.sql`.
3. `0003_seed_roles_permissions.sql`.
4. `0004_newsletter_subscribers.sql` si la newsletter est déployée.
5. `0005_internal_portal_baseline.sql`.
6. Exécuter `scripts/check_seeds.php` et vérifier la présence des tables requises.

Procédure simple (exemple)
1. Faire un export SQL de sauvegarde de la base cible avant toute modification. Pour la production cPanel, la base déclarée est `ccclezoo_CZoo` ; utiliser phpMyAdmin ou un accès MySQL autorisé par l'hébergeur.
2. Sur une base de test vide uniquement, appliquer les migrations dans l'ordre ci-dessus, sans inclure de mot de passe dans la ligne de commande.
3. Vérifier les tables, les index et les clés étrangères (`SHOW TABLES`, `SHOW CREATE TABLE`, `information_schema`).
4. Lancer `scripts/check_seeds.php` pour confirmer les rôles et permissions.

Le dépôt fournit `compose.gestion-test.yaml` pour créer un environnement Docker distinct sur le port 8081, avec un volume neuf initialisé par les migrations. Il ne faut pas réutiliser ce montage d'initialisation sur un volume déjà créé : les scripts `/docker-entrypoint-initdb.d` ne s'exécutent qu'à la première initialisation.

Ne pas importer ces migrations sur cPanel avant d'avoir vérifié le schéma distant, testé une restauration de sauvegarde et approuvé le changement. Le nom de base ne suffit pas à déterminer l'hôte ou les droits MySQL.

Vérifications post-migration (non exhaustif)
- Vérifier la présence et les colonnes des tables nouvelles : media, contents, events, projects, activities, finance_entries
- Vérifier FK sans erreurs : SELECT CONSTRAINT_NAME, TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL;
- Vérifier indexation : SHOW INDEX FROM contents; SHOW INDEX FROM events;
- Tester import sample (ex: importer les events statiques via script d'import — prévu en PHASE 3)

Rollback
- Si erreur : restaurer le dump effectué en préambule.

Remarques
- Les scripts utilisent CREATE TABLE IF NOT EXISTS et INSERT IGNORE pour limiter les effets indésirables, mais toute exécution sur une base en production doit être précédée d'une révision et d'un dump.
- Le dépôt contient encore du code (db.php) qui initialisait des tables et seeds ; après migration, il est recommandé de retirer la logique de seed de db.php et d'utiliser exclusivement les migrations pour la création/init des données de référence.

Support
- Pour assistance, fournir : SQL dump, version MySQL/MariaDB, et logs d'erreur SQL si la migration échoue.
