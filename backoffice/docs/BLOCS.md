# Blocs Elementor PME-Online

Extension `pme-online-widgets`, catégorie « PME-Online » dans l'éditeur. Elementor gratuit suffit.

- Un bloc affiche et envoie. Les règles métier, les droits et les données restent dans `pme-online-core`.
- Chaque valeur est échappée au rendu. Aucun bloc n'est mis en cache : le badge et les droits sont relus à chaque affichage.
- Dans l'éditeur, un bloc montre un aperçu et n'écrit rien.
- Elementor désactivé, les pages s'affichent avec les blocs et leurs réglages par défaut.
- Tous les blocs ont les mêmes réglages d'apparence : couleur des boutons et du texte, largeur, espace intérieur, arrondi, typographie des titres.
- Ils n'ont aucun rapport avec les widgets natifs de WordPress. Le thème n'a pas de zone de widgets, d'où le message de WordPress sur `widgets.php`.

Tests communs : `node tests/site.mjs editeur` insère, affiche et publie chaque bloc, puis coupe Elementor. `pages` contrôle l'affichage, `parcours` les actions.

## Académie : comment ça marche (`pme-academie-etapes`)

| | |
|---|---|
| Page | Académie |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Comment ça marche |
| `t2` | Texte | Texte | 1 |
| `t3` | Texte en gras | Texte | Choisissez un cours |
| `t4` | Texte 2 | Texte | Seul ou dans un thème. |
| `t5` | Texte 3 | Texte | 2 |
| `t6` | Texte en gras 2 | Texte | Suivez les modules |
| `t7` | Texte 4 | Texte | Courts, dans l'ordre que vous voulez. |
| `t8` | Texte 5 | Texte | 3 |
| `t9` | Texte en gras 3 | Texte | Marquez vos progrès |
| `t10` | Texte 6 | Texte | Cochez chaque module terminé. |
| `t11` | Texte 7 | Texte | 4 |
| `t12` | Texte en gras 4 | Texte | Reprenez plus tard |
| `t13` | Texte 8 | Texte | Votre avancement est gardé dans votre compte. |

## Académie : catalogue (`pme-academie-liste`)

| | |
|---|---|
| Page | Académie |
| Service utilisé | Editorial::publies, faits |
| Droits | Tout public |
| États | Vide, progression du membre |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Le catalogue |

## Académie : parcours (`pme-academie-parcours`)

| | |
|---|---|
| Page | Académie |
| Service utilisé | Editorial::publies |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Les parcours |
| `t2` | Texte | Texte | Plusieurs cours à suivre dans l'ordre, pour un objectif précis. |

## Académie : en-tête (`pme-academie-tete`)

| | |
|---|---|
| Page | Académie |
| Service utilisé | Editorial::faits |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Académie PME-Online · gratuit |
| `t2` | Titre | Texte | Apprenez à votre rythme |
| `t3` | Texte 2 | Texte long | Des modules courts, écrits pour les dirigeants. Votre progression est gardée : vous reprenez où vous étiez. |
| `t4` | Lien | Texte | Voir le catalogue |

## Accueil : entreprises et forum (`pme-accueil-apercu`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Entreprises::chercher, Forum::liste |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Elles sont déjà dans l'annuaire. |
| `t2` | Lien | Texte | Parcourir l'annuaire |
| `t3` | Sous-titre | Texte | Par métier |
| `t4` | Sous-titre 2 | Texte | Par ville |
| `t5` | Titre 2 | Texte | Au forum en ce moment |
| `t6` | Lien 2 | Texte | Ouvrir le forum |

## Accueil : le badge bleu (`pme-accueil-badge`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Métallerie Rocher |
| `t2` | Texte 2 | Texte | SIREN 512 340 118 · Nantes |
| `t3` | Texte 3 | Texte | Mandat vérifié · exemple fictif |
| `t4` | Texte 4 | Texte | Le badge bleu |
| `t5` | Titre | Texte | Une preuve, pas une note. |
| `t6` | Texte 5 | Texte long | Il atteste deux faits, contrôlés par une personne puis à nouveau chaque année. |
| `t7` | Sous-titre | Texte | L'entreprise existe |
| `t8` | Texte 6 | Texte | Son SIREN est contrôlé auprès du registre public des entreprises. |
| `t9` | Sous-titre 2 | Texte | Son représentant en a le droit |
| `t10` | Texte 7 | Texte long | Dirigeant inscrit au registre, ou délégation signée par un dirigeant. Les pièces restent confidentielles. |
| `t11` | Texte en gras | Texte | Le badge bleu ne s'achète pas. |
| `t12` | Texte 8 | Texte | Il ne dépend d'aucun avis et ne juge pas la qualité du travail. |
| `t13` | Lien | Texte | Les questions sur le badge |

