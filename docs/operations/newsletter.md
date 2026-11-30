# Newsletter et gestion des e-mails CCCZ

## Fonctionnement livré

Le formulaire d'inscription est intégré à `actualites.html` et conserve le thème vert, or et blanc du site. Le traitement PHP est isolé dans `newsletter/`.

1. Le visiteur saisit son adresse et coche explicitement son consentement.
2. Le serveur valide les données, enregistre une inscription au statut `pending` et envoie un e-mail de confirmation.
3. Le lien personnel confirme l'adresse ; le statut devient `active`.
4. Le message de bienvenue HTML responsive est alors envoyé automatiquement avec les coordonnées officielles du Centre.
5. Le lien de désinscription ouvre une page de confirmation ; le retrait est effectué par POST et le statut passe à `unsubscribed`.

Les jetons sont générés avec un générateur cryptographique ; seuls leurs condensats SHA-256 sont conservés en base. Les doublons sont traités et les données du formulaire ne sont pas insérées dans le contenu HTML sans échappement.

## Fichiers concernés

- `actualites.html`, `css/newsletter.css`, `js/newsletter.js` : interface et validation asynchrone.
- `newsletter/common.php` : connexion DB, gabarit d'e-mail et transport PHP `mail()`.
- `newsletter/subscribe.php`, `confirm.php`, `unsubscribe.php` : cycle d'inscription.
- `migrations/0004_newsletter_subscribers.sql` : structure de la table.
- `db.php` : création idempotente de la table pour rester cohérent avec l'initialisation actuelle du projet.
- `docker/msmtprc`, `docker/php-mail.ini`, `compose.yaml` : transport SMTP local vers Mailpit.

## Coordonnées et identité

Expéditeur technique : `noreply@ccclezoo.cd` (réponse dirigée vers `contact@ccclezoo.cd`). Créer et vérifier cette adresse ou un alias dans cPanel avant la mise en production.  
Adresse : Avenue Kasa-Vubu nº 01, Gombe, Kinshasa, RDC  
Téléphone : +243 81 82 59 999  
Signature : « La culture, c’est l’âme d’une nation. »

L'URL des liens est tirée de `APP_URL`. En production, elle doit être une URL HTTPS publique correcte du domaine effectivement publié.

## Préproduction Docker / Mailpit

Mailpit est un bac à sable de messagerie : les e-mails émis depuis le conteneur web sont capturés et consultables dans son interface locale, sans être transmis aux destinataires réels.

1. Créer `.env.docker` à partir de `.env.docker.example` et remplacer les deux mots de passe de développement par des valeurs longues et distinctes.
2. Démarrer Docker Desktop.
3. Depuis la racine du projet : `docker compose --env-file .env.docker up --build -d`.
4. Ouvrir le site sur `http://127.0.0.1:8080`.
5. Ouvrir la boîte de test Mailpit sur `http://127.0.0.1:8025`.
6. Faire une inscription avec une adresse de test, ouvrir le message de confirmation dans Mailpit, confirmer, puis vérifier le message de bienvenue.

Les ports SMTP 1025 et interface 8025 sont liés à `127.0.0.1` uniquement. Mailpit ne doit jamais être exposé publiquement ni utilisé comme serveur de messagerie de production. La boîte de test est persistée dans le volume Docker `mailpit-data`.

## Configuration cPanel avant publication

- Faire une sauvegarde complète des fichiers et de la base de production.
- Vérifier le domaine exact et son HTTPS ; définir `APP_URL=https://<domaine-public>` dans le fichier `.env` hors du document root.
- Vérifier que `contact@ccclezoo.cd` existe et que l'hébergement autorise l'envoi PHP `mail()`.
- Configurer SPF, DKIM et DMARC dans cPanel (Zone Editor / Email Deliverability) pour le domaine expéditeur.
- Vérifier que la base de production autorise la création de la table newsletter ; la table est créée par `db.php` à l'initialisation, et le SQL de migration est fourni pour contrôle.
- Publier les fichiers PHP, CSS, JS et le nouveau dossier `newsletter/` ; ne jamais téléverser `.env.docker`, ni exposer le fichier `.env`.
- Tester un abonnement réel avec une adresse interne autorisée, confirmer, vérifier le message de bienvenue, puis tester la désinscription.
- Contrôler les journaux PHP/cPanel et la délivrabilité. `mail()` qui retourne vrai signifie que le MTA local a accepté le message, pas que le destinataire l'a reçu.

## Limites et évolutions recommandées

- Mailpit ne gère que les e-mails de développement. Il n'est pas un CRM ni une console d'envoi de campagnes.
- Pour des campagnes régulières, envisager un service transactionnel/newsletter dédié, avec authentification SMTP/API, gestion des rebonds, plaintes et désinscriptions.
- Ajouter ultérieurement une interface d'administration protégée pour consulter les abonnés actifs, exporter une liste consentie et suivre les statistiques.
- Prévoir une politique de confidentialité dédiée et une durée de conservation documentée.

## Historique des modifications

- 2026-11-19 : ajout du formulaire newsletter, du parcours de confirmation, du message de bienvenue HTML, du lien de désinscription, du schéma MySQL et du service Mailpit Docker.
- 2026-11-19 : documentation des paramètres de préproduction et des contrôles requis avant cPanel.
