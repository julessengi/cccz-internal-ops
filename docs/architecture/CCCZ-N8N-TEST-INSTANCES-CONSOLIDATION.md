# CCCZ Automation Hub — Rationalisation des instances n8n de test

**Gate :** 3 — plan de consolidation uniquement
**État rapporté :** cinq conteneurs n8n personnels en test; une instance publiée sur le port 5678.
**Action exécutée :** aucune. Aucun conteneur, réseau, volume ou fichier de configuration n’a été modifié ou supprimé.

## 1. Décision proposée

**Cible retenue pour le futur développement : nouvelle instance dédiée `cccz-automation-n8n-dev`, projet Compose/repository séparé, port hôte proposé `127.0.0.1:5680`.**

Ne pas choisir une des cinq instances personnelles comme base durable tant que sa version, sa base, ses volumes, sa clé, ses workflows, ses credentials et ses responsabilités n’ont pas été vérifiés. L’instance actuellement publiée sur 5678 peut rester disponible comme environnement personnel provisoire; elle n’est ni la production cible, ni la source de vérité Git du Hub.

La création de cette nouvelle instance n’est pas autorisée par le Gate 3; elle attend Gate 4 et l’approbation de mise en œuvre locale.

## 2. Comparaison des options

| Option | Avantages | Risques / limites | Décision |
|---|---|---|---|
| Réutiliser l’instance déjà publiée sur `5678` | Accès direct déjà connu; pas de nouveau port; démarrage rapide | Configuration et données de test potentiellement hétérogènes; PostgreSQL/SQLite/volumes/clé inconnus; permissions et webhooks personnels; risque de collision avec les expériences existantes; reproductibilité non prouvée | Ne pas sélectionner comme cible du Hub. La conserver comme référence temporaire, sans changement. |
| Réutiliser un des quatre conteneurs non publiés | Peut être déjà relié à un autre test ou être dépourvu de mapping port hôte | Usage, réseaux et dépendances inconnus; aucun avantage démontré sur une instance dédiée | Ne pas choisir avant inventaire individuel; aucun rattachement aux nouveaux workflows. |
| Créer une instance dédiée avec PostgreSQL propre | Isolation, configuration reproductible, clé propre, sauvegardes/test planifiés, séparation Git et environnement | Nécessite ressource Docker et nouveau volume; port à vérifier; première création demande migration/test | **Option retenue** pour développement local après autorisation. |
| Déployer une nouvelle instance production | Séparation et contrôle dédiés | Hôte, cPanel, DNS, certificats, accès, backup et responsabilité non validés | **NO-GO** jusqu’aux prérequis et approbation institutionnelle. |

## 3. Port et identité proposés

- Nom logique du projet : `cccz-automation-hub-local`.
- Service n8n dédié : `n8n`; le nom de conteneur concret reste géré par Compose.
- Port hôte : `127.0.0.1:5680` vers le port applicatif n8n interne.
- PostgreSQL : aucun port hôte; uniquement réseau privé du projet.
- Mailpit local : ports proposés `127.0.0.1:8027` (UI) et `127.0.0.1:1027` (SMTP) si le mapping hôte est nécessaire; sinon réseau interne uniquement.
- Port 5678 actuel et Mailpit 8025/1025 ne sont pas réaffectés.

La disponibilité réelle des ports 5680/8027/1027, le nom des projets, networks et volumes doit être vérifiée juste avant le Gate d’implémentation. Ce document n’effectue aucun changement de port.

## 4. Inventaire obligatoire avant consolidation

Pour chacun des cinq conteneurs, relever sans afficher de valeurs secrètes :

- ID et nom, image exacte/digest, version n8n, état, politique de redémarrage;
- bindings de ports, networks, labels et projet Compose propriétaire;
- montages nommés/bind mounts, chemin de volume, sauvegarde existante et taille;
- backend DB utilisé, sans copier de mot de passe ou de contenu de credential;
- présence de workflows actifs, IDs, dates d’exécution et triggers/webhooks;
- dépendants : autres conteneurs, callbacks, DNS/URLs, utilisateurs, scripts ou tunnels;
- date de dernière activité, propriétaire et décision de conservation.