## Accueil : pourquoi ce site (`pme-accueil-constat`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Pourquoi ce site |
| `t2` | Titre | Texte | Une PME passe trop de temps à chercher, vérifier et relancer. |
| `t3` | Texte 2 | Texte long | Cinq difficultés que beaucoup de dirigeants connaissent. Chacune a sa réponse sur PME-Online. |
| `t4` | Texte 3 | Texte | 01 |
| `t5` | Sous-titre | Texte | On ne vous trouve pas. |
| `t6` | Texte 4 | Texte long | Les annuaires sont payants, incomplets ou remplis de fiches abandonnées. |
| `t7` | Texte 5 | Texte | Sur PME-Online |
| `t8` | Texte 6 | Texte long | Une fiche gratuite, reliée au registre public, que vous tenez à jour vous-même. |
| `t9` | Lien | Texte | L'annuaire |
| `t10` | Texte 7 | Texte | 02 |
| `t11` | Sous-titre 2 | Texte | On ne sait pas à qui on parle. |
| `t12` | Texte 8 | Texte long | Faux fournisseur, faux client, faux RIB : la fraude vise aussi les petites entreprises. |
| `t13` | Texte 9 | Texte | Sur PME-Online |
| `t14` | Texte 10 | Texte long | Le badge bleu : l'existence de l'entreprise et le droit de la personne à la représenter sont contrôlés. |
| `t15` | Lien 2 | Texte | Le badge bleu |
| `t16` | Texte 11 | Texte | 03 |
| `t17` | Sous-titre 3 | Texte | Les devis arrivent dans tous les formats. |
| `t18` | Texte 12 | Texte long | Un PDF, un appel, un message vocal : impossible de comparer sereinement. |
| `t19` | Texte 13 | Texte | Sur PME-Online |
| `t20` | Texte 14 | Texte long | Une seule demande, des réponses rangées côte à côte : montant, délai, conditions. |
| `t21` | Lien 3 | Texte | Demander un devis |
| `t22` | Texte 15 | Texte | 04 |
| `t23` | Sous-titre 4 | Texte | Les marchés privés circulent entre initiés. |
| `t24` | Texte 16 | Texte | Le donneur d'ordre appelle les trois entreprises qu'il connaît déjà. |
| `t25` | Texte 17 | Texte | Sur PME-Online |
| `t26` | Texte 18 | Texte long | Des appels d'offres entre entreprises, publiés avec une date limite et ouverts à la réponse. |
| `t27` | Lien 4 | Texte | Les appels d'offres |
| `t28` | Texte 19 | Texte | 05 |
| `t29` | Sous-titre 5 | Texte | On reste seul face aux questions. |
| `t30` | Texte 20 | Texte long | Statut, premier salarié, facture électronique : chacun cherche de son côté. |
| `t31` | Texte 21 | Texte | Sur PME-Online |
| `t32` | Texte 22 | Texte long | Un forum entre dirigeants vérifiés, un guide pour les nouvelles entreprises et des formations courtes. |
| `t33` | Lien 5 | Texte | Le forum |

## Accueil : les trois étapes (`pme-accueil-etapes`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Comment ça marche |
| `t2` | Titre | Texte | De l'inscription au premier échange, en trois étapes. |
| `t3` | Texte 2 | Texte | 1 |
| `t4` | Sous-titre | Texte | Créez votre compte |
| `t5` | Texte 3 | Texte long | Une adresse e-mail et un mot de passe. Vous pouvez déjà lire le forum, le guide et l'annuaire. |
| `t6` | Texte 4 | Texte | 2 minutes |
| `t7` | Lien | Texte | Commencer l'inscription |
| `t8` | Texte 5 | Texte | 2 |
| `t9` | Sous-titre 2 | Texte | Rattachez et vérifiez votre entreprise |
| `t10` | Texte 6 | Texte long | Cherchez votre entreprise par son nom ou son SIREN. Puis prouvez que vous pouvez la représenter. |
| `t11` | Texte 7 | Texte | Données du registre · exemple |
| `t12` | Libellé | Texte | SIREN |
| `t13` | Valeur | Texte | 123 456 789 |
| `t14` | Libellé 2 | Texte | Nom |
| `t15` | Valeur 2 | Texte | Atelier Morel |
| `t16` | Libellé 3 | Texte | Forme |
| `t17` | Valeur 3 | Texte | SARL |
| `t18` | Libellé 4 | Texte | NAF |
| `t19` | Valeur 4 | Texte | 43.32A |
| `t20` | Libellé 5 | Texte | Siège |
| `t21` | Valeur 5 | Texte | 69007 Lyon |
| `t22` | Texte 8 | Texte | Exemple fictif |
| `t23` | Texte 9 | Texte | 3 |
| `t24` | Sous-titre 3 | Texte | Échangez |
| `t25` | Texte 10 | Texte long | Message privé, demande de devis, réponse à un appel d'offres, sujet au forum : tout porte votre badge bleu. |
| `t26` | Texte 11 | Texte | Badge en 2 à 5 jours |

## Accueil : appel final (`pme-accueil-final`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Votre entreprise mérite d'être trouvée. |
| `t2` | Texte | Texte long | La fiche est gratuite et le badge bleu se demande ensuite, en quelques minutes. Rien n'est payant aujourd'hui. |
| `t3` | Lien | Texte | Créer un compte |
| `t4` | Lien 2 | Texte | Questions fréquentes |

## Accueil : ouverture (`pme-accueil-heros`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Site::url |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `photo1` | Photo | Image | vide |
| `t1` | Texte | Texte | Annuaire gratuit des entreprises françaises |
| `t2` | Texte 2 | Texte | Trouver une PME. |
| `t3` | Titre, partie colorée | Texte | Savoir qu'elle existe. |
| `t4` | Texte 3 | Texte | Lui écrire. |
| `t5` | Texte 4 | Texte long | PME-Online réunit les petites et moyennes entreprises dans un annuaire relié au registre public, avec un badge bleu qui prouve qui est qui. On s'y trouve, on s'y parle, on s'y envoie des devis et des appels d'offres. |
| `t6` | Libellé du champ | Texte | Métier ou nom |
| `t7` | Exemple | Texte | Menuiserie, expert-comptable… |
| `t8` | Libellé du champ 2 | Texte | Ville ou département |
| `t9` | Exemple 2 | Texte | Lyon, 69… |
| `t10` | Bouton | Texte | Rechercher |
| `t11` | Lien | Texte | Créer la fiche de mon entreprise |
| `t12` | Lien 2 | Texte | Parcourir l'annuaire |
| `t13` | Texte 5 | Texte | AM |
| `t14` | Texte 6 | Texte | Atelier Morel SARL |
| `t15` | Texte 7 | Texte | Entreprise vérifiée |
| `t16` | Texte 8 | Texte | Menuiserie et agencement · Lyon 7e |
| `t17` | Texte 9 | Texte | Entreprise vérifiée : existence et mandat contrôlés le 12/11/2026. |
| `t18` | Libellé | Texte | SIREN |
| `t19` | Valeur | Texte | 123 456 789 |
| `t20` | Libellé 2 | Texte | Création |
| `t21` | Valeur 2 | Texte | 2009 |
| `t22` | Libellé 3 | Texte | Équipe |
| `t23` | Valeur 3 | Texte | 12 pers. |
| `t24` | Texte 10 | Texte | Exemple, entreprise fictive |
| `t25` | Texte 11 | Texte | 0 € |
| `t26` | Ligne | Texte | la fiche, le badge, la messagerie |
| `t27` | Texte 12 | Texte | SIREN |
| `t28` | Ligne 2 | Texte | contrôlé à l'inscription |
| `t29` | Texte 13 | Texte | 2 à 5 j |
| `t30` | Ligne 3 | Texte | délai indicatif du badge bleu |

