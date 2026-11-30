# CCCZ Automation Hub — Catalogue initial des workflows

**Gate :** 3 — propositions de conception
**État global :** tous les workflows sont `PROPOSED / DESIGN ONLY / non déployés`.
**Règle :** ce catalogue n’autorise pas l’accès aux bases, l’envoi d’e-mails, les webhooks publics ou l’activation d’un workflow.

## Niveaux

- **Faible :** lecture/analyse de données synthétiques ou agrégées, sans action externe.
- **Moyen :** données internes, automatisation planifiée ou contenu à valider.
- **Élevé :** données personnelles, e-mail public, écriture métier ou décision pouvant affecter une personne.

Les niveaux sont préliminaires; une analyse d’impact et de données par workflow peut les augmenter.

## CCCZ-001 — Workflow Architect & Automation Designer

- **Objectif :** transformer une idée décrite en conception structurée et prompt Copilot soumis à relecture.
- **Utilisateur :** concepteur n8n, Pool Informatique, responsables métier.
- **Déclencheur :** formulaire interne restreint ou exécution manuelle.
- **Données :** idée, objectif, acteur, systèmes, fréquence, contraintes, classification déclarée; aucune donnée réelle, credential ou document confidentiel.
- **Systèmes :** formulaire n8n, modèle IA approuvé, validation structurée; aucun système métier.
- **Risque :** moyen (prompt injection, fuite via fournisseur IA, recommandations incorrectes).
- **Priorité :** P1 — fondation de conception.
- **Dépendances :** environnement local isolé, modèle/fournisseur IA autorisé, schéma de sortie, processus de revue humaine.
- **Validation humaine :** obligatoire avant d’utiliser le rapport ou le prompt; aucun déploiement/outil.
- **État :** DESIGN ONLY; détaillé dans [CCCZ-001 design](./CCCZ-001-WORKFLOW-ARCHITECT-DESIGN.md).

## CCCZ-002 — Newsletter Registration & Confirmation

- **Objectif :** recevoir une inscription, enregistrer l’état pending, confirmer l’adresse et transmettre le statut au système Newsletter autorisé.
- **Utilisateur :** public abonné; équipe communication en supervision.
- **Déclencheur :** webhook/événement issu du formulaire Newsletter, puis callback de confirmation.
- **Données :** adresse e-mail, consentement, jeton de confirmation et dates; données personnelles.
- **Systèmes :** endpoint PHP Newsletter et MySQL existants; SMTP en production ou Mailpit en local.
- **Risque :** élevé (PII, consentement, e-mail, rejeu, abus public).
- **Priorité :** P1, après contrat de données et approbation technique/juridique.
- **Dépendances :** contrat stable du formulaire/API, TLS, limitation de débit, compte minimum de privilège, processus de désinscription et rétention.
- **Validation humaine :** règles et campagne approuvées; aucun envoi à un abonné avant le double opt-in confirmé.
- **État :** PROPOSÉ; ne pas dupliquer dans n8n le cycle déjà implémenté côté PHP sans décision d’architecture.

## CCCZ-003 — Newsletter Campaign Manager

- **Objectif :** préparer, segmenter et planifier une campagne vers des abonnés actifs et consentants.
- **Utilisateur :** équipe communication; approbateur éditorial.
- **Déclencheur :** demande manuelle validée; envoi programmé seulement après approbation.
- **Données :** liste d’abonnés consentis, modèle, segment, métriques d’envoi.
- **Systèmes :** source Newsletter autorisée, fournisseur e-mail transactionnel approuvé, système de désinscription.
- **Risque :** élevé (envoi massif, données personnelles, réputation/délivrabilité).
- **Priorité :** P2, après CCCZ-002 et choix de fournisseur.
- **Dépendances :** consentement/opt-out vérifiables, liste de suppression, contrôle destinataires/test, quotas, configuration domaine et responsable de campagne.
- **Validation humaine :** obligatoire par campagne — contenu, segment, nombre, horaire et destinataires de test.
- **État :** PROPOSÉ; aucun envoi réel autorisé dans les premiers tests.

## CCCZ-004 — Event Registration Manager

- **Objectif :** recevoir, contrôler et rapprocher les inscriptions à un événement.
- **Utilisateur :** public inscrit; équipe programmation/accueil.
- **Déclencheur :** formulaire ou source d’inscription approuvée.
- **Données :** événement, nom/contact, statut et consentements; éviter toute donnée de paiement.
- **Systèmes :** formulaire, registre d’événement autorisé, notifications internes.
- **Risque :** élevé (PII, capacité, doublons, communication au public).
- **Priorité :** P2, après modèle métier et politique de données.
- **Dépendances :** règles de capacité, annulation, dédoublonnage, rôles, protection mineurs, durée de conservation.
- **Validation humaine :** lancement d’événement, capacité, messages et changements de statut exceptionnels.
- **État :** PROPOSÉ; paiements et billetterie financière exclus.

## CCCZ-005 — Event Reminder System

- **Objectif :** rappeler une activité ou un événement aux personnes ayant consenti à recevoir un rappel.
- **Utilisateur :** équipe programmation et participants inscrits.
- **Déclencheur :** planification selon l’heure de début et le statut vérifié.
- **Données :** date/lieu/événement, contact, statut de rappel et préférence de communication.
- **Systèmes :** registre d’événement, source de contacts consentis, SMTP/API approuvé.
- **Risque :** moyen à élevé (PII, envoi erroné ou dupliqué).
- **Priorité :** P2, après CCCZ-004.
- **Dépendances :** fuseau horaire officiel, identifiant d’idempotence, statut/annulation, liste de suppression, quota d’envoi.
- **Validation humaine :** message modèle et première campagne; alerte en cas de changement de lieu/date.
- **État :** PROPOSÉ; envois désactivés par défaut.

