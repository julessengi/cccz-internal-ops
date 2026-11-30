# Déploiement et infrastructure

## État observé

La production est hébergée sur cPanel avec PHP/MySQL. Une configuration Docker Compose est fournie pour une préproduction d'équipe sur le réseau local : application PHP/Apache et base MySQL de développement isolée. Elle ne se connecte pas à la base de production et ne constitue pas un déploiement de production.

Le dépôt ne contient pas de configuration explicite de déploiement, de CI/CD ni d’infrastructure as-code. Le projet semble être hébergé selon un modèle classique PHP/MySQL, mais la configuration réelle du serveur, du nom de domaine et du certificat HTTPS n’est pas documentée dans le code.

## Composants évidents

- site public : HTML/CSS/JS
- serveur web : PHP qui interprète le formulaire de contact
- base de données : MySQL locale / serveur MySQL
- ressources statiques : images, CSS, JS

## À confirmer

- domaine de production,
- espace d’hébergement,
- mécanisme de DNS,
- certificat SSL/TLS,
- pipeline CI/CD,
- procédures de backup et rollback,
- environnement dev / staging / prod,
- stratégie de logs et monitoring,
- ordinateur hôte de la préproduction, adresse privée fixe/réservée et collaborateurs autorisés sur le réseau local.

## Recommandation

Plutôt que d’introduire une architecture lourde, le projet doit rester simple et documenté :

- environnement unique ou standardisé,
- script de déploiement minimal,
- variables d’environnement,
- sauvegardes automatiques,
- tests de santé et validation des pages clés,
- accès à la préproduction limité au réseau local privé et aucun port MySQL publié.
