# Stratégie durable des sous-domaines du CCCZ

**Statut :** proposition de stratégie — approbation institutionnelle requise  
**Périmètre :** site public, préproduction et futurs services du Centre  
**Source principale :** *CCCZ — Sous-domaines : idées, priorités et règles*, document de travail du Pool Informatique

> Ce document organise les propositions du document source en une trajectoire et des règles d’exploitation. Il ne constitue ni une décision DNS, ni une autorisation de déploiement. Aucun DNS, hébergement, certificat ou service de production n’est modifié par sa rédaction.

## 1. Résumé de la stratégie

Gérer chaque sous-domaine comme une application et un service à part entière, avec un responsable, un objectif, une classification des données, des contrôles d’accès, des sauvegardes et une procédure de retrait. Ne créer un sous-domaine que lorsqu’il apporte une séparation ou une capacité opérationnelle réelle.

Ordre recommandé :

1. **Préproduction (`test.`)** : isoler et protéger l’environnement avant de l’utiliser pour valider des changements.
2. **Médias (`medias.`)** : sortir les images du dépôt Git, puis publier des médias optimisés avec droits de diffusion et sauvegarde.
3. **Gestion interne (`gestion.`)** : la concevoir séparément du site public et ne la déployer qu’après validation des chemins, de l’authentification, des rôles et de la protection des données.
4. **Billetterie et espaces** : attendre la validation des processus métier et financiers.
5. **API, bibliothèque, patrimoine et partenaires** : lancer uniquement sur besoin démontré, avec un responsable et un financement identifiés.

Cette séquence reprend les priorités du document source tout en ajoutant des critères de sécurité et d’exploitation qui conditionnent chaque mise en ligne. Le plafond de trois sous-domaines proposé pour 2026 est un repère de simplicité, pas un objectif à remplir.

## 2. État documenté et éléments à confirmer

### Éléments documentés dans le dépôt

- Le site public est principalement composé de pages HTML/CSS/JavaScript, avec des traitements PHP et une base MySQL.
- La production est documentée comme hébergée sur cPanel avec PHP/MySQL.
- `compose.yaml` sert à la préproduction locale du site, avec l’application, MySQL et Mailpit. Ce n’est pas une configuration de sous-domaines de production.
- La documentation du dépôt signale que le DNS, les limites réelles de l’hébergement, les certificats, les sauvegardes et les procédures de déploiement restent à confirmer.
- La Gestion interne est un périmètre distinct du site public. Son statut de déploiement et son niveau de préparation ne sont pas établis par la seule présence de son dossier dans le dépôt.

### Éléments proposés mais non vérifiés

Le document source propose des noms tels que `medias.ccclezoo.cd`, `test.ccclezoo.cd` et `gestion.ccclezoo.cd`, ainsi qu’un hébergement cPanel / « WedHosting Pro ». Il mentionne aussi une variable `CZOO_MEDIA_BASE`. Ces propositions ne prouvent ni l’existence des enregistrements DNS, ni les capacités de l’offre, ni la présence effective de cette variable dans le code déployé.

Avant toute mise en œuvre, confirmer auprès des responsables :

- le propriétaire du domaine, le fournisseur DNS et les personnes autorisées à y intervenir ;
- les offres et quotas cPanel : sous-domaines, stockage, inodes, bases, HTTPS, sauvegardes et accès ;
- l’existence et le fonctionnement du préfixe d’URL média dans le code courant ;
- les responsables, budgets, niveaux de service et règles de conservation pour chaque service.

## 3. Principes d’architecture

