# Rapport de recette, lot 2, 31/12/2026

Poste local, Windows 11, Apache 2.4.65, PHP 8.3.28, MySQL 8.4.7, WordPress 7.2, Elementor 4.4.6 gratuit, Vite 8.4.6. Données fictives, base jetable `pme_online_v2_test`, instance séparée sur le port 9443. TLS vérifié dans tous les tests. Aucun fournisseur d'API contacté.

## Résultats

| Série | Réussies | Échecs |
|---|---|---|
| `recette.py ecrans` : 9 rôles × 41 écrans dans wp-admin, puis leurs anciennes adresses | 1498 | 0 |
| `recette.py actions` : 9 rôles × 46 actions, jeton absent ou faux, essais par les anciennes adresses | 895 | 0 |
| `recette.py hotes` : hôtes, TLS, sessions, 89 routes d'API, injections | 433 | 0 |
| `recette.py natif` : écrans natifs × rôles, extensions, comptes, REST, profil, session | 584 | 0 |
| `recette.py parcours` : accès croisés, fichiers, parcours, équipe, registre API, concurrence | 202 | 0 |
| `inscription.py` : liens expirés, réutilisés, falsifiés, révoqués, demandes simultanées, connexion avant confirmation | 39 | 0 |
| `rattachement.py` : rejoindre, ajouter, renoncer, justificatif, refus et doublons | 50 | 0 |
| `membres.py` : liens des avis, messages, suspension, invitations, blocage, préférences | 105 | 0 |
| `site.mjs parcours` : inscription, annuaire → badge, refus, doublons, panne | 83 | 0 |
| `site.mjs editeur` : 81 blocs insérés et affichés, réglage publié ; droits ; Elementor coupé puis remis | 116 | 0 |
| `site.mjs pages` : pages publiques et pages de l'espace membre en 3 largeurs, clavier, contraste mesuré, sans JavaScript | 271 | 0 |
| `espace.mjs` : chaque action de l'espace membre dans un navigateur, et ses refus ; devis préparé sans compte puis envoyé ; tri des appels ; publications des membres absentes du fil public | 166 | 0 |
| `ecrans.mjs` : écrans d'administration en 1366 et 390 px, clavier, étiquettes, contrastes | 89 | 0 |
| `vite.mjs` : construction, développement HTTPS, rechargement, manifeste cassé | 13 | 0 |
| `metier.php` : échéances, sources, NAF, migrations dans les deux sens | 52 | 0 |
| Registre API : unitaires 61, intégration 48, migration 13, fiabilité 0.3.1 58 | 180 | 0 |
| `front.py` : fichiers du front statique identiques à `5805d49` | 133 | 0 |
| **Total** | **4909** | **0** |

Quelques vérifications de connexion sont communes à plusieurs séries et comptées dans chacune. L'ancienne interface étant retirée, ses séries ont disparu : elles comptaient 1 802 vérifications en double au lot 1. L'accueil et la déconnexion sont désormais ceux de WordPress, d'où 41 écrans et 46 actions métier au lieu de 42 et 47.

Dans la série complète, `site.mjs pages` a relevé un vrai défaut (étapes du devis trop petites au téléphone). `site.mjs pages` et `site.mjs parcours` se sont aussi arrêtées, car elles cherchaient l'ancien accueil. Défaut et tests corrigés, les deux séries ont été rejouées en entier sur une base neuve, sans échec. Les autres n'ont pas été rejouées après cette dernière retouche, limitée à la feuille de style.

`outils/elementor.php` pose encore Elementor 4.4.5, dont l'empreinte est contrôlée.

Autres contrôles, faits à l'étape 3 et non rejoués : installation neuve du thème (`npm ci`, construction identique, 0 vulnérabilité), sauvegarde restaurée à l'identique, planificateur suspendu (54 tables, deux essais), historique Git sans secret trouvé.

## Rejouer
Depuis `backoffice/`, avec `PME_ENV=test` : `php outils/preparer.php`, une instance Apache sur 9443 utilisant `apache/pme-online-https.conf`, Mailpit lancé, puis :

    bash tests/lancer.sh
    node tests/vite.mjs
    python tests/front.py

Python avec Pillow est nécessaire pour la mesure de contraste. Ces scripts refusent toute base qui n'est pas de test.

## Restauration
Planificateur PME-Online suspendu : 54 tables identiques, deux fois. Planificateur en marche : trois tables diffèrent. `options` et `taches` gardent l'heure du dernier passage, `sessions` celle de la dernière activité d'une personne connectée. Aucune table métier n'est touchée.

