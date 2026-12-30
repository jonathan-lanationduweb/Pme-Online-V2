# Blocs Elementor PME-Online

Extension `pme-online-widgets`, catégorie « PME-Online » dans l'éditeur. Elementor gratuit suffit.

- Un bloc affiche et envoie. Les règles métier, les droits et les données restent dans `pme-online-core`.
- Chaque valeur est échappée au rendu. Aucun bloc n'est mis en cache : le badge et les droits sont relus à chaque affichage.
- Dans l'éditeur, un bloc montre un aperçu et n'écrit rien.
- Elementor désactivé, les pages s'affichent avec les blocs et leurs réglages par défaut.
- Tous les blocs ont les mêmes réglages d'apparence : couleur des boutons et du texte, largeur, espace intérieur, arrondi, typographie des titres.
- Ils n'ont aucun rapport avec les widgets natifs de WordPress. Le thème n'a pas de zone de widgets, d'où le message de WordPress sur `widgets.php`.

Tests communs : `node tests/site.mjs editeur` insère, affiche et publie chaque bloc, puis coupe Elementor. `pages` contrôle l'affichage, `parcours` les actions.

## Recherche rapide (`pme-recherche`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Site::url |
| Droits | Tout public |
| États | Vide |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `label_quoi` | Libellé du premier champ | Texte | Métier ou nom |
| `exemple_quoi` | Exemple | Texte | Menuiserie, expert-comptable… |
| `ou` | Afficher le champ ville | Oui ou non | Oui |
| `label_ou` | Libellé du second champ | Texte | Ville ou département |
| `exemple_ou` | Exemple | Texte | Lyon, 69… |
| `bouton` | Bouton | Texte | Rechercher |

## Annuaire : filtres (`pme-annuaire-filtres`)

| | |
|---|---|
| Page | Annuaire |
| Service utilisé | Entreprises::RECHERCHE, secteurs |
| Droits | Tout public |
| États | Filtre inconnu ignoré, sans JavaScript |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `exemple` | Exemple dans la recherche | Texte | Nom, métier ou ville |
| `metier` | Filtre métier | Oui ou non | Oui |
| `region` | Filtre région | Oui ou non | Oui |
| `taille` | Filtre taille | Oui ou non | Oui |
| `verifiees` | Filtre « vérifiées » | Oui ou non | Oui |
| `collant` | Rester visible au défilement | Oui ou non | Oui |

## Annuaire : résultats (`pme-annuaire-liste`)

| | |
|---|---|
| Page | Annuaire |
| Service utilisé | Entreprises::chercher |
| Droits | Tout public |
| États | Résultats, aucun résultat, page suivante, erreur de lecture |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `par_page` | Fiches par page | Nombre, 1 à 50 | 10 |
| `tri_visible` | Afficher le tri | Oui ou non | Oui |
| `services` | Afficher les services | Oui ou non | Oui |
| `meta` | Afficher ville, effectif et date de création | Oui ou non | Oui |
| `bouton` | Bouton de la carte | Texte | Voir la fiche |
| `non_verifiee` | Mention des fiches non vérifiées | Texte | Non vérifiée |
| `vide_titre` | Titre si aucun résultat | Texte | Aucune entreprise ne correspond |
| `vide_texte` | Texte si aucun résultat | Texte long | Essayez d'élargir la zone, de retirer un filtre ou de chercher un métier voisin. |

## Annuaire : carte (`pme-annuaire-carte`)

| | |
|---|---|
| Page | Annuaire |
| Service utilisé | Entreprises::chercher |
| Droits | Tout public |
| États | Avec ou sans adresse localisée |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Sur la carte |
| `legende` | Afficher la légende | Oui ou non | Oui |
| `collant` | Rester visible au défilement | Oui ou non | Oui |

## Fiche : identité et badge (`pme-fiche-identite`)

