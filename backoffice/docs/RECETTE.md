# Rapport de recette, 30/12/2026

Poste local, Windows 11, Apache 2.4.65, PHP 8.3.28, MySQL 8.4.7, WordPress 7.2. Données fictives, base jetable `pme_online_v2_test`, instance séparée sur le port 9443. TLS vérifié dans tous les tests. Aucun service extérieur contacté pour les tests d'API.

## Résultats

| Série | Vérifications | Échecs | Durée |
|---|---|---|---|
| `recette.py droits` : hôtes, sessions, 7 rôles × 41 écrans, 7 rôles × 38 actions, 76 routes, CSRF, injections | 1264 | 0 | 72 s |
| `recette.py parcours` : accès croisés, fichiers, parcours, équipe, registre API, concurrence, traces | 197 | 0 | 87 s |
| `metier.php` : échéances, droits hors écran, saisies, migrations dans les deux sens | 35 | 0 | 5 s |
| Registre API : `tests.php` | 61 | 0 | 1 s |
| Registre API : `integration-tests.php` | 48 | 0 | 10 s |
| Registre API : `migration-tests.php` | 8 | 0 | 5 s |
| `ecrans.mjs` : 39 écrans en 1366 et 390 px, clavier, étiquettes, contrastes, débordements, erreurs JavaScript | 83 | 0 | 20 s |
| `front.py` : front servi en HTTPS comparé à la version `5805d49` | 133 | 0 | 5 s |
| `sauvegarde.php essai` : 48 tables restaurées, sommes identiques ; fichier altéré refusé | 2 | 0 | 4 s |

La recette ouvre deux sessions communes à ses deux parties : quelques vérifications y sont comptées deux fois.

## Rejouer
Depuis `backoffice/`, avec `PME_ENV=test` : `php outils/preparer.php`, une instance Apache sur 9443 utilisant `apache/pme-online-https.conf`, Mailpit lancé, puis :

    bash tests/lancer.sh
    php tests/metier.php migrations
    php outils/installer.php && php tests/jeu.php && node tests/ecrans.mjs captures

`metier.php migrations` vide les tables : relancer `installer.php` et `jeu.php` ensuite. Ces scripts refusent toute base qui n'est pas de test.

## Défauts trouvés et corrigés
- Deux connexions simultanées au même compte s'effaçaient l'une l'autre, et une session révoquée pouvait réapparaître. Les sessions ont maintenant leur propre table.
- La redirection de l'alias aurait contenu un nom de variable avec le port 443.
- Un serveur de courriels arrêté bloquait longtemps le planificateur. Il s'arrête après trois échecs de suite.
- Liens trop petits au doigt, pastilles étirées sur mobile, libellés du journal peu clairs.

## Réserves
- **Le front public n'est pas relié à l'API.** Il garde ses comptes de démonstration dans le navigateur. La refonte du front est hors mission.
- Antivirus : Windows Defender a analysé un vrai fichier sain. La détection d'un virus est testée par simulation, pour ne pas déclencher d'alerte sur le poste.
- Registre API : délais, erreurs 429 et 503 testés avec des réponses simulées. Aucun vrai fournisseur n'est branché.
- Accessibilité : contrôles automatiques et clavier. Pas d'essai avec un lecteur d'écran, ni d'audit WCAG complet.
- Performance : 0,15 à 0,25 s par page sans Xdebug, environ 1,7 s sous Wamp, où Xdebug est actif. Pas de test de charge.
- Pas de test d'intrusion par un tiers. Ces tests ne prouvent pas l'absence de faille.
- Journal en ajout seul dans l'application, pas dans la base.
- Le magasin de certificats de Firefox n'a pas été essayé.
- `curl` de Windows demande `--ssl-revoke-best-effort` : un certificat local n'a pas de liste de révocation.

## Décisions à prendre
Rien de ce qui suit n'est actif.

1. **Priorité La Nation du Web.** Le front écrit que les demandes web et numériques « passent d'abord par La Nation du Web » (`opportunites.html`, `devis.html`). La mission dit que ce n'est pas décidé. Le backoffice ne transfère rien : il faut soit décider, soit corriger le texte.
2. Source officielle pour vérifier les SIREN. Aujourd'hui : clé de contrôle, doublons et vérification humaine.
3. Vérification par courrier et par e-mail de domaine : fermées dans l'API.
4. Offres payantes, tarifs, quotas.
5. Durées de conservation.
6. Devis : la maquette E12 montre une entreprise, le front en accepte cinq. Le backoffice suit le front.
7. Un document antérieur rend la double authentification obligatoire pour l'équipe. La consigne du 30/12/2026, inactive, a été suivie.
8. Le compte client de démonstration du front possède un appel d'offres, alors que la v98 réserve la publication aux entreprises vérifiées.
9. Cercles, Rendez-vous, Blog, Ressources et FAQ : dans le front, sans module demandé.
10. Adresse canonique de production.