## Défauts trouvés et corrigés
### Portage du front
- Les pages livrées auparavant avaient les fonctions, mais ni la mise en page ni le contenu du front. Aucune série ne comparait les deux. Le portage a été contrôlé page par page, côte à côte, à l'œil. Cette comparaison n'est pas automatisée.
- Sur une base neuve, l'installateur pouvait laisser une image comme page d'accueil.
- Un texte de l'accueil avait la couleur de son fond.
- Au téléphone : pastille « Connexion » active sur la page d'inscription, liens du fil d'Ariane et étapes du devis trop petits.

### Lot 2, espace membre
- Le bouton « Supprimer » d'un sujet s'affichait même quand d'autres avaient répondu, alors que le serveur refuse. Il ne s'affiche plus.
- Une liste sans choix par défaut n'était pas signalée comme obligatoire avant l'envoi.
- La mesure de contraste prenait un fond transparent pour un fond plein. Elle mélange maintenant les couches.
- Sept protections retirées une à une : chaque retrait est détecté.

### Lot 2, inscription et rattachement
- Après correction de l'adresse, le bouton de renvoi se débloquait trop tôt.
- Neuf protections retirées une à une, chacune sur une base neuve : chaque retrait est détecté.

### Avant le lot 2
- Un compte était créé avant la confirmation de l'adresse. Il ne l'est plus qu'après, avec un mot de passe choisi par le propriétaire de l'adresse.
- Le compteur de demandes refusait tout le monde quand plusieurs demandes arrivaient ensemble.
- Registre API 0.3.1 : voir `MODIFICATIONS-0.3.1.md`.
- Liens des avis en erreur, avis perdus, envoi à un membre suspendu, refus d'invitation définitif, préférences effacées.
- Deux invitations simultanées pouvaient provoquer une erreur 500. Deux avis du même genre créés dans la même seconde n'en faisaient qu'un.
- Pour contrôler les essais, 12 protections ont été retirées une à une, plus celle des avis : chaque retrait est détecté.

### Lot 1
- Publier une page dans Elementor avec le rôle « Mise en page » la remettait en attente : elle quittait le site. Il manquait le droit `publish_posts`. Les articles restent fermés à ce rôle.
- Texte d'accueil trop peu contrasté sur mobile (4,25 pour 4,5 exigés), et aucun fond sombre si la photo ne charge pas.
- **WordPress remplaçait notre politique de contenu dans tout wp-admin.** Un script extérieur se chargeait dans l'éditeur Elementor. La politique complète est rétablie et contrôlée sur chaque écran, pour chaque rôle.
- L'administration native appelait Gravatar et Google Fonts. Les deux sont coupés. Les avatars se réactivent dans Réglages > Commentaires.
- Changer d'e-mail depuis le profil natif envoyait la confirmation avant de demander le mot de passe.
- Un écran refusé répondait « introuvable » au lieu de « accès refusé ».
- Tableau défilant sans contour visible au clavier.

## Réserves
- **Elementor 4.4.5 laisse deux avertissements PHP** quand une personne non responsable enregistre une page contenant un titre. Sans effet constaté. Code tiers, non modifié, ignoré précisément par la recette.
- Elementor charge l'éditeur de code de son bloc « HTML » depuis un site extérieur. Notre politique de contenu le bloque : ce champ reste un texte simple, sans coloration.
- Guide, académie, blog et pages légales : `outils/demo.php` pose des contenus d'exemple, sur un poste local seulement. À remplacer avant toute mise en ligne.
- Elementor coupé, les pages restent lisibles et utilisables, avec une mise en page simplifiée.
- Messages et publications : texte seul, sans pièce jointe ni image.
- Annuaire France Gratuit : aucune API publique trouvée, données fictives seulement. Recherche d'Entreprises et Google : aucun appel réel.
- Les encarts promotionnels d'Elementor restent affichés dans wp-admin, comme toute fonction native.
- Antivirus : la détection d'un virus est testée par simulation.
- Accessibilité : contrôles automatiques et clavier. Pas d'essai avec un lecteur d'écran, ni d'audit WCAG complet.
- Pas de test de charge, pas de test d'intrusion par un tiers. Ces tests ne prouvent pas l'absence de faille.
- Journal en ajout seul dans l'application, pas dans la base.
- Firefox n'a pas été essayé.

## Licences
- Le thème est écrit pour PME-Online. Le modèle de départ `oguilleux`, sans licence, n'a pas été copié.
- WordPress et Elementor sont sous GPL et ne sont pas versionnés. Outils de construction : MIT, MPL-2.0, Apache-2.0, ISC, BSD. Ils ne sont pas livrés au navigateur.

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
9. Cercles et Rendez-vous : dans le front, sans module demandé.
10. Adresse canonique de production.