## Accueil : questions (`pme-accueil-questions`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Vous vous demandez peut-être |
| `t2` | Lien | Texte | Toutes les questions fréquentes |
| `t3` | Question | Texte | Est-ce vraiment gratuit ? |
| `t4` | Texte | Texte long | Oui. La fiche, le badge, la messagerie, les devis, les appels d'offres, le forum et le guide sont gratuits. Aucune carte bancaire n'est demandée. |
| `t5` | Question 2 | Texte | Qui peut s'inscrire ? |
| `t6` | Texte 2 | Texte long | Toute personne qui travaille pour une entreprise immatriculée en France, y compris une entreprise individuelle. Sans badge, vous pouvez lire et préparer votre fiche ; pour publier au forum ou répondre à un appel d'offres, l'entreprise doit être vérifiée. |
| `t7` | Question 3 | Texte | Que deviennent mes justificatifs ? |
| `t8` | Texte 3 | Texte long | Ils sont chiffrés et vus seulement par vous et par l'équipe de vérification. Ils sont supprimés après la décision, seul le résultat est conservé. |
| `t9` | Question 4 | Texte | En quoi est-ce différent d'un réseau social ? |
| `t10` | Texte 4 | Texte long | Ici, on parle d'entreprise à entreprise, et chaque compte est rattaché à une entreprise réelle. On vient pour trouver, échanger et conclure. Les espaces partenaires sont toujours signalés comme tels. |

## Accueil : les usages (`pme-accueil-usages`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Entreprises::chercher, Appels::resumes |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Sept usages, un seul compte. |
| `t2` | Texte | Texte long | Tout ce qui suit est gratuit. Les échanges se font entre entreprises dont l'identité est connue. |
| `photo1` | Photo | Image | vide |
| `t3` | Texte 2 | Texte | Annuaire |
| `t4` | Sous-titre | Texte long | Toutes les PME de France, gratuitement, avec des filtres qui servent : métier, région, taille, vérifiée. |
| `t5` | Texte 3 | Texte | Ouvrir l'annuaire |
| `t6` | Texte 4 | Texte | Réseau |
| `t7` | Sous-titre 2 | Texte | Se relier aux entreprises avec qui vous travaillez. |
| `t8` | Texte 5 | Texte | Publications, invitations et messages entre entreprises. |
| `t9` | Texte 6 | Texte | Le réseau |
| `photo2` | Photo 2 | Image | vide |
| `t10` | Texte 7 | Texte | Forum |
| `t11` | Sous-titre 3 | Texte | Entre dirigeants, sans anonymes. |
| `t12` | Texte 8 | Texte | Lecture ouverte à tous. Seuls les comptes vérifiés publient. |
| `t13` | Texte 9 | Texte | Le forum |
| `t14` | Texte 10 | Texte | Devis |
| `t15` | Sous-titre 4 | Texte | Une demande, jusqu'à cinq réponses comparables. |
| `t16` | Tableau | Texte | Exemple de comparaison de devis |
| `t17` | Tableau 2 | Texte | Atelier Morel |
| `t18` | Tableau 3 | Texte | 3 sem. |
| `t19` | Tableau 4 | Texte | 14 800 € |
| `t20` | Tableau 5 | Texte | Bois et Volumes |
| `t21` | Tableau 6 | Texte | 5 sem. |
| `t22` | Tableau 7 | Texte | 16 250 € |
| `t23` | Tableau 8 | Texte | Menuiserie Arnaud |
| `t24` | Tableau 9 | Texte | 6 sem. |
| `t25` | Tableau 10 | Texte | 13 900 € |
| `t26` | Texte 11 | Texte | Montants HT, exemple fictif. |
| `t27` | Texte 12 | Texte | Appels d'offres |
| `t28` | Sous-titre 5 | Texte long | Des marchés publiés par des PME, pour des PME, et la possibilité d'y répondre. |
| `t29` | Texte 13 | Texte | Les appels d'offres |
| `t30` | Texte 14 | Texte | Guide PME |
| `t31` | Sous-titre 6 | Texte long | Créer, gérer, recruter : des articles et tutoriels pour les nouvelles entreprises. |
| `t32` | Texte 15 | Texte | Chaque fiche porte sa date de vérification et ses sources. |
| `t33` | Texte 16 | Texte | Le guide |
| `t34` | Texte 17 | Texte | Académie |
| `t35` | Sous-titre 7 | Texte | Des formations courtes pour prospecter, chiffrer et répondre. |
| `t36` | Texte 18 | Texte | · votre progression est gardée |
| `t37` | Texte 19 | Texte | L'académie |

## Annuaire : ajouter son entreprise (`pme-annuaire-inviter`)

| | |
|---|---|
| Page | Annuaire |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Votre entreprise n'y est pas encore ? |
| `t2` | Texte | Texte long | La fiche est gratuite. Elle porte le badge bleu dès qu'un membre de l'entreprise est vérifié. |
| `t3` | Lien | Texte | Ajouter mon entreprise |

## Annuaire : en-tête (`pme-annuaire-tete`)

| | |
|---|---|
| Page | Annuaire |
| Service utilisé | Site::chiffres |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Annuaire des entreprises |
| `t2` | Texte | Texte long | Gratuit, pour toutes les PME de France. Les données légales viennent du registre public ; le badge bleu signale une entreprise vérifiée. |
| `t3` | Texte 2 | Texte | entreprises inscrites |

## Appels d'offres : en-tête (`pme-appels-tete`)

| | |
|---|---|
| Page | Appels d'offres |
| Service utilisé | Site::chiffres, Appels::resumes |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Opportunités |
| `t2` | Titre | Texte | Appels d'offres |
| `t3` | Texte 2 | Texte long | Des besoins publiés par des entreprises vérifiées. On répond directement sur la plateforme, l'acheteur compare et choisit. |
| `t4` | Libellé | Texte | Ouverts |
| `t5` | Libellé 2 | Texte | Clôture sous 14 jours |
| `t6` | Libellé 3 | Texte | Pour répondre |
| `t7` | Valeur | Texte | 0 € |