1. **Séparer les usages et les données.** Le site public, la préproduction, les médias, la Gestion interne et l’automatisation ne partagent pas leurs comptes d’administration, secrets ou bases sans décision documentée.
2. **Préférer une solution simple.** Un répertoire `/medias/` sur le site peut être une solution transitoire si un sous-domaine n’est pas pris en charge. La séparation DNS seule ne remplace ni les permissions, ni l’isolation des fichiers et processus.
3. **Ne pas confondre DNS et contrôle d’accès.** `noindex`, `robots.txt` et un nom difficile à deviner ne protègent pas une application. Préproduction et Gestion interne exigent une authentification et des restrictions d’accès appropriées.
4. **Ne pas exposer les secrets.** Aucun secret, fichier `.env`, sauvegarde, export contenant des identifiants ou configuration privée ne doit être placé dans Git ou sous une racine Web publique.
5. **Conserver le site public indépendant.** L’indisponibilité des médias ne doit pas rendre les pages principales inutilisables ; prévoir une image de remplacement et un comportement dégradé.
6. **Ne pas faire de l’automatisation un portail public.** n8n et ses consoles d’administration restent hors du périmètre public par défaut. Tout webhook public doit faire l’objet d’une décision de sécurité distincte ; l’éditeur n8n ne doit pas être exposé comme un site public.
7. **Documenter et réverser.** Toute création, migration ou suppression doit avoir une décision écrite, une procédure de retour arrière et une sauvegarde vérifiée.

## 4. Portefeuille et critères de passage

| Priorité | Service envisagé | Décision recommandée | Conditions avant lancement |
|---|---|---|---|
| 1 | `test.ccclezoo.cd` — préproduction | Préparer en premier, sans publier avant validation des protections. | Accès authentifié et restreint ; données synthétiques ou anonymisées ; base distincte ; envoi d’e-mails neutralisé ; absence de secrets de production ; HTTPS ; procédure de publication et retour arrière. |
| 1 | `medias.ccclezoo.cd` — images, vidéos et affiches | Prioritaire après préparation du flux médias ; ne pas déplacer les fichiers avant d’avoir validé sauvegarde et intégration au site. | Droits de diffusion ; procédure de retrait ; règles renforcées pour les mineurs ; originaux archivés ; optimisation testée ; stockage sauvegardé hors du serveur ; compatibilité avec l’hébergement confirmée. |
| Après refonte | `gestion.ccclezoo.cd` — Gestion interne | Conserver comme application séparée du site public ; ne pas considérer son déploiement comme acquis. | Chemins et configuration externalisés ; HTTPS ; authentification et matrice des rôles approuvées ; compte de base de données à privilèges minimaux ; cookies limités à l’hôte ; sauvegarde, journaux et procédure de support définis. |
| V1.5, à décider | `billetterie.` et `espaces.` | Ne pas ouvrir avant validation des processus métier. | Circuit de programmation validé ; règles d’encaissement approuvées par la Direction financière ; responsabilités de caisse, remboursements, rapprochement, disponibilité et prévention des doubles réservations définies. |
| V2 et après | `api.`, `bibliotheque.`, `patrimoine.`, `partenaires.` | Reporter jusqu’à ce qu’un besoin et un responsable soient établis. | Consommateur ou public cible identifié ; données et droits définis ; financement, conservation, support et exploitation approuvés. Pour l’API : contrat versionné et contrôle d’accès adaptés. |
| Optionnel | `statut.` | Évaluer seulement si les services nécessitent une information de disponibilité distincte. | Sources de supervision définies ; aucun détail sensible sur l’infrastructure affiché publiquement. |

Le kit presse peut rester une page du site public et utiliser les médias approuvés ; un portail écoles n’est pas prioritaire tant que le parcours actuel de contact/inscription répond au besoin. Ces deux exclusions sont à réexaminer seulement si un besoin opérationnel est démontré.

## 5. Règles spécifiques

### Médias