| | |
|---|---|
| Page | Entreprise |
| Service utilisé | Site::ficheCourante, Entreprises::fiche |
| Droits | Tout public |
| États | Aucun badge, vérifiée, à renouveler, introuvable (404) |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `fiche_id` | Numéro de fiche (0 : celle de l'adresse) | Nombre, 0 à 999999999 | 0 |
| `ariane` | Afficher le fil d'Ariane | Oui ou non | Oui |
| `image` | Image de bannière | Image | vide |
| `siren` | Afficher le SIREN | Oui ou non | Oui |
| `texte_verifiee` | Texte du badge | Texte | Entreprise vérifiée |
| `texte_non` | Texte sans badge | Texte | Fiche non vérifiée |

## Fiche : présentation et registre (`pme-fiche-details`)

| | |
|---|---|
| Page | Entreprise |
| Service utilisé | Site::ficheCourante, Entreprises::fiche |
| Droits | Tout public |
| États | Fiche de source ou fiche complétée |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `fiche_id` | Numéro de fiche (0 : celle de l'adresse) | Nombre, 0 à 999999999 | 0 |
| `presentation` | Afficher la présentation | Oui ou non | Oui |
| `services` | Afficher les services | Oui ou non | Oui |
| `registre` | Afficher les données du registre | Oui ou non | Oui |
| `etablissements` | Afficher les établissements | Oui ou non | Oui |
| `sans_presentation` | Texte sans présentation | Texte long | L'entreprise n'a pas encore rédigé sa présentation. |

## Fiche : actions (`pme-fiche-actions`)

| | |
|---|---|
| Page | Entreprise |
| Service utilisé | Site::revendication, Site::contact |
| Droits | Bouton selon le compte et la fiche |
| États | Visiteur, membre, fiche déjà rattachée, demande en cours |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `fiche_id` | Numéro de fiche (0 : celle de l'adresse) | Nombre, 0 à 999999999 | 0 |
| `titre` | Titre | Texte | Cette entreprise est la vôtre ? |
| `texte` | Texte | Texte long | Revendiquez la fiche avec un justificatif. Après contrôle, vous pourrez la compléter et le badge bleu apparaîtra. |
| `bouton` | Bouton | Texte | Revendiquer cette fiche |
| `page_message` | Page Message (vide : bouton masqué) | Texte | vide |
| `page_devis` | Page Devis (vide : bouton masqué) | Texte | vide |
| `garantie` | Expliquer le badge | Oui ou non | Oui |

## Revendication de fiche (`pme-revendication`)

| | |
|---|---|
| Page | Revendiquer |
| Service utilisé | API /fichiers, /entreprises/{id}/revendication |
| Droits | Membre actif, sans entreprise |
| États | Visiteur renvoyé vers la connexion, fichier refusé, doublon, envoyé |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Revendiquer la fiche |
| `aide` | Aide | Texte long | Votre justificatif est chiffré et vu seulement par l'équipe de vérification. |
| `bouton` | Bouton | Texte | Envoyer ma demande |
| `succes` | Message après envoi | Texte long | Votre demande est enregistrée. L'équipe l'examine, vous serez prévenu par e-mail. |

## Mon dossier de vérification (`pme-dossier`)

| | |
|---|---|
| Page | Mon dossier |
| Service utilisé | Site::dossiers, API /verifications |
| Droits | Membre connecté, ses dossiers seulement |
| États | Aucun dossier, déposé, en revue, complément demandé, refusé, approuvé |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mon dossier |
| `vide` | Texte sans dossier | Texte long | Vous n'avez pas encore de demande. Rattachez d'abord votre compte à votre entreprise. |
| `historique` | Afficher les anciens dossiers | Oui ou non | Oui |

## Mon entreprise : rattachement (`pme-rattachement`)

| | |
|---|---|
| Page | Mon entreprise |
| Service utilisé | Site::trouver, Site::monEntreprise, API /entreprises, /verifications, /moi/rattachement |
| Droits | Membre actif |
| États | Visiteur, recherche, aucun résultat, fiche libre, fiche gérée, demande en attente, entreprise ajoutée, examen en cours, vérifiée, fiche non publiée, compte suspendu |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mon entreprise |
| `texte` | Texte avant la recherche | Texte long | Cherchez votre entreprise dans l'annuaire pour y rattacher votre compte. |
| `label` | Libellé de la recherche | Texte | Nom, SIREN ou SIRET |
| `bouton` | Bouton | Texte | Rechercher |
| `creation` | Permettre d'ajouter une entreprise absente | Oui ou non | Oui |
| `texte_creation` | Texte de l'ajout | Texte long | L'entreprise apparaîtra dans l'annuaire après vérification de votre justificatif. |
| `aide` | Aide du justificatif | Texte long | Votre justificatif est chiffré et vu seulement par l'équipe de vérification. |

## Connexion membre (`pme-connexion`)

| | |
|---|---|
| Page | Connexion |
| Service utilisé | API /session |
| Droits | Visiteur |
| États | Erreur neutre, blocage après trop d'essais, déjà connecté |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Bon retour |
| `texte` | Texte | Texte long | Connectez-vous pour gérer votre fiche. |
| `bouton` | Bouton | Texte | Se connecter |

## Création de compte (`pme-inscription`)

| | |
|---|---|
| Page | Inscription |
| Service utilisé | API /inscription, /confirmation, /inscription/fin |
| Droits | Visiteur |
| États | Erreur par champ, e-mail à confirmer, renvoi du lien, lien expiré, étape suivante selon le choix |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Créer un compte |
| `texte` | Texte | Texte long | Le compte est gratuit. Un e-mail vous permettra de confirmer votre adresse et de choisir votre mot de passe. |
| `bouton` | Bouton | Texte | Recevoir le lien |

## Mot de passe oublié (`pme-mot-de-passe`)

| | |
|---|---|
| Page | Mot de passe |
| Service utilisé | API /mot-de-passe |
| Droits | Visiteur |
| États | Réponse identique que le compte existe ou non |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mot de passe oublié |
| `texte` | Texte | Texte long | Indiquez votre adresse : vous recevrez un lien valable 30 minutes. |
| `bouton` | Bouton | Texte | Recevoir un lien |