## Blog : une et articles (`pme-blog`)

| | |
|---|---|
| Page | Blog |
| Service utilisé | Articles WordPress publiés |
| Droits | Tout public |
| États | Aucun article, page suivante |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Lien | Texte | Accueil |
| `t2` | Lien 2 | Texte | Ressources |
| `t3` | Ligne | Texte | Blog |
| `t4` | Titre | Texte | Le blog des PME |
| `t5` | Texte | Texte long | Actualités, retours d'expérience et conseils pour les dirigeants. Pour les fiches pratiques pas à pas, voir le |
| `t6` | Lien 3 | Texte | Guide PME |
| `t7` | Titre 2 | Texte | Derniers articles |

## Devis : garanties (`pme-devis-garanties`)

| | |
|---|---|
| Page | Devis |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte en gras | Texte | Gratuit, sans engagement. |
| `t2` | Texte | Texte | Vous pouvez ne retenir aucun devis. |
| `t3` | Texte en gras 2 | Texte | Entreprises vérifiées. |
| `t4` | Texte 2 | Texte | Seules les entreprises au badge bleu reçoivent la demande. |
| `t5` | Texte en gras 3 | Texte | Échanges dans la messagerie. |
| `t6` | Texte 3 | Texte | Votre adresse e-mail n'est pas communiquée. |

## Devis : en-tête (`pme-devis-tete`)

| | |
|---|---|
| Page | Devis |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Demande de devis · gratuite, sans engagement |
| `t2` | Titre | Texte | De quoi avez-vous besoin ? |
| `t3` | Texte 2 | Texte long | Décrivez votre projet une seule fois, puis choisissez jusqu'à cinq entreprises vérifiées. |
| `photo1` | Photo | Image | vide |

## Espace partenaire (`pme-espace-partenaire`)

| | |
|---|---|
| Page | Accueil |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Espace partenaire |
| `t2` | Texte 2 | Texte | Cet emplacement est disponible |
| `t3` | Texte 3 | Texte | Les annonces sont toujours signalées comme telles. |

## Questions fréquentes : thèmes (`pme-faq`)