Ne pas diffuser `docker inspect` brut : il peut contenir des variables/secrets. Utiliser une revue qui extrait seulement les champs autorisés et masque les valeurs d’environnement.

## 5. Conditions préalables à l’arrêt des quatre instances

Une instance ne peut être retirée que lorsque toutes les conditions ci-dessous sont satisfaites :

1. Le propriétaire confirme explicitement que l’instance identifiée est dispensable.
2. Aucun utilisateur, workflow actif, URL webhook, tunnel, autre conteneur ou test n’en dépend.
3. Les workflows utiles ont été exportés/révus; le JSON est expurgé des credentials et données d’exécution.
4. Les données ou configurations à conserver ont une sauvegarde chiffrée et un test de restauration; les clés sont sauvegardées séparément.
5. Le contenu personnel/non utile est identifié et accepté comme supprimable par le propriétaire.
6. Les services n8n/PostgreSQL et volumes sont mappés sans ambiguïté au bon projet/nom.
7. Une fenêtre d’arrêt et un plan de retour arrière sont approuvés.
8. Après arrêt contrôlé du seul conteneur concerné, les callbacks/tests sont vérifiés; la suppression de volume exige une approbation destructive distincte.

Le fait que l’utilisateur considère les tests dispensables n’autorise pas une suppression pendant Gate 3; l’instruction de ce Gate interdit le nettoyage.

## 6. Méthode de consolidation future

1. **Inventorier en lecture seule** les cinq conteneurs et leurs dépendances; exporter seulement métadonnées expurgées.
2. **Classer** : conserver temporairement, migrer un workflow, archiver/supprimer après approbation, ou inconnu — `inconnu` reste protégé.
3. **Créer le Hub dédié** après approbation, sans réutiliser de volume personnel; démarrer n8n+PostgreSQL et Mailpit isolés.
4. **Tester les workflows** dans la nouvelle instance avec données synthétiques; recréer credentials via saisie sûre, jamais importer leur valeur.
5. **Comparer** triggers, URLs, nodes, versions, sorties et sauvegarde/restauration; garder toutes les anciennes instances intactes durant la période d’acceptation.
6. **Obtenir une autorisation explicite par instance** avant arrêt; documenter résultats et période de rollback.
7. **Supprimer conteneur par conteneur**, identifier le projet exact et ne jamais utiliser un `down -v` global ou un nom/filtre large.
8. **Supprimer un volume uniquement** après validation du propriétaire, du backup restaurable et de l’absence de dépendance; lister le nom exact, demander confirmation et contrôler l’état final.

Ne pas supprimer par image `n8nio/n8n`, port 5678, nom partiel, wildcard ou label non vérifié. Les volumes, networks et fichiers de secrets ne sont pas automatiquement retirés avec un conteneur et doivent être inventoriés séparément.

## 7. Conflits et protections

Avant le Gate d’implémentation :

- vérifier les ports sans arrêter de service existant;
- réserver le port 5680 à loopback seulement;
- éviter les noms Docker, networks et volumes déjà utilisés;
- maintenir MySQL vitrine, Mailpit existant, le site sur 8080 et les cinq tests séparés;
- s’assurer que PostgreSQL du Hub n’a aucun binding host et que la clé locale est indépendante;
- documenter une commande de statut/arrêt limitée au projet Hub, mais ne pas exécuter cette procédure dans le Gate 3.

## 8. Décisions demandées

- Approuver ou refuser la nouvelle instance locale dédiée sur `127.0.0.1:5680`.
- Choisir si l’instance personnelle exposée sur 5678 reste intacte pendant l’acceptation.
- Nommer le responsable de l’inventaire et approuver le format d’export expurgé.
- Approuver plus tard, explicitement et instance par instance, tout arrêt/suppression de conteneur ou volume.
- Confirmer qu’aucune cible de production n’est décidée à ce stade.
