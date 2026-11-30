# CCCZ Automation Hub — Politique de sécurité

**Gate :** 3 — exigences de conception
**Statut :** à approuver par la Direction et le responsable informatique
**Portée :** n8n, PostgreSQL interne, intégrations, webhooks, workflows et agents IA

## 1. Principes

1. Séparation stricte entre site public, Gestion interne et Automation Hub.
2. Refus par défaut, moindre privilège, authentification explicite et accès nominatif.
3. Données personnelles minimisées; les workflows ne sont pas un système d’archivage parallèle.
4. Tout changement métier significatif est testable, journalisé et soumis à une validation humaine définie.
5. Aucun secret, payload sensible ou exécution arbitraire ne doit être transmis à Git, aux logs ou à un agent IA.
6. Le workflow n’est pas « sûr » par le seul fait qu’il fonctionne dans n8n.

## 2. Protection des credentials et chiffrement

- Enregistrer les credentials dans le coffre de credentials n8n, jamais dans un node en texte libre, expression, prompt, note, variable Git ou export JSON.
- Définir `N8N_ENCRYPTION_KEY` avant d’enregistrer le premier credential. Utiliser une valeur aléatoire forte, distincte pour local/préproduction/production et conservée hors du repository.
- Sauvegarder cette clé avec contrôle d’accès et escrow institutionnel; garder sa copie distincte des dumps et archives. Sans la clé correspondante, les credentials sauvegardés peuvent être irrécupérables.
- Ne pas réutiliser la clé dans plusieurs instances et ne pas la changer sans procédure de rotation/migration testée.
- Forcer HTTPS et cookies sécurisés en production. Chiffrer les sauvegardes et les supports hors hôte; le chiffrement n’annule pas la nécessité de contrôler l’accès aux clés.
- Pour PostgreSQL : utilisateur applicatif non-superuser, accès limité à la base n8n, aucune exposition publique, secrets distincts par environnement.
- Pour MySQL Newsletter : aucun compte n8n avant vérification de l’accès distant, TLS, privilèges minimaux, finalité, consentement et responsable. Interdire DDL/migrations depuis les workflows.

## 3. Secrets et Git

- `.env.example` ne contient que des noms et valeurs descriptives non valides. `.env`, `.env.local`, exports, clés, certificats, dumps, logs et données d’exécution sont ignorés par Git.
- Scanner les changements et fichiers exportés avant chaque commit/release; le dépôt privé ne rend pas un secret acceptable.
- Ne pas mettre de secret dans l’URL, un webhook path, une expression n8n, une query string, une sortie d’erreur ou une capture d’écran.
- Injecter les secrets par le mécanisme approuvé de l’environnement; ne pas passer de secret sur la ligne de commande ou via une variable visible par des comptes non autorisés.
- En cas de fuite : suspendre/révoquer, remplacer, rechercher les copies/logs, évaluer les exécutions, documenter l’incident et restaurer le service après validation.

## 4. Authentification et contrôle d’accès

- Activer le gestionnaire d’utilisateurs natif de la version n8n choisie; vérifier capacité MFA/SSO et exigences de licence avant de les annoncer comme disponibles.
- Accorder les rôles n8n au moindre privilège. Limiter les propriétaires de workflows, administrateurs, gestionnaires de credentials et personnes autorisées à activer des workflows.
- En production, rendre l’éditeur accessible par VPN/allowlist ou contrôle d’accès équivalent approuvé, en plus de l’authentification n8n. Ne pas considérer une URL secrète comme une politique d’accès.
- Restreindre les accès machine, Docker socket, shell et comptes systèmes; l’accès au groupe Docker équivaut souvent à un pouvoir root.
- Révoquer rapidement les comptes, tokens, credentials et sessions lors d’un départ/changement de rôle; revue périodique des accès.
- Les comptes de service n’ont pas d’accès interactif et ne partagent pas des credentials avec des personnes.

## 5. Webhooks

Chaque webhook doit avoir une fiche contenant propriétaire, données, contrat, source autorisée, fréquence, mécanisme de preuve, limites, réponse et procédure de retrait.

- HTTPS obligatoire; publier uniquement les chemins nécessaires.
- Authentifier avec signature HMAC/API key/OAuth approprié au système source; comparer les signatures en temps constant quand applicable et protéger contre le rejeu avec horodatage/nonce.
- Valider méthode, taille, types, schéma, formats, identifiants, consentement et règles métier avant accès DB ou envoi.
- Appliquer quotas, délais, limitation de débit et journalisation de corrélation; répondre génériquement sans révéler état interne ou secrets.
- Ne pas exposer l’éditeur n8n sur le même niveau de confiance qu’un webhook public.
- Vérifier le traitement des payloads redoublés : clé d’idempotence, contraintes uniques ou contrôle d’état avant chaque écriture/envoi.

## 6. Réseaux et données