| | |
|---|---|
| Page | Questions fréquentes |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Aide |
| `t2` | Titre | Texte | Questions fréquentes |
| `t3` | Texte 2 | Texte long | Les réponses courtes aux questions que posent les dirigeants avant et après leur inscription. |
| `t4` | Libellé du champ | Texte | Chercher dans les questions |
| `t5` | Exemple | Texte | Par exemple : badge, devis, supprimer |
| `t6` | Texte 3 | Texte | 24 questions |
| `t7` | Texte 4 | Texte | Thèmes |
| `t8` | Texte 5 | Texte | Compte |
| `t9` | Texte 6 | Texte | 3 |
| `t10` | Texte 7 | Texte | Badge bleu |
| `t11` | Texte 8 | Texte | 4 |
| `t12` | Texte 9 | Texte | Devis |
| `t13` | Texte 10 | Texte | 3 |
| `t14` | Texte 11 | Texte | Appels d'offres |
| `t15` | Texte 12 | Texte | 3 |
| `t16` | Texte 13 | Texte | Forum |
| `t17` | Texte 14 | Texte | 3 |
| `t18` | Texte 15 | Texte | Messages |
| `t19` | Texte 16 | Texte | 2 |
| `t20` | Texte 17 | Texte | Données |
| `t21` | Texte 18 | Texte | 3 |
| `t22` | Texte 19 | Texte | Offres |
| `t23` | Texte 20 | Texte | 3 |
| `t24` | Texte 21 | Texte | Pas de réponse ? |
| `t25` | Lien | Texte | Posez la question au forum |
| `t26` | Texte 22 | Texte | 01 |
| `t27` | Titre 2 | Texte | Compte |
| `t28` | Question | Texte | Qui peut créer un compte ? |
| `t29` | Texte 23 | Texte long | Toute personne qui travaille pour une entreprise immatriculée en France, entreprise individuelle comprise. Le compte est personnel ; il est ensuite rattaché à une entreprise grâce à son numéro SIREN. |
| `t30` | Question 2 | Texte | Que puis-je faire sans badge bleu ? |
| `t31` | Texte 24 | Texte long | Lire l'annuaire, le forum, le guide et l'Académie, suivre un cours et préparer la fiche de votre entreprise. Publier au forum, écrire à une entreprise, demander un devis ou répondre à un appel d'offres demande une entreprise vérifiée. |
| `t32` | Lien 2 | Texte | Créer un compte |
| `t33` | Question 3 | Texte | Comment sécuriser mon compte ? |
| `t34` | Texte 25 | Texte long | Choisissez un mot de passe long, que vous n'utilisez nulle part ailleurs. Dans « Mon compte », vous voyez les appareils connectés et vous pouvez les déconnecter. |
| `t35` | Lien 3 | Texte | Ouvrir mon compte |
| `t36` | Texte 26 | Texte | 02 |
| `t37` | Titre 3 | Texte | Badge bleu |
| `t38` | Question 4 | Texte | Que prouve le badge bleu ? |
| `t39` | Texte 27 | Texte long | Deux faits : l'entreprise existe (son SIREN est contrôlé au registre public) et la personne qui la représente sur PME-Online en a le droit. Il ne dit rien de la qualité du travail et ne dépend d'aucun avis. |
| `t40` | Question 5 | Texte | Comment prouver que je peux représenter mon entreprise ? |
| `t41` | Texte 28 | Texte | Vous déposez un justificatif : |
| `t42` | Ligne | Texte | vous êtes dirigeant inscrit au registre ; |
| `t43` | Ligne 2 | Texte | ou un dirigeant vous a signé une délégation. |
| `t44` | Texte 29 | Texte | Une personne de l'équipe examine la demande. |
| `t45` | Lien 4 | Texte | Voir la vérification |
| `t46` | Question 6 | Texte | Combien de temps faut-il ? |
| `t47` | Texte 30 | Texte long | Entre 2 et 5 jours en général, le temps qu'une personne de l'équipe examine la demande. Une décision est toujours motivée : accordé, refusé avec le motif, ou complément demandé. |
| `t48` | Question 7 | Texte | Le badge peut-il être retiré ? |
| `t49` | Texte 31 | Texte long | Oui : si l'entreprise cesse son activité, si une fraude est constatée ou si le contrôle annuel échoue. Vous êtes prévenu 30 jours avant l'échéance, et tout retrait est expliqué. |
| `t50` | Texte 32 | Texte | 03 |
| `t51` | Titre 4 | Texte | Devis |
| `t52` | Question 8 | Texte | Comment demander un devis ? |
| `t53` | Texte 33 | Texte long | Décrivez votre besoin une seule fois : nature, lieu, délai, budget indicatif. Vous choisissez ensuite les entreprises à qui l'envoyer, cinq au plus. |
| `t54` | Lien 5 | Texte | Demander un devis |
| `t55` | Question 9 | Texte | Mes coordonnées sont-elles visibles ? |
| `t56` | Texte 34 | Texte long | Non. Les entreprises voient votre besoin et le nom de votre entreprise, pas votre adresse e-mail. |
| `t57` | Question 10 | Texte | Comment comparer les réponses ? |
| `t58` | Texte 35 | Texte long | Les réponses arrivent dans le même format : montant, délai, conditions de paiement. Elles sont rangées côte à côte dans « Mes devis ». |
| `t59` | Lien 6 | Texte | Ouvrir Mes devis |
| `t60` | Texte 36 | Texte | 04 |
| `t61` | Titre 5 | Texte | Appels d'offres |
| `t62` | Question 11 | Texte | S'agit-il de marchés publics ? |
| `t63` | Texte 37 | Texte long | Non. Ce sont des appels d'offres privés, publiés par des entreprises membres pour d'autres entreprises, avec une date limite de réponse. |
| `t64` | Question 12 | Texte | Qui peut lire, publier ou répondre ? |
| `t65` | Texte 38 | Texte long | Tout le monde peut lire le résumé, sans le nom de l'acheteur. Le dossier complet demande un compte. Publier un appel d'offres ou y répondre demande que votre entreprise soit vérifiée. |
| `t66` | Lien 7 | Texte | Voir les appels d'offres |
| `t67` | Question 13 | Texte | Puis-je retirer ma réponse ? |
| `t68` | Texte 39 | Texte long | Oui, tant que l'appel n'est pas clos. L'acheteur ne voit alors plus votre offre. |
| `t69` | Texte 40 | Texte | 05 |
| `t70` | Titre 6 | Texte | Forum |
| `t71` | Question 14 | Texte | Pourquoi seuls les comptes vérifiés publient-ils ? |
| `t72` | Texte 41 | Texte long | Pour que chaque réponse vienne d'une personne dont l'entreprise est connue. C'est ce qui rend le forum fiable : pas d'anonymes, pas de faux profils. |
| `t73` | Question 15 | Texte | Qui choisit la meilleure réponse ? |
| `t74` | Texte 42 | Texte long | L'auteur de la question. Le sujet passe alors en « Résolu » et la réponse choisie s'affiche en premier. |
| `t75` | Lien 8 | Texte | Ouvrir le forum |
| `t76` | Question 16 | Texte | Que faire face à un message abusif ? |
| `t77` | Texte 43 | Texte long | Utilisez « Signaler » sous le message. L'équipe de modération l'examine et vous informe de la suite. |
| `t78` | Lien 9 | Texte | Signaler un contenu |
| `t79` | Texte 44 | Texte | 06 |
| `t80` | Titre 7 | Texte | Messages |
| `t81` | Question 17 | Texte | À qui arrive un message envoyé à une entreprise ? |
| `t82` | Texte 45 | Texte long | Il arrive dans la boîte de l'entreprise, partagée entre ses membres vérifiés. Un message adressé à une personne ne va qu'à elle. |
| `t83` | Question 18 | Texte | Puis-je bloquer un expéditeur ? |
| `t84` | Texte 46 | Texte long | Oui, depuis la conversation. Le premier message d'une entreprise hors de votre réseau arrive dans « Demandes » : vous acceptez ou refusez. |
| `t85` | Texte 47 | Texte | 07 |
| `t86` | Titre 8 | Texte | Données |
| `t87` | Question 19 | Texte | D'où viennent les informations légales des fiches ? |
| `t88` | Texte 48 | Texte long | Des registres publics des entreprises. Une erreur se corrige auprès du registre ; la fiche se met ensuite à jour. |
| `t89` | Question 20 | Texte | Que deviennent mes justificatifs ? |
| `t90` | Texte 49 | Texte long | Ils sont chiffrés. Seuls vous et l'équipe de vérification les voient. Ils sont supprimés après la décision ; seul le résultat est conservé. |
| `t91` | Question 21 | Texte | Comment supprimer mon compte ? |
| `t92` | Texte 50 | Texte long | Dans « Mon compte ». Votre mot de passe vous est demandé avant la suppression. Vous pouvez télécharger vos données avant. |
| `t93` | Lien 10 | Texte | Politique de confidentialité |
| `t94` | Texte 51 | Texte | 08 |
| `t95` | Titre 9 | Texte | Offres |
| `t96` | Question 22 | Texte | Le gratuit va-t-il disparaître ? |
| `t97` | Texte 52 | Texte long | Non. L'annuaire, la fiche, le badge, le forum, la messagerie, les devis et les appels d'offres restent gratuits. |
| `t98` | Question 23 | Texte | Peut-on acheter le badge ? |
| `t99` | Texte 53 | Texte long | Non. Payer ne donne pas le badge, n'accélère pas la vérification et ne protège pas de la modération. |
| `t100` | Question 24 | Texte | Les espaces partenaires sont-ils signalés ? |
| `t101` | Texte 54 | Texte | Oui. Tout espace partenaire porte une étiquette visible. |
| `t102` | Titre 10 | Texte | Aucune question ne correspond |
| `t103` | Texte 55 | Texte | Essayez un autre mot, ou posez votre question aux autres dirigeants. |
| `t104` | Lien 11 | Texte | Aller au forum |