## CCCZ-006 — Weekly Institutional Reporting

- **Objectif :** produire un rapport périodique d’activité agrégé pour les responsables.
- **Utilisateur :** Direction et responsables de directions.
- **Déclencheur :** horaire hebdomadaire, après approbation des indicateurs.
- **Données :** nombres agrégés d’événements, inscriptions, activités, livrables et états.
- **Systèmes :** sources métier approuvées, modèle de rapport, canal interne.
- **Risque :** moyen (mauvaise interprétation, fuite d’indicateurs confidentiels).
- **Priorité :** P2.
- **Dépendances :** dictionnaire d’indicateurs, qualité des données, accès lecture seule, calendrier et destinataires.
- **Validation humaine :** lecture du premier rapport et toute diffusion hors équipe de direction.
- **État :** PROPOSÉ; pas de données de finance/personnel détaillées sans approbation spéciale.

## CCCZ-007 — Administrative Requests Manager

- **Objectif :** classer et assigner une demande administrative, suivre son statut et rappeler les échéances.
- **Utilisateur :** personnel et directeurs des directions concernées.
- **Déclencheur :** formulaire authentifié ou boîte institutionnelle contrôlée.
- **Données :** demande, auteur, direction, statut, pièces jointes éventuelles.
- **Systèmes :** canal d’entrée institutionnel, référentiel d’accès, notifications internes.
- **Risque :** élevé (demandes confidentielles, pièces jointes, droits d’accès).
- **Priorité :** P2.
- **Dépendances :** workflow d’approbation institutionnel, classification, rétention, contrôles d’accès et mode de stockage approuvé.
- **Validation humaine :** assignation sensible, décisions, rejet et clôture.
- **État :** PROPOSÉ; ne pas recevoir de demandes disciplinaires, financières sensibles ou médicales sans étude dédiée.

## CCCZ-008 — AI Document Assistant

- **Objectif :** rechercher et résumer un corpus institutionnel explicitement autorisé.
- **Utilisateur :** personnels autorisés et responsables de documents.
- **Déclencheur :** demande manuelle par interface restreinte.
- **Données :** documents et question de l’utilisateur, idéalement non personnels.
- **Systèmes :** dépôt documentaire validé, extraction/Indexation et fournisseur IA si approuvé.
- **Risque :** élevé (confidentialité, prompt injection indirecte, réponse erronée, fuite inter-utilisateur).
- **Priorité :** P3, après politique documentaire et évaluation IA.
- **Dépendances :** droits hérités par document, inventaire de corpus, redaction, provenance/citations, fournisseur et rétention.
- **Validation humaine :** toute réponse utilisée comme décision, communication externe ou conseil administratif.
- **État :** PROPOSÉ; pas d’accès général aux documents ou secrets.

## CCCZ-009 — Automation System Monitor

- **Objectif :** détecter disponibilité dégradée, échecs récurrents, certificats proches d’expiration et ressources faibles.
- **Utilisateur :** administrateur technique.
- **Déclencheur :** contrôles planifiés et événements de santé.
- **Données :** codes d’état, timestamps, compteurs, espace disque, IDs d’exécution.
- **Systèmes :** n8n, PostgreSQL, reverse proxy, supervision approuvée et canal d’alerte.
- **Risque :** moyen (alert fatigue, exposition d’informations opérationnelles).
- **Priorité :** P1 avant une préproduction stable.
- **Dépendances :** sondes de santé, seuils, canal d’alerte et rotation d’astreinte.
- **Validation humaine :** toute réparation, redémarrage ou modification reste manuelle.
- **État :** PROPOSÉ; lecture seule, sans actions de remédiation automatique.

## CCCZ-010 — Backup Monitor

- **Objectif :** vérifier qu’un backup a été créé, chiffré, transféré et validé dans les délais convenus.
- **Utilisateur :** administrateur et dépositaire de la sauvegarde.
- **Déclencheur :** planification après le job backup ou vérification périodique.
- **Données :** statut, heure, taille, checksum, résultat de vérification; pas de contenu de dump ni de clés.
- **Systèmes :** ordonnanceur, stockage de sauvegarde, métriques de backup, canal d’alerte.
- **Risque :** moyen à élevé (fausse assurance, exposition ou suppression de sauvegarde).
- **Priorité :** P1 avant toute production.
- **Dépendances :** politique/rétention, stockage hors hôte, clé de chiffrement séparée, preuve d’un exercice de restauration.
- **Validation humaine :** restaurations et suppressions sont manuelles, avec double approbation.
- **État :** PROPOSÉ; surveillance en lecture seule.

## Ordre de réalisation indicatif

1. CCCZ-001, CCCZ-009 et CCCZ-010 en local, sans effets métier.
2. CCCZ-006 avec données synthétiques/agrégées et source approuvée.
3. CCCZ-002 après contrat d’intégration Newsletter et clarification des responsabilités.
4. CCCZ-003 et CCCZ-005 après consentement, liste d’exclusion et validation humaine.
5. CCCZ-004 et CCCZ-007 après validation des processus métiers et des accès.
6. CCCZ-008 seulement après évaluation sécurité/confidentialité et fournisseur IA.

Chaque workflow passe par une fiche d’acceptation, test, revue sécurité et approbation spécifique; l’ordre ne vaut pas autorisation d’exécution.