- Retirer réellement les médias concernés du suivi Git : créer un sous-domaine sans réduire le dépôt ne résout pas le problème de taille.
- Générer automatiquement une miniature et plusieurs tailles adaptées aux usages mobiles et bureau ; tester les formats et dimensions avec le site avant migration.
- Garder les originaux dans un emplacement d’archives sauvegardé, distinct du répertoire publié.
- N’autoriser que des fichiers statiques ; désactiver l’exécution de scripts et l’indexation des répertoires ; envoyer `X-Content-Type-Options: nosniff`.
- Utiliser des noms/versionnements qui permettent un cache long pour les fichiers immuables. Le manifeste d’albums doit pouvoir être actualisé sans attendre l’expiration du cache des images.
- Tenir un registre des autorisations, légendes, crédits, dates de publication et demandes de retrait. Vérifier spécifiquement les autorisations relatives aux mineurs. Prévoir un canal et un délai de retrait.
- Tester l’affichage de remplacement lorsque le service média est indisponible. Éviter de faire dépendre la navigation ou les contenus textuels du chargement des albums.

### Préproduction

- Authentifier et restreindre l’accès avant de rendre l’hôte accessible, même temporairement.
- `noindex` peut réduire l’indexation, mais ne constitue pas un contrôle d’accès.
- Ne pas copier la base, les comptes, les clés ou les données personnelles de production. Utiliser des jeux de test synthétiques ou anonymisés.
- Neutraliser les courriels sortants, paiements et autres actions réelles ; rendre leur activation explicite et vérifiable.
- Documenter quelle branche ou version est testée et le critère de promotion vers la production.

### Gestion interne

- Garder l’application et ses cookies sur son propre hôte ; ne pas définir de cookie pour tout `ccclezoo.cd`.
- Séparer les secrets de la racine publique ; appliquer le moindre privilège aux comptes de données et aux rôles des utilisateurs.
- Réserver l’accès aux personnes autorisées et journaliser les actions administratives selon une durée de conservation approuvée.
- Prévoir la révocation des accès, la sauvegarde et la restauration avant d’y inscrire des données opérationnelles.

### Billetterie et services de données

- Définir les règles de tarification, de remboursement, d’annulation, de rapprochement financier et de support avant de choisir une solution technique.
- Éviter de stocker des données de paiement sensibles dans les systèmes du Centre ; confirmer les capacités et obligations du prestataire retenu.
- Pour une API, définir les consommateurs, le schéma, la version, les limites de débit, l’authentification et les données publiables avant l’ouverture.

## 6. Socle commun d’exploitation

Chaque sous-domaine doit avoir une fiche d’exploitation et un responsable nommé couvrant au minimum :

- finalité, utilisateurs, propriétaire métier et référent technique ;
- classification des données, base et compte dédiés, secrets et méthode de rotation ;
- fournisseur, DNS, adresse cible, certificat HTTPS, renouvellement et procédure de retour arrière ;
- authentification, autorisations, journaux, alertes et durée de conservation ;
- sauvegardes des fichiers et données, emplacement indépendant, rétention et test périodique de restauration ;
- version publiée, procédure de déploiement, tests de santé, dépendances et plan de mise à jour ;
- budget et quotas d’hébergement, seuils d’alerte et personne à contacter ;
- procédure d’incident, de retrait de contenu et de fin de vie du service.

Règles transversales :

- HTTPS obligatoire avant toute mise en ligne ; ne pas créer d’enregistrement A/AAAA/CNAME avant validation de la cible et de la fenêtre de changement.
- Un compte de base de données distinct par application, limité aux bases et opérations réellement nécessaires ; jamais de compte administrateur partagé.
- Séparer les cookies et les sessions par application ; limiter leur portée à l’hôte, activer les attributs de sécurité adaptés à HTTPS et ne pas partager de session par défaut.
- Stocker les secrets hors du dépôt et hors des dossiers servis publiquement ; limiter leur accès aux responsables habilités.
- Tester une restauration réelle et documenter le résultat, pas seulement la présence de fichiers de sauvegarde.
- Prévoir le retrait : arrêter les publications, archiver les données selon la politique approuvée, révoquer les identifiants, retirer l’enregistrement DNS et le certificat, puis mettre à jour l’inventaire.

