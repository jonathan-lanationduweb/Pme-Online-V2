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
| `page_message` | Page Message (vide : bouton masqué) | Texte | /messages/ |
| `page_devis` | Page Devis (vide : bouton masqué) | Texte | /devis/ |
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

## Espace membre : menu (`pme-espace-menu`)

| | |
|---|---|
| Page | Pages de l'espace membre |
| Service utilisé | Site::compteurs |
| Droits | Membre connecté |
| États | Page courante marquée, compteurs de non lus, visiteur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mon espace |

## Compte : profil et adresse (`pme-profil`)

| | |
|---|---|
| Page | Mon compte |
| Service utilisé | API /moi, /moi/adresse, /adresse/confirmation |
| Droits | Membre connecté |
| États | Visiteur, erreur par champ, enregistré |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Profil |

## Compte : mot de passe et appareils (`pme-securite`)

| | |
|---|---|
| Page | Mon compte |
| Service utilisé | API /moi/mot-de-passe, /moi/appareils |
| Droits | Membre connecté |
| États | Mot de passe refusé, adresse en attente, appareil déconnecté, compte suspendu |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mot de passe |

## Compte : e-mails (`pme-preferences`)

| | |
|---|---|
| Page | Mon compte |
| Service utilisé | API /moi |
| Droits | Membre connecté |
| États | Enregistré |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | E-mails |
| `texte` | Texte | Texte long | Les notifications restent toujours visibles sur le site. |

## Compte : confidentialité et données (`pme-confidentialite`)

| | |
|---|---|
| Page | Mon compte |
| Service utilisé | API /moi, /moi/blocages, /moi/export |
| Droits | Membre connecté |
| États | Aucune personne bloquée, mot de passe refusé, compte effacé, dernier administrateur averti |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Confidentialité |

## Compte : décisions et recours (`pme-decisions`)

| | |
|---|---|
| Page | Mon compte |
| Service utilisé | Moderation::decisions, API /decisions/{id}/recours |
| Droits | Membre connecté, même suspendu |
| États | Aucune décision, recours possible, recours déposé, compte suspendu |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Décisions de modération |
| `vide` | Texte sans décision | Texte long | Aucune décision ne vous concerne. |

## Notifications (`pme-notifications`)

| | |
|---|---|
| Page | Notifications |
| Service utilisé | Avis::liste, API /notifications/lues |
| Droits | Membre connecté |
| États | Vide, non lues, lues, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `vide` | Texte sans notification | Texte | Vous n'avez aucune notification. |

## Entreprise : modifier la fiche (`pme-fiche-edition`)

| | |
|---|---|
| Page | Ma fiche |
| Service utilisé | Site::maVitrine, API /entreprises/{id} |
| Droits | Administrateur de l'entreprise |
| États | Sans entreprise, demande en cours, simple membre en lecture, champ refusé, modification simultanée |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Présentation |
| `texte` | Texte | Texte long | Ces informations sont publiées sur la fiche de l'annuaire. |

## Entreprise : équipe (`pme-equipe`)

| | |
|---|---|
| Page | Ma fiche |
| Service utilisé | Entreprises::equipe, API /entreprises/{id}/membres |
| Droits | Membre de l'entreprise, décisions pour l'administrateur |
| États | Demandes, départ, dernier administrateur averti |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Équipe |
| `texte` | Texte | Texte long | Acceptez seulement les personnes qui travaillent dans l'entreprise. |

## Fiche : suivre et équipe visible (`pme-fiche-membres`)

| | |
|---|---|
| Page | Entreprise |
| Service utilisé | Entreprises::equipeVisible, API /entreprises/{id}/suivi |
| Droits | Lecture publique, actions pour un membre actif |
| États | Visiteur : rien ; personne visible seulement si elle l'a choisi |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | L'équipe |
| `suivre` | Afficher « Suivre cette entreprise » | Oui ou non | Oui |

## Réseau : publier (`pme-publier`)

| | |
|---|---|
| Page | Réseau |
| Service utilisé | API /publications |
| Droits | Entreprise vérifiée |
| États | Non vérifié : explication, texte vide |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `label` | Libellé | Texte | Votre publication |
| `aide` | Aide | Texte | Texte seul, 3 000 caractères au plus. |
| `bouton` | Bouton | Texte | Publier |

