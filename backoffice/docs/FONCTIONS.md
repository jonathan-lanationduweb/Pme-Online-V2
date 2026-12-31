# Fonctions, droits et statuts

## Correspondance maquettes → backoffice

Tous les droits sont contrôlés côté serveur, à l'écran comme dans l'action. Les tests cités sont dans `tests/recette.py` et `tests/metier.php`.

| Maquettes | Module | Écrans | Droit | API `pme/v1` | Tests |
|---|---|---|---|---|---|
| E02, E03, E04, E23 | Comptes | Membres, fiche, export, effacement | `pme_membres` | session, inscription, confirmation, mot-de-passe, moi | Connexion, parcours, effacement |
| E19, E20 | Vérification et badge | Vérifications, dossier, pièces | `pme_verifier`, `pme_pieces` | verifications, fichiers | Dossier, badge, quarantaine |
| E01, E05, E06 | Annuaire | Entreprises, fiche, secteurs, sources | `pme_entreprises` | entreprises, secteurs | Recherche, accès croisés, conflit |
| E07, E21 | Réseau | Réseau | `pme_moderer` | publications, relations, suivi, blocage | Droits, XSS |
| E02, E19 | Rattachement | Page publique `/mon-entreprise/` ; décisions dans la fiche entreprise | Membre actif | entreprises, verifications, moi/rattachement | `tests/rattachement.py` |
| E08 | Messagerie | Compteurs, jamais les textes | `pme_moderer` | conversations | Contenu caché, lecture tracée |
| E09, E10, E11 | Forum | Sujets, réponses, catégories | `pme_forum` | forum | Idempotence, solution |
| E12, E13, E13a | Devis | Suivi sans le texte des demandes | `pme_echanges` | devis | 5 destinataires au plus, choix unique, expiration |
| E14, E15, E16 | Appels d'offres | Suivi | `pme_echanges` | appels | Comparaison au seul demandeur, 10 jours |
| E17, E17a | Guide | Liste, fiche | `pme_rediger`, `pme_publier` | contenus/guide | Conflit, date de vérification |
| E18, E18a | Académie | Liste, cours et modules | `pme_rediger`, `pme_publier` | contenus/academie | Progression |
| E24 | Notifications | Courriels | `pme_technique` | notifications, moi | Envoi, relance, unicité |
| E25 | Pages légales | Versions | `pme_legal` | pages | Versions, mot de passe |
| E26 | Offres | État « non décidé » | `pme_equipe` | aucune | Rien d'actif |
| E27, E28 | Signalements | Signalements, recours | `pme_moderer`, `pme_recours` | signalements, decisions | Décision, recours, juge et partie |
| E29 | Priorité La Nation du Web | État « non décidé » | `pme_equipe` | aucune | Rien d'actif |
| Sans numéro | API, tâches, équipe, journal | Écrans du même nom | `pme_view_apis`, `pme_manage_apis`, `pme_technique`, `pme_equipe`, `pme_journal` | aucune | Registre, rôles, dernier responsable |

Il n'y a pas de maquette E22.

Présents dans le front, non faits : Cercles et Rendez-vous.

## Pages du site public

Chaque page est une page WordPress modifiable dans Elementor. Les adresses des fiches (`/forum/12-titre/`, `/guide/4-titre/`…) affichent la page de détail correspondante.

| Page | Adresse | Qui |
|---|---|---|
| Mon compte | `/mon-compte/` | Membre |
| Ma fiche et mon équipe | `/ma-fiche/` | Membre ; modification par l'administrateur de l'entreprise |
| Notifications | `/notifications/` | Membre |
| Réseau | `/reseau/` | Contenus déjà publics (forum, appels, guide) pour tous ; publications lisibles par les membres ; publication réservée aux entreprises vérifiées |
| Messages | `/messages/` | Membre |
| Forum, sujet, nouveau sujet | `/forum/`, `/forum/<numéro>/`, `/nouveau-sujet/` | Lecture publique ; écriture réservée aux entreprises vérifiées |
| Signaler | `/signaler/` | Tout public |
| Devis, mes devis | `/devis/`, `/mes-devis/` | Demande préparée sans compte, gardée dans le navigateur ; envoi et suivi réservés aux membres |
| Opportunités | `/opportunites/` | Tout public |
| Appels d'offres | `/appels-d-offres/`, `/publier-un-appel/`, `/mes-appels/` | Liste résumée publique ; dossier réservé aux membres ; publication et réponse réservées aux entreprises vérifiées |
| Ressources, guide, académie, blog, questions fréquentes | `/ressources/`, `/guide/`, `/academie/`, `/blog/`, `/questions-frequentes/` | Tout public ; progression des cours pour les membres |