## 7. Cycle de décision et de mise en service

1. **Demande :** le responsable métier décrit le besoin, les utilisateurs, les données, l’impact attendu et l’alternative sans nouveau sous-domaine.
2. **Évaluation :** le Pool Informatique confirme la faisabilité, les coûts, quotas, risques, dépendances et niveau de support.
3. **Décision :** documenter l’acceptation ou le refus dans un ADR ; pour un changement majeur, utiliser aussi une RFC selon les pratiques du dépôt.
4. **Préparation :** valider hébergement, DNS, HTTPS, contrôle d’accès, données, sauvegarde, journalisation, déploiement et retour arrière en environnement non productif.
5. **Autorisation :** obtenir l’accord des responsables habilités avant toute intervention sur DNS, hébergement ou production.
6. **Mise en service :** exécuter la procédure approuvée, vérifier les tests fonctionnels et de sécurité, puis consigner les résultats et le propriétaire opérationnel.
7. **Revue :** réexaminer périodiquement l’utilité, les accès, coûts, sauvegardes, dépendances et mises à jour ; retirer proprement les services sans responsable ou besoin actif.

Un service ne passe pas à l’étape suivante si un prérequis de sécurité, d’autorisation, de sauvegarde ou de responsabilité reste sans réponse.

## 8. Feuille de route proposée

### Étape A — Décisions et inventaire

- Désigner le responsable DNS et confirmer le fournisseur et les droits disponibles.
- Demander au fournisseur d’hébergement les quotas, capacités HTTPS, règles de sous-domaines, sauvegardes et possibilités de restriction d’accès.
- Vérifier le code et l’état réellement déployé pour le paramètre média mentionné dans le document source.
- Nommer les responsables de la préproduction et des médias ; faire approuver la politique de publication et de retrait des images.

**Livrable :** inventaire initial et décisions documentées. Aucune modification DNS n’est nécessaire à cette étape.

### Étape B — Préproduction protégée

- Concevoir l’isolation et les protections ; employer un jeu de données non sensible.
- Tester les accès, formulaires, journaux, neutralisation des effets externes, sauvegardes et retour arrière.
- N’ouvrir `test.` qu’après confirmation de l’hébergement et autorisation explicite.

### Étape C — Flux médias

- Mesurer la taille des médias suivis dans Git et sélectionner un périmètre pilote.
- Préparer l’optimisation et les métadonnées, sauvegarder les originaux et tester l’image de secours.
- Migrer seulement après validation des droits, de l’intégration, des caches et de la restauration ; vérifier ensuite que le dépôt est effectivement allégé.

### Étape D — Gestion interne et services futurs

- Revoir séparément les prérequis de sécurité et de gouvernance de la Gestion interne.
- Soumettre billetterie, espaces, API, bibliothèque, patrimoine et portail partenaires à une décision propre, seulement si le besoin est démontré.

## 9. Décisions restant à prendre

1. Qui détient le domaine et qui peut approuver/appliquer les changements DNS ?
2. Quelles capacités et limites contractuelles le fournisseur cPanel garantit-il ?
3. Le Centre approuve-t-il les priorités de préproduction et médias, sous réserve de leurs contrôles ?
4. Qui autorise la diffusion des photos, notamment celles de mineurs, et traite les demandes de retrait ?
5. Quels sont les responsables, budgets, objectifs de disponibilité et durées de conservation ?
6. Quelle politique de sauvegarde hors serveur et quel calendrier de tests de restauration sont acceptés ?
7. Quel processus institutionnel approuve les changements de production et leur retour arrière ?

## 10. Références du dépôt

- [Documentation générale](../README.md)
- [Architecture et déploiement](./architecture-deploiement.md)
- [Procédure de déploiement existante](../operations/deployment.md)
- [Modèle de sécurité](../security/security-model.md)
- [Modèle ADR](../adr/ADR-0001-template.md)