## Forum : chiffres, entraide et règles (`pme-forum-pied`)

| | |
|---|---|
| Page | Forum |
| Service utilisé | Site::chiffres, Forum::liste |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Elles attendent une réponse |
| `t2` | Titre 2 | Texte | Statistiques |
| `t3` | Libellé | Texte | Sujets |
| `t4` | Libellé 2 | Texte | Réponses |
| `t5` | Libellé 3 | Texte | Entreprises vérifiées |
| `t6` | Libellé 4 | Texte | Résolus |
| `t7` | Titre 3 | Texte | Les règles, en bref |
| `t8` | Texte | Texte long | Restez factuel, ne démarchez pas en réponse à une question et ne publiez pas de données personnelles. |
| `t9` | Texte 2 | Texte | Un message pose problème ? Utilisez « Signaler » sous le message. |
| `t10` | Lien | Texte | Lire les conditions |

## Forum : en-tête et onglets (`pme-forum-tete`)

| | |
|---|---|
| Page | Forum |
| Service utilisé | Forum::liste, Site::chiffres |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Lien | Texte | Accueil |
| `t2` | Lien 2 | Texte | Forum |
| `t3` | Titre | Texte | Forum des dirigeants |
| `t4` | Texte | Texte long | Des questions de terrain, des réponses signées par des entreprises vérifiées. |
| `t5` | Libellé du champ | Texte | Rechercher dans le forum |
| `t6` | Exemple | Texte | Rechercher un sujet |
| `t7` | Lien 3 | Texte | Nouveau sujet |
| `t8` | Texte 2 | Texte long | Lecture libre pour tous. Pour publier ou répondre, l'entreprise doit porter le badge bleu. |
| `t9` | Lien 4 | Texte | Comment l'obtenir |

## Guide : forum et experts (`pme-guide-forum`)

| | |
|---|---|
| Page | Guide PME |
| Service utilisé | Forum::liste |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Réponses du forum |
| `t2` | Lien | Texte | Aller au forum |
| `t3` | Texte | Texte long | Les questions qui ont trouvé leur réponse, écrite par un autre dirigeant. |
| `t4` | Lien 2 | Texte | Poser une question au forum |
| `t5` | Titre 2 | Texte | Retours d'experts |
| `t6` | Citation | Texte long | « La première erreur que je vois chez les créateurs : un prix calculé sur le temps facturé, sans compter le temps passé à vendre. » |
| `t7` | Texte 2 | Texte | CA |
| `t8` | Texte 3 | Texte | Claire Aubert |
| `t9` | Précision | Texte | Expert-comptable, Lyon |
| `t10` | Texte 4 | Texte | (fictif) |
| `t11` | Citation 2 | Texte long | « Des conditions générales de vente envoyées avec le devis valent mieux qu'un long contrat jamais signé. » |
| `t12` | Texte 5 | Texte | TR |
| `t13` | Texte 6 | Texte | Thomas Renaud |
| `t14` | Précision 2 | Texte | Avocat en droit des affaires |
| `t15` | Texte 7 | Texte | (fictif) |

## Guide : une et fiches (`pme-guide-liste`)

| | |
|---|---|
| Page | Guide PME |
| Service utilisé | Editorial::publies |
| Droits | Tout public |
| États | Vide, filtre, recherche sans résultat |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Édition de |
| `t2` | Titre | Texte | Le guide PME |
| `t3` | Texte 2 | Texte long | Des fiches courtes et datées pour les décisions de dirigeant : créer, gérer, recruter, rester dans les règles, passer au numérique. Chaque fiche indique sa date de vérification et ses sources. |
| `t4` | Libellé du champ | Texte | Rechercher dans le guide |
| `t5` | Exemple | Texte | Rechercher une fiche |
| `t6` | Titre 2 | Texte | Les fiches du moment |

## Guide : parcours (`pme-guide-parcours`)

| | |
|---|---|
| Page | Guide PME |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Parcours |
| `t2` | Titre | Texte | Je démarre mon entreprise |
| `t3` | Texte 2 | Texte | Sept étapes, dans l'ordre où les questions se posent. |
| `t4` | Lien | Texte | Commencer le parcours |
| `t5` | Texte 3 | Texte | 01 |
| `t6` | Ligne | Texte | Valider son projet |
| `t7` | Texte 4 | Texte | 02 |
| `t8` | Ligne 2 | Texte | Estimer son besoin de financement |
| `t9` | Texte 5 | Texte | 03 |
| `t10` | Ligne 3 | Texte | Choisir son statut juridique |
| `t11` | Texte 6 | Texte | 04 |
| `t12` | Ligne 4 | Texte | Ouvrir un compte professionnel |
| `t13` | Texte 7 | Texte | 05 |
| `t14` | Ligne 5 | Texte | Immatriculer l'entreprise |
| `t15` | Texte 8 | Texte | 06 |
| `t16` | Ligne 6 | Texte | Assurer son activité |
| `t17` | Texte 9 | Texte | 07 |
| `t18` | Ligne 7 | Texte | Facturer ses premiers clients |

## Inscription : ce que vous gagnez (`pme-inscription-avantages`)

| | |
|---|---|
| Page | Inscription |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `photo1` | Photo | Image | vide |
| `t1` | Titre | Texte | Ce que vous gagnez, gratuitement |
| `t2` | Texte en gras | Texte | Une fiche dans l'annuaire |
| `t3` | Texte | Texte | Trouvée par métier, par ville et par SIREN. |
| `t4` | Texte en gras 2 | Texte | Le badge bleu |
| `t5` | Texte 2 | Texte long | Une preuve contrôlée que votre entreprise existe et que vous la représentez. |
| `t6` | Texte en gras 3 | Texte | Devis et appels d'offres |
| `t7` | Texte 3 | Texte | Recevez des demandes et répondez aux consultations. |
| `t8` | Texte en gras 4 | Texte | Réseau et forum |
| `t9` | Texte 4 | Texte | Des échanges entre entreprises vérifiées. |
| `t10` | Texte 5 | Texte | 0 € |
| `t11` | Texte 6 | Texte | pour tout ce qui est décrit ici. |

