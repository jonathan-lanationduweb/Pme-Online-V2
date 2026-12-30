# Rapport de recette, lot 1, 30/12/2026

Poste local, Windows 11, Apache 2.4.65, PHP 8.3.28, MySQL 8.4.7, WordPress 7.2, Elementor 4.4.5 gratuit, Vite 8.4.6. Données fictives, base jetable `pme_online_v2_test`, instance séparée sur le port 9443. TLS vérifié dans tous les tests. Aucun fournisseur d'API contacté.

## Résultats

| Série | Réussies | Échecs |
|---|---|---|
| `recette.py ecrans` dans wp-admin : 9 rôles × 42 écrans | 710 | 0 |
| `recette.py actions` dans wp-admin : 9 rôles × 47 actions, jeton absent ou faux | 485 | 0 |
| `recette.py hotes` dans wp-admin : hôtes, TLS, sessions, 76 routes d'API, injections | 405 | 0 |
| `recette.py natif` dans wp-admin : écrans natifs × rôles, extensions, comptes, REST, profil, session | 584 | 0 |
| `recette.py parcours` dans wp-admin : accès croisés, fichiers, parcours, équipe, registre API, concurrence | 202 | 0 |
| `recette.py ecrans` dans l'ancienne interface : 9 rôles × 42 écrans | 710 | 0 |
| `recette.py actions` dans l'ancienne interface : 9 rôles × 47 actions, jeton absent ou faux | 485 | 0 |
| `recette.py hotes` dans l'ancienne interface : hôtes, TLS, sessions, 76 routes d'API, injections | 405 | 0 |
| `recette.py parcours` dans l'ancienne interface : accès croisés, fichiers, parcours, équipe, registre API, concurrence | 202 | 0 |
| `site.mjs parcours` : annuaire → fiche → revendication → justificatif → validation → badge, refus, doublons, panne | 61 | 0 |
| `site.mjs editeur` : 12 blocs insérés, réglés, publiés ; droits ; Elementor coupé puis remis | 47 | 0 |
| `site.mjs pages` : 16 pages en 3 largeurs, clavier, contraste mesuré sur la photo, sans JavaScript | 92 | 0 |
| `ecrans.mjs` : écrans d'administration en 1366 et 390 px, clavier, étiquettes, contrastes | 89 | 0 |
| `vite.mjs` : construction, développement HTTPS, rechargement, manifeste cassé | 13 | 0 |
| `metier.php` : échéances, sources, NAF, migrations dans les deux sens | 52 | 0 |
| Registre API : unitaires, intégration, migration | 117 | 0 |
| Front statique, comparé à `5805d49` | 133 | 0 |
| **Total** | **4792** | **0** |

Quelques vérifications de connexion sont communes à plusieurs séries et comptées dans chacune. Les séries dans l'ancienne interface disparaîtront avec elle.

Autres contrôles : installation neuve du thème (`npm ci`, construction identique, 0 vulnérabilité), sauvegarde restaurée à l'identique (51 tables), historique Git sans secret trouvé.

## Rejouer
Depuis `backoffice/`, avec `PME_ENV=test` : `php outils/preparer.php`, une instance Apache sur 9443 utilisant `apache/pme-online-https.conf`, Mailpit lancé, puis :

    bash tests/lancer.sh
    node tests/vite.mjs

Python avec Pillow est nécessaire pour la mesure de contraste. Ces scripts refusent toute base qui n'est pas de test.

## Défauts trouvés et corrigés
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
- Pages Message et Devis non faites : leurs boutons sont masqués sur la fiche.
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
9. Cercles, Rendez-vous, Blog, Ressources et FAQ : dans le front, sans module demandé.
10. Adresse canonique de production.
