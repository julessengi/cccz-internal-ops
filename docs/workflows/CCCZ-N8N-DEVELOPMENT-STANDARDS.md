# CCCZ Automation Hub — Standards de développement n8n

**Gate :** 3 — standards proposés
**Source/version n8n cible :** à confirmer avant l’implémentation

## 1. Naming et métadonnées

- Nom de workflow stable : `CCCZ-NNN — Titre métier court`.
- Nom de node explicite, verbe + objet, tel que `Validate Consent` ou `Prepare Weekly Summary`; éviter `Code1`, `HTTP Request` et noms dépendant d’un fournisseur.
- Conserver l’ID métier même si le titre change. Documenter propriétaire métier/technique, classification, risques, timeout, déclencheur et statut.
- Credential names décrivent environnement, système et usage sans secret ni donnée personnelle.
- Variables d’environnement : nom officiel du produit, portée claire et valeur distincte par environnement; aucun secret par défaut.

## 2. Organisation

- Un dossier par workflow sous `workflows/CCCZ-NNN-short-name/`.
- Une définition `.workflow.ts` approuvée comme source de vérité lorsque l’outillage n8n-as-code est retenu; JSON généré, nettoyé et relu pour inspection/import.
- Tests, fixtures synthétiques, schémas de webhook et README proches du workflow.
- Un workflow traite une responsabilité claire. Les sous-workflows réutilisables ont propriétaire, contrat/version et tests.
- Ne pas gérer le schéma interne n8n manuellement. Toute donnée métier persistée a un propriétaire et un modèle approuvé distinct.

## 3. Nodes et connexions

- Utiliser des nodes natifs inclus et approuvés avant d’introduire une extension.
- Vérifier type exact, version et paramètres dans la documentation/schema correspondant à la version cible; ne pas recopier un node guessed d’un ancien tutoriel.
- Dans les workflows versionnés n8n-as-code, les nodes de flux de données sont reliés explicitement; les sous-nodes IA (modèle, parser, tools, mémoire) sont déclarés comme dépendances AI et non comme sortie ordinaire.
- Documenter les branches de refus, erreurs, doublons et délais; ne pas laisser de sortie non connectée qui contourne un contrôle.
- Éviter les nodes Code/Execute Command/SSH et nodes communautaires sans exception approuvée.

## 4. Entrées, variables et credentials

- Définir un contrat d’entrée avec types, champs requis/optionnels, limites de taille, encodage, classification, consentement et version.
- Normaliser et valider avant toute requête externe/DB/IA. Rejeter les champs inconnus si le contrat ne prévoit pas leur conservation.
- Ne pas construire des requêtes SQL, URL, paths ou destinataires à partir d’entrées brutes.
- Utiliser credentials n8n ou secret store; ne jamais écrire secrets dans JSON, `.workflow.ts`, expressions, notes, fixtures, logs ou prompts.
- Tester avec des credentials de test à privilèges réduits; secrets production ne sont pas disponibles en local/CI.

## 5. Erreurs, retries et idempotence

- Définir le comportement d’erreur pour chaque appel externe : timeout, code d’erreur, message utilisateur, destination d’alerte et mise en quarantaine.
- Réessayer uniquement les erreurs transitoires et actions idempotentes, avec nombre de tentatives plafonné, délai croissant et jitter si supporté.
- Ne pas retry automatiquement sur validation, autorisation, 4xx permanent ou erreur métier.
- Établir une clé d’idempotence/contrainte d’unicité avant des enregistrements, inscriptions ou envois; vérifier le statut avant une deuxième tentative.
- Éviter d’envoyer un courriel en double lors d’un replay; journaliser l’ID métier minimal et l’état.
- Séparer un workflow d’erreur/alerting de la logique métier; l’alerte elle-même ne doit pas créer une boucle infinie.

## 6. Logs et alertes

- N’enregistrer que les métadonnées utiles au diagnostic; supprimer/anonymiser PII, tokens, corps, pièces jointes et réponses IA sensibles.
- Fixer le niveau et la durée de conservation des exécutions avant activation.
- Utiliser un identifiant de corrélation cohérent entre système source et n8n sans le dériver d’un secret.
- Envoyer les alertes à une liste d’opérateurs approuvée, sans payload complet ni credentials.
- Documenter comment inspecter une exécution et comment l’escalader sans exporter les données.

## 7. IA et sortie structurée

- Pas d’agent avec tools par défaut; choisir une chaîne/LLM simple si l’analyse n’a pas besoin d’action.
- Isoler contenu utilisateur/documents comme données non fiables; structurer le prompt, limiter longueur et redacter les secrets.
- Utiliser un schema de sortie borné, puis valider déterministement types, champs, catégories et règles.
- Une sortie conforme n’est ni une autorisation ni une source de vérité; toute décision métier impactante reste humaine.
- Consigner le fournisseur, le modèle, la version, les paramètres utiles, le lieu/rétention et l’approbation du traitement.
- Ne pas journaliser prompts complets ni données confidentielles sans autorisation et justification.

## 8. Documentation et tests

Chaque workflow doit inclure :

- finalité, propriétaire, déclencheur et fréquence;
- diagramme de flux et contrats d’entrée/sortie;
- systèmes, credentials par nom seulement, données et niveau de risque;
- validation humaine, erreurs/retries, idempotence et rétention;
- procédure de test, activation, rollback et support;
- tests de succès, entrée invalide, doublon, indisponibilité, timeout, retry, refus/approbation et fuite de données.

Fixtures de test synthétiques et reproductibles. Les tests de webhook vérifient le vrai contrat HTTP sur un environnement de test uniquement; ils ne s’exécutent pas contre les endpoints de production par défaut.

## 9. Versionnement et exports

- Pull request et revue obligatoires pour toute modification.
- Associer versions de workflow et schémas; employer une release (ex. `v1.2.0`) et mentionner les changements incompatibles.
- Import/export JSON après sauvegarde, validation et redaction; scanner le fichier avant Git.
- Le JSON généré et `.workflow.ts` doivent être cohérents; toute divergence bloque la promotion.
- Les IDs de credentials ne doivent pas embarquer leur valeur; l’environnement de destination relie les credentials par un processus séparé.
- CI locale/statique n’active ni ne publie de workflow et n’a aucun accès aux secrets production.

## 10. Validation avant production et rollback

1. Valider le contrat, schema et nodes contre la version cible n8n.
2. Linter/valider la définition et JSON exporté, scanner les secrets et exécuter fixtures.
3. Tester succès, erreurs, sécurité, autorisations, retries, doublons et arrêt humain.
4. Restaurer un backup ou vérifier le rollback avant changement de version n8n.
5. Importer d’abord dans une instance non productive et maintenir le workflow inactif.
6. Revue technique/sécurité et approbation du propriétaire métier; confirmer le plan de retour arrière.
7. Activer explicitement et progressivement, surveiller premières exécutions et révoquer l’accès si écart.

Sur n8n 2.x, la mise à jour d’un workflow publié peut republier son état. Toute publication ou push d’un workflow actif doit être traitée comme un déploiement et autorisée comme tel; une modification de brouillon ne doit pas modifier l’exécution production. Vérifier le comportement exact à la version choisie.

Rollback : désactiver le déclencheur si sûr, restaurer la dernière version approuvée, garder les credentials compromis révoqués, vérifier les exécutions en attente et documenter les données déjà envoyées/écrites. Ne pas réactiver automatiquement.