## Opportunités : devis ou appel ? (`pme-opportunites-comment`)

| | |
|---|---|
| Page | Opportunités |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Deux façons de trouver du travail ou un prestataire |
| `t2` | Sous-titre | Texte | Le devis |
| `t3` | Texte | Texte long | Pour un besoin précis et rapide. Vous décrivez le travail en quelques questions, vous choisissez jusqu'à 5 entreprises vérifiées, puis vous comparez leurs réponses. |
| `t4` | Ligne | Texte | Décrire le besoin |
| `t5` | Ligne 2 | Texte | Recevoir les réponses |
| `t6` | Ligne 3 | Texte | Choisir et écrire |
| `t7` | Sous-titre 2 | Texte | L'appel d'offres |
| `t8` | Texte 2 | Texte long | Pour un projet plus gros, avec un budget et des délais. Il reste ouvert à toutes les entreprises vérifiées jusqu'à une date limite. |
| `t9` | Ligne 4 | Texte | Publier le dossier |
| `t10` | Ligne 5 | Texte | Recevoir les propositions |
| `t11` | Ligne 6 | Texte | Comparer les offres reçues |
| `t12` | Texte 3 | Texte long | Seules les entreprises au badge bleu peuvent répondre. PME-Online ne prend ni commission ni paiement. |

## Opportunités : en-tête (`pme-opportunites-tete`)

| | |
|---|---|
| Page | Opportunités |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `photo1` | Photo | Image | vide |
| `t1` | Texte | Texte | Opportunités |
| `t2` | Titre | Texte | Trouvez du travail ou un prestataire |
| `t3` | Texte 2 | Texte long | Des entreprises décrivent ce dont elles ont besoin, et les entreprises vérifiées leur répondent avec un devis. Gratuit, sans abonnement. |
| `t4` | Lien | Texte | Demander un devis |
| `t5` | Lien 2 | Texte | Publier un appel d'offres |
| `t6` | Texte en gras | Texte | Demander un devis |
| `t7` | Précision | Texte | Un besoin, cinq entreprises au plus |
| `t8` | Texte en gras 2 | Texte | Suivre mes devis |
| `t9` | Précision 2 | Texte | Demandes, réponses et choix |
| `t10` | Texte en gras 3 | Texte | Publier un appel d'offres |
| `t11` | Précision 3 | Texte | Pour les entreprises au badge bleu |
| `t12` | Texte en gras 4 | Texte | Créer un compte |
| `t13` | Précision 4 | Texte | Gratuit |
| `t14` | Texte en gras 5 | Texte | Répondre à un appel |
| `t15` | Précision 5 | Texte | Voir les appels ouverts |

## Opportunités : devis et appels d'offres (`pme-opportunites-voies`)

| | |
|---|---|
| Page | Opportunités |
| Service utilisé | Devis::envoyees, Appels::resumes |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Devis |
| `t2` | Lien | Texte | Mes devis |
| `t3` | Texte | Texte | entreprises au plus par demande |
| `t4` | Texte 2 | Texte | 0 € |
| `t5` | Texte 3 | Texte | pour demander et répondre |
| `t6` | Lien 2 | Texte | Nouvelle demande de devis |
| `t7` | Titre 2 | Texte | Appels d'offres |
| `t8` | Lien 3 | Texte | Tous les appels |
| `t9` | Texte 4 | Texte | appels ouverts en ce moment |
| `t10` | Texte 5 | Texte | à répondre sous 14 jours |
| `t11` | Lien 4 | Texte | Voir les appels d'offres |

## Bandeau La Nation du Web, blog (`pme-partenaire-blog`)

| | |
|---|---|
| Page | Blog |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | LNDW |
| `t2` | Texte 2 | Texte | Partenaire de PME-Online |
| `t3` | Texte en gras | Texte | Un site qui vous ressemble et qui vous amène des clients |
| `t4` | Texte 3 | Texte long | La Nation du Web, l'agence qui a conçu PME-Online, crée et fait évoluer les sites des PME. |
| `t5` | Lien | Texte | Voir ses services |
| `t6` | Lien 2 | Texte | Visiter le site |

## Bandeau La Nation du Web, clair (`pme-partenaire-clair`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | LNDW |
| `t2` | Texte 2 | Texte | Numérique |
| `t3` | Texte en gras | Texte | Faire un site ou être mieux trouvé sur Google ? |
| `t4` | Texte 3 | Texte long | La Nation du Web, partenaire de PME-Online, accompagne les PME sur leur site et leur référencement. |
| `t5` | Lien | Texte | Voir ses services |

## Bandeau La Nation du Web (`pme-partenaire`)

| | |
|---|---|
| Page | Accueil, blog |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | LNDW |
| `t2` | Texte 2 | Texte | Partenaire de PME-Online |
| `t3` | Texte en gras | Texte | Besoin d'un site internet qui vous amène des clients ? |
| `t4` | Texte 3 | Texte long | La Nation du Web, l'agence qui a conçu PME-Online, crée et fait évoluer les sites des PME. |
| `t5` | Lien | Texte | Voir ses services |
| `t6` | Lien 2 | Texte | Visiter le site |

## Réseau : entreprises et sujets (`pme-reseau-rail`)

| | |
|---|---|
| Page | Réseau |
| Service utilisé | Entreprises::chercher, Forum::liste, Appels::resumes |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Entreprises à suivre |
| `t2` | Lien | Texte | Ouvrir l'annuaire |
| `t3` | Titre 2 | Texte | Sujets du moment |

## Réseau : en-tête (`pme-reseau-tete`)

| | |
|---|---|
| Page | Réseau |
| Service utilisé | Site::chiffres, Entreprises::chercher |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Réseau |
| `t2` | Titre | Texte | Ce que font les PME, et celles avec qui vous travaillez |
| `t3` | Libellé | Texte | Entreprises vérifiées |
| `t4` | Libellé 2 | Texte | Sujets au forum |
| `t5` | Libellé 3 | Texte | Appels ouverts |

## Ressources : bibliothèque (`pme-ressources-bibliotheque`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Editorial::publies, Forum::liste |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|