## Réseau : publications (`pme-fil`)

| | |
|---|---|
| Page | Réseau |
| Service utilisé | Reseau::fil, API /publications |
| Droits | Membre actif |
| États | Vide, suivis seulement, publication seule avec commentaires, introuvable |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `vide` | Texte sans publication | Texte | Aucune publication pour le moment. |

## Réseau : relations (`pme-relations`)

| | |
|---|---|
| Page | Réseau |
| Service utilisé | Reseau::relations, Reseau::suggestions, API /membres |
| Droits | Membre actif |
| États | Reçues, envoyées, acceptées, suggestions, vide |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Mes relations |
| `vide` | Texte sans relation | Texte long | Vous n'avez pas encore de relation. Invitez une personne depuis la fiche de son entreprise. |
| `suggestions` | Afficher les suggestions | Oui ou non | Oui |

## Messages (`pme-conversations`)

| | |
|---|---|
| Page | Messages |
| Service utilisé | Messagerie::liste, Messagerie::lire, API /conversations |
| Droits | Membre actif, ses conversations seulement |
| États | Vide, premier message, attente d'accord, ouverte, refusée, bloquée, messages anciens, introuvable |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `vide` | Texte sans conversation | Texte | Vous n'avez aucune conversation. |

## Forum : catégories (`pme-forum-categories`)

| | |
|---|---|
| Page | Forum |
| Service utilisé | Forum::categories |
| Droits | Tout public |
| États | Catégorie choisie |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | Catégories |
| `descriptions` | Afficher les descriptions | Oui ou non | Non |

## Forum : sujets (`pme-forum-liste`)

| | |
|---|---|
| Page | Forum |
| Service utilisé | Forum::liste |
| Droits | Tout public, noms abrégés pour un visiteur |
| États | Vide, recherche sans résultat, résolus, sans réponse, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `label` | Libellé de la recherche | Texte | Rechercher dans le forum |
| `bouton` | Bouton | Texte | Ouvrir un sujet |
| `vide` | Texte sans sujet | Texte | Aucun sujet pour le moment. Ouvrez le premier. |

## Forum : sujet et réponses (`pme-forum-sujet`)

| | |
|---|---|
| Page | Sujet |
| Service utilisé | Forum::lire, API /forum |
| Droits | Lecture publique, réponse pour une entreprise vérifiée |
| États | Introuvable (404), visiteur, non vérifié, fermé, résolu, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre de la réponse | Texte | Répondre |
| `bouton` | Bouton | Texte | Publier ma réponse |

## Forum : nouveau sujet (`pme-forum-nouveau`)

| | |
|---|---|
| Page | Nouveau sujet |
| Service utilisé | API /forum/sujets |
| Droits | Entreprise vérifiée |
| États | Visiteur, non vérifié, brouillon, aperçu, erreur par champ |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `bouton` | Bouton | Texte | Publier le sujet |
| `charte_titre` | Titre des règles | Texte | Règles du forum |
| `charte` | Règles | Texte long | Écrivez en votre nom et restez courtois.

Ne publiez pas de coordonnées ni d'informations sur vos clients.

Pas de publicité : répondez à la question posée. |

## Signalement (`pme-signaler`)

| | |
|---|---|
| Page | Signaler |
| Service utilisé | API /signalements |
| Droits | Contenu public : tout public. Autres contenus : membre connecté |
| États | Contenu inconnu, visiteur avec e-mail, déjà signalé, envoyé |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `texte` | Texte | Texte long | L'auteur du contenu ne sait pas qui l'a signalé. |
| `bouton` | Bouton | Texte | Envoyer le signalement |
| `succes` | Message après envoi | Texte long | Votre signalement est enregistré. L'équipe l'examine et vous informera de la décision. |
| `sans_objet` | Texte sans contenu | Texte | Aucun contenu n'est indiqué. |

## Devis : demander (`pme-devis-demande`)

| | |
|---|---|
| Page | Demander un devis |
| Service utilisé | Devis::lire, API /devis |
| Droits | Membre actif |
| États | Visiteur, aucune entreprise choisie, cinq au plus, pièce refusée, brouillon, envoyée |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `bouton` | Bouton | Texte | Envoyer ma demande |

## Devis : suivi et réponses (`pme-devis-liste`)