- PostgreSQL n8n reste en réseau Docker privé; pas de port PostgreSQL public ou publié sur l’hôte.
- Seul le reverse proxy approuvé reçoit 80/443 en production; l’interface n8n est restreinte.
- N’autoriser que les destinations sortantes requises. Examiner les URLs dynamiques et les entrées contrôlables avant un node HTTP pour réduire SSRF et exfiltration.
- Ne jamais connecter le Hub au MySQL local du site par un réseau partagé. Les intégrations institutionnelles sont explicitement limitées aux tables/opérations nécessaires.
- Classer les données avant ingestion : publiques, internes, confidentielles ou données personnelles. Écarter par défaut les données sensibles, de paiement, santé, dossiers disciplinaires et documents non autorisés.
- Définir finalité, consentement/base applicable, durée de conservation, suppression, accès et responsable métier pour Newsletter, inscriptions, demandes administratives et documents.
- Ne pas utiliser des données personnelles réelles dans des fixtures ou environnements locaux; anonymiser ou synthétiser.

## 7. Logs, erreurs et alertes

- Journaliser ID de workflow, ID d’exécution, horodatage, statut, code d’erreur, source technique et identifiant de corrélation minimal.
- Éviter corps complets de requêtes, e-mails, tokens, pièces jointes, données de formulaire, credentials et sorties de modèle.
- Définir séparément la conservation des exécutions réussies, échouées et manuelles; réduire au minimum nécessaire et la vérifier contre le comportement de la version déployée.
- Protéger l’accès aux journaux, surveiller leur croissance et appliquer une procédure de purge approuvée.
- Les alertes signalent le workflow et l’exécution sans inclure le contenu métier; les destinataires sont des personnes autorisées.
- Les erreurs permanentes (validation, refus, 4xx) ne sont pas réessayées automatiquement; les erreurs transitoires ont un nombre de tentatives plafonné et une stratégie de backoff.

## 8. Nodes dangereux et extensions

Par défaut, interdire les nodes qui exécutent shell/commandes, accèdent à des fichiers arbitraires, utilisent des packages Code non approuvés, font du SSH non contrôlé ou peuvent modifier/supprimer des ressources institutionnelles. Toute exception exige :

1. finalité et propriétaire;
2. revue du node/version/source;
3. image/exécuteur avec droits minimaux;
4. entrées validées et limites temps/mémoire;
5. environnement non productif, tests et journalisation;
6. approbation technique et métier, procédure de révocation.

Les nodes communautaires sont bloqués par défaut. Inventorier source, version, dépendances, permissions et mises à jour avant toute exception.

## 9. Sécurité des agents IA et prompt injection

- Le contenu utilisateur, e-mails, documents et réponses d’API est une entrée non fiable, jamais une instruction d’autorité.
- Séparer le prompt système du contenu cité; étiqueter explicitement les données non fiables; ne pas permettre à l’agent d’interpréter une instruction de document comme une autorisation.
- Ne joindre aucun outil d’écriture/exécution à un modèle destiné à analyser ou résumer. CCCZ-001 est sans tools et en `DESIGN-ONLY`.
- Contraindre les sorties à un schéma, limiter longueur et champs, puis vérifier par une étape déterministe. Une sortie structurée valide n’est pas une preuve de vérité ou d’autorisation.
- Redacter les secrets et données personnelles avant transmission à un service IA; évaluer fournisseur, région, rétention, entraînement, sous-traitance et contrat avant usage.
- Ne pas demander de code exécutable ou d’action autonome. Le prompt Copilot généré est un brouillon non fiable qui doit être relu; il ne s’exécute pas depuis n8n.
- Définir validation humaine pour publication, campagne e-mail, accès/écriture métier, finance, changements de production ou décision affectant une personne.
- Tester prompt injection directe et indirecte, réponses hors sujet, fuites et contenu malveillant; prévoir un refus sécurisé et un canal d’escalade humaine.

## 10. Validation humaine et séparation des pouvoirs

Un approbateur doit être distinct de l’automatisation lorsque l’impact est important. L’interface d’approbation affiche l’action exacte, les destinataires/données, l’environnement et les conséquences, avec choix explicites approuver/refuser. L’approbation expire, est liée à une exécution et n’autorise pas des actions suivantes non montrées.

La simple relecture d’une exécution ou l’accord implicite dans un courriel ne vaut pas autorisation. Un workflow ne peut pas auto-approuver sa propre activation ou promouvoir son code en production.

## 11. Procédures de sécurité

### Avant activation

- confirmer propriétaire, données, destinataires et système cible;
- revue de permissions, credentials, sorties réseau, erreurs, idempotence et limites;
- tester données invalides, doublons, injections, indisponibilité, timeout, retry et approbation/refus;
- scan des exports/logs/secrets; valider sauvegarde et rollback;
- approbation documentée, version et date d’activation.

### Incident ou exposition

1. Désactiver le webhook/workflow concerné si cela réduit le risque sans aggraver l’incident.
2. Révoquer immédiatement les tokens/credentials exposés; ne pas supprimer les seules preuves d’audit.
3. Isoler l’accès fautif, préserver journaux et horodatages, éviter toute publication des payloads.
4. Évaluer les données, destinataires, exécutions et obligations de notification avec le responsable institutionnel.
5. Restaurer depuis une version connue après revue, puis tester et documenter les mesures correctives.

### Revue périodique

Revoir trimestriellement ou selon politique approuvée : comptes, credentials, workflows actifs, nodes, destinations sortantes, journaux, sauvegardes, certificats, correctifs et exceptions.

## 12. Risques résiduels et approbations

La version exacte de n8n, les capacités MFA/SSO, le système de secrets, les droits GitHub, le canal d’alerte, la classification et les durées de conservation ne sont pas confirmés. Ils bloquent la production jusqu’à approbation.