## Ressources : calcul du taux horaire (`pme-ressources-calcul`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Texte | Texte | Outil gratuit |
| `t2` | Titre | Texte | Calculer votre taux horaire |
| `t3` | Texte 2 | Texte long | Ce que vous devez facturer par heure pour couvrir vos charges et vous verser le salaire visé. Rien n'est enregistré. |
| `t4` | Lien | Texte | Comment fixer ses prix, la fiche complète |
| `t5` | Libellé du champ | Texte | Charges fixes mensuelles (loyer, assurances, véhicule…) |
| `t6` | Texte 3 | Texte | € |
| `t7` | Libellé du champ 2 | Texte | Salaire net mensuel visé |
| `t8` | Texte 4 | Texte | € |
| `t9` | Libellé du champ 3 | Texte | Heures facturables par semaine |
| `t10` | Texte 5 | Texte | h |
| `t11` | Libellé du champ 4 | Texte | Semaines travaillées par an |
| `t12` | Texte 6 | Texte | sem. |
| `t13` | Texte 7 | Texte long | Estimation simplifiée : cotisations sociales prises à 45 % du net. Votre expert-comptable affinera. |

## Ressources : parcours pas à pas (`pme-ressources-parcours`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Textes et liens |
| Droits | Tout public |
| États | Contenu fixe, chaque texte et chaque lien se modifie dans l'éditeur |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Parcours pas à pas |
| `t2` | Texte | Texte | Une situation, les ressources dans l'ordre, rien de plus. |
| `t3` | Texte 2 | Texte | 5 étapes |
| `t4` | Sous-titre | Texte | Je crée mon entreprise |
| `t5` | Lien | Texte | Choisir son statut |
| `t6` | Lien 2 | Texte | Calculer son prix de revient horaire |
| `t7` | Lien 3 | Texte | Formation : le prévisionnel de trésorerie |
| `t8` | Lien 4 | Texte | Rédiger ses conditions générales de vente |
| `t9` | Lien 5 | Texte | Les erreurs des premiers mois, vues sur le forum |
| `t10` | Lien 6 | Texte | Commencer le parcours |
| `t11` | Texte 3 | Texte | 4 étapes |
| `t12` | Sous-titre 2 | Texte | J'embauche mon premier salarié |
| `t13` | Lien 7 | Texte | CDI, CDD ou apprentissage |
| `t14` | Lien 8 | Texte | Les aides à l'embauche |
| `t15` | Lien 9 | Texte | Les questions des autres dirigeants |
| `t16` | Lien 10 | Texte | Formation : devenir employeur en une heure |
| `t17` | Lien 11 | Texte | Commencer le parcours |
| `t18` | Texte 4 | Texte | 4 étapes |
| `t19` | Sous-titre 3 | Texte | Je réponds à mon premier marché public |
| `t20` | Lien 12 | Texte | Lire un dossier de consultation |
| `t21` | Lien 13 | Texte | Le mémoire technique qui convainc |
| `t22` | Lien 14 | Texte | Formation : fixer ses prix de prestation |
| `t23` | Lien 15 | Texte | Trouver un premier marché |
| `t24` | Lien 16 | Texte | Commencer le parcours |

## Ressources : les trois espaces (`pme-ressources-portes`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Site::chiffres |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `photo1` | Photo | Image | vide |
| `t1` | Texte | Texte | Lire |
| `t2` | Texte en gras | Texte | Guide PME |
| `t3` | Texte 2 | Texte | Fiches pratiques et datées, avec leurs sources. |
| `t4` | Texte 3 | Texte | Ouvrir le guide |
| `photo2` | Photo 2 | Image | vide |
| `t5` | Texte 4 | Texte | Apprendre |
| `t6` | Texte en gras 2 | Texte | Académie |
| `t7` | Texte 5 | Texte | Des formations courtes, à suivre à votre rythme. |
| `t8` | Texte 6 | Texte | Voir les formations |
| `photo3` | Photo 3 | Image | vide |
| `t9` | Texte 7 | Texte | Demander |
| `t10` | Texte en gras 3 | Texte | Forum |
| `t11` | Texte 8 | Texte | Posez votre question à d'autres dirigeants vérifiés. Sujets résolus : |
| `t12` | Texte 9 | Texte | Aller au forum |

## Ressources : en-tête (`pme-ressources-tete`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Site::chiffres |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Lien | Texte | Accueil |
| `t2` | Ligne | Texte | Ressources |
| `t3` | Titre | Texte | Centre de ressources des dirigeants |
| `t4` | Texte | Texte long | Fiches pratiques, formations courtes, articles et réponses du forum. Tout est gratuit. |
| `t5` | Libellé du champ | Texte | Rechercher une ressource |
| `t6` | Exemple | Texte | Ex. : relancer un impayé, premier salarié, bail commercial |
| `t7` | Bouton | Texte | Rechercher |
| `t8` | Texte 2 | Texte | Recherches fréquentes : |
| `t9` | Lien 2 | Texte | facture électronique |
| `t10` | Lien 3 | Texte | impayé |
| `t11` | Lien 4 | Texte | embaucher |
| `t12` | Lien 5 | Texte | marché public |
| `t13` | Libellé | Texte | Fiches du Guide |
| `t14` | Libellé 2 | Texte | Formations |
| `t15` | Libellé 3 | Texte | Articles |
| `t16` | Libellé 4 | Texte | Sujets résolus |

## Ressources : thèmes (`pme-ressources-themes`)

| | |
|---|---|
| Page | Ressources |
| Service utilisé | Editorial::publies |
| Droits | Tout public |
| États | Avec ou sans contenu publié ; les nombres affichés sont relus dans la base |

| Réglage | Libellé | Type | Par défaut |
|---|---|---|---|
| `t1` | Titre | Texte | Parcourir par thème |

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
| `texte` | Texte | Texte long | Vos devis, vos appels d'offres et vos messages, là où vous les avez laissés. |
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
| `titre` | Titre | Texte | Créer votre compte |
| `texte` | Texte | Texte long | Inscription gratuite, sans carte bancaire. Un e-mail vous permettra de confirmer votre adresse et de choisir votre mot de passe. |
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