Le guide et l'académie se rédigent dans leurs menus de wp-admin, le blog dans les articles de WordPress. Tant que rien n'est publié, la page le dit.

## Rôles

| Rôle | Peut |
|---|---|
| Responsable de la plateforme | Tout, dont l'équipe, les recours et les pages légales |
| Vérification | Entreprises, secteurs, dossiers, badges, justificatifs |
| Modération | Signalements, masquage, réseau, forum |
| Rédaction | Guide, Académie |
| Support | Membres, suivi des devis et des appels |
| Gestion des API | Registre, tâches, courriels |
| Audit | Lecture du journal et du registre API |
| Mise en page | Pages du site dans Elementor, médias. Ni articles, ni réglages |
| Éditeur, Auteur, Contributeur | Rôles d'origine de WordPress, droits d'origine. Pas d'Elementor, aucun écran métier |
| Abonné | Rôle d'origine, sans accès à l'administration |

Le droit « Extensions et thèmes » s'ajoute à un responsable, personne par personne. Un membre du site ne peut recevoir aucun rôle d'équipe depuis WordPress, et son compte ne s'efface que par Comptes > Membres.

Côté membres : **membre** (compte confirmé), **vérifié** (entreprise au badge valable) et **administrateur de l'entreprise**.

## Statuts et passages

| Objet | Passages | Qui |
|---|---|---|
| Compte | à confirmer → actif ↔ suspendu ; → supprimé | Membre, support, modération |
| Entreprise | active ↔ suspendue | Équipe |
| Badge | aucun → vérifié → à renouveler (30 jours avant la fin) → retiré | Équipe, puis planificateur |
| Rattachement | demandé → actif ou refusé ; actif → retiré | Administrateur de l'entreprise, équipe |
| Vérification | déposée → en revue → approuvée, refusée ou complément demandé → déposée ; → annulée | Demandeur, puis l'agent qui l'a prise |
| Pièce | quarantaine → saine ou rejetée ; → effacée | Planificateur |
| Contenu publié | publié ↔ masqué ; → supprimé | Auteur, modération |
| Conversation | demande → ouverte ou refusée | Destinataire |
| Devis | brouillon → envoyé → choisi, clos ou expiré | Demandeur, planificateur |
| Réponse au devis | en attente → répondue ou déclinée ; répondue → retenue | Entreprise, demandeur |
| Appel d'offres | brouillon → publié → clos → attribué ; → annulé | Demandeur, planificateur |
| Offre | brouillon → envoyée → présélection → retenue ou non retenue ; → retirée | Candidat, demandeur |
| Signalement | nouveau → en cours → traité | L'agent qui l'a pris |
| Recours | déposé → accepté ou rejeté | Un autre responsable que l'auteur de la décision |
| Page légale | brouillon → publiée → archivée | Responsable |
| API | en attente → saine, dégradée ou en échec ; désactivée ; supprimée | Gestion des API, planificateur |

| Inscription | demandée → confirmée par le lien → compte créé avec son mot de passe ; → expirée | Propriétaire de l'adresse |
| Rattachement à une entreprise | demandé → accepté ou refusé ; demandé → annulé par le membre ; accepté → retiré. Une fiche libre se revendique avec un justificatif, une entreprise absente s'ajoute | Administrateur de l'entreprise ou équipe ; le membre pour annuler |
| Invitation | envoyée → acceptée ou refusée ; refusée → nouvelle invitation après 30 jours, ou tout de suite si elle vient de la personne qui a refusé | Destinataire |
| Blocage | posé → levé. Distinct du refus : aucun délai ne le lève | La personne qui bloque |
| Alerte API | à traiter → mise en file → envoyée ou en échec ; sans destinataire → à traiter | Registre API, planificateur |

Deux modifications simultanées : la première gagne, la seconde reçoit « Cet élément a changé entre-temps ». Une création peut porter `Idempotency-Key` : renvoyée, elle ne crée rien de plus.

## Migrations
`001-comptes-entreprises`, `002-echanges`, `003-contenus-notifications`, `004-sessions`, `005-sources-etablissements`, `006-inscriptions`, `007-avis-et-invitations`, `008-espace-membre`. Chacune a son retour arrière. Préfixe des tables : `pmeo_pme_`.