| | |
|---|---|
| Page | Mes devis |
| Service utilisé | Devis::envoyees, Devis::recues, API /devis |
| Droits | Demandeur et entreprises sollicitées |
| États | Envoyés, reçus, vide, détail, réponse, décliné, retenu, clos, expiré, introuvable |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `texte` | Texte | Texte | Vos demandes et les réponses reçues. |
| `vide` | Texte sans demande | Texte | Vous n'avez pas encore demandé de devis. |

## Appels d'offres : liste (`pme-appels-liste`)

| | |
|---|---|
| Page | Appels d'offres |
| Service utilisé | Appels::liste |
| Droits | Membre actif |
| États | Visiteur, vide, filtres, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `bouton` | Bouton | Texte | Publier un appel d'offres |
| `vide` | Texte sans appel | Texte | Aucun appel d'offres ouvert pour le moment. |

## Appels d'offres : détail et réponse (`pme-appel-detail`)

| | |
|---|---|
| Page | Appel d'offres |
| Service utilisé | Appels::lire, Appels::offres, API /appels |
| Droits | Lecture : membre actif. Réponse : entreprise vérifiée |
| États | Candidat, acheteur, brouillon, clos, attribué, annulé, introuvable |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre de la réponse | Texte | Répondre |
| `rappel` | Rappel | Texte long | Les autres entreprises ne voient pas votre réponse. |

## Appels d'offres : publier (`pme-appel-publier`)

| | |
|---|---|
| Page | Publier un appel d'offres |
| Service utilisé | API /appels |
| Droits | Entreprise vérifiée |
| États | Non vérifié, délai trop court, budgets inversés, brouillon, publié |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `bouton` | Bouton | Texte | Publier l'appel d'offres |

## Appels d'offres : les miens (`pme-appels-miens`)

| | |
|---|---|
| Page | Mes appels d'offres |
| Service utilisé | Appels::miens |
| Droits | Entreprise vérifiée |
| États | Appels publiés, réponses envoyées, vide |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `texte` | Texte | Texte | Les appels d'offres de votre entreprise. |
| `vide` | Texte sans appel | Texte | Votre entreprise n'a pas encore publié d'appel d'offres. |

## Guide : fiches (`pme-guide-liste`)

| | |
|---|---|
| Page | Guide |
| Service utilisé | Editorial::publies |
| Droits | Tout public |
| États | Vide, filtre, recherche sans résultat |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `label` | Libellé de la recherche | Texte | Rechercher une fiche |
| `vide` | Texte sans fiche | Texte | Aucune fiche publiée pour le moment. |

## Guide : une fiche (`pme-guide-fiche`)

| | |
|---|---|
| Page | Fiche du guide |
| Service utilisé | Editorial::publie |
| Droits | Tout public |
| États | Introuvable (404), date de vérification, sources |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `rappel` | Rappel | Texte long | Cette fiche ne remplace pas un conseil professionnel. |

## Académie : cours (`pme-academie-liste`)

| | |
|---|---|
| Page | Académie |
| Service utilisé | Editorial::publies |
| Droits | Tout public |
| États | Vide, progression du membre |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `label` | Libellé de la recherche | Texte | Rechercher un cours |
| `vide` | Texte sans cours | Texte | Aucun cours publié pour le moment. |

## Académie : un cours (`pme-cours`)

| | |
|---|---|
| Page | Cours |
| Service utilisé | Editorial::publie, API /contenus/academie/{id}/progression |
| Droits | Lecture publique, progression pour un membre |
| États | Introuvable (404), visiteur sans progression, module terminé |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `visiteur` | Texte pour un visiteur | Texte | Connectez-vous pour garder votre progression. |

## Blog : articles (`pme-blog`)

| | |
|---|---|
| Page | Blog |
| Service utilisé | Articles WordPress publiés |
| Droits | Tout public |
| États | Aucun article, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `nombre` | Articles par page | Nombre, 1 à 30 | 9 |
| `vide` | Texte sans article | Texte | Aucun article publié pour le moment. |

## Questions et réponses (`pme-questions`)

| | |
|---|---|
| Page | Questions fréquentes |
| Service utilisé | Aucun |
| Droits | Tout public |
| États | Vide, question ouverte |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `titre` | Titre | Texte | vide |
| `questions` | Questions : la question sur une ligne, la réponse dessous, une ligne vide entre deux | Texte long | vide |
