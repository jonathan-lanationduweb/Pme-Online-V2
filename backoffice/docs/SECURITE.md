# Sécurité et données

## Menaces et réponses

| Menace | Réponse | Preuve |
|---|---|---|
| Passer du public à l'administration | Hôtes, clés de cookies et sessions séparés. Un compte d'équipe est refusé côté public, et l'inverse | Recette, sessions |
| Voir les données d'un autre | Contrôle à chaque lecture et écriture, réponse « introuvable » | Accès croisés |
| Deviner un mot de passe | 12 caractères au moins, compteurs par compte et par adresse, message neutre | Limitation |
| Créer un compte avec l'adresse d'un tiers | Aucun compte ni mot de passe avant la confirmation. Le lien, à usage unique, permet au propriétaire de choisir son mot de passe. Un nouveau lien annule l'ancien | `tests/inscription.py` |
| S'attribuer une entreprise | Une fiche libre demande un justificatif et une décision de l'équipe. Une fiche gérée demande l'accord de son administrateur. Une entreprise ajoutée reste invisible jusqu'à sa vérification, et son auteur n'en devient pas administrateur. Le nom d'une fiche non publiée n'est pas dévoilé | `tests/rattachement.py` |
| Rejouer une session | Révocation immédiate en base, cookie `Secure`, `HttpOnly`, `SameSite` | Révocation, inactivité |
| Action à l'insu de la personne | Jeton par action, origine contrôlée, JSON obligatoire pour l'API | CSRF sur chaque action |
| Injection SQL ou script | Requêtes préparées, échappement, politique de contenu sans script intégré | Injections |
| Champ ajouté à la requête | Liste fermée des champs, sinon refus | Affectation de masse |
| Fichier piégé | Types contrôlés sur le contenu, quarantaine, antivirus, chiffrement, hors du dossier web | Fichiers |
| Registre API détourné vers le réseau interne | HTTPS public seulement, adresse résolue puis figée, redirections refusées, réponse limitée | Registre |
| Clé d'API expirée ou fournisseur modifié | Appel et activation bloqués. Les données enregistrées sous une autre version du contrat ne sont plus servies | `fiabilite-tests.php` |
| Écrire à un membre suspendu ou bloqué | Contrôle côté serveur au moment de l'envoi, y compris si la suspension arrive en même temps | `tests/membres.py` |
| Prendre un compte en changeant son adresse | Mot de passe demandé, lien à usage unique envoyé à la nouvelle adresse, ancienne adresse prévenue. Un changement de mot de passe annule la demande | `tests/espace.mjs` |
| Lire la page privée d'un autre | Conversation, devis, appel et brouillon répondent « introuvable ». Pages privées hors des moteurs de recherche et sans cache | `tests/espace.mjs` |
| Exposer une personne sans son accord | Nom absent de la fiche et des suggestions tant qu'elle ne l'a pas choisi | `tests/espace.mjs` |
| Contourner wp-admin par une ancienne adresse | Redirection sans contenu, aucune action acceptée, droit contrôlé à l'arrivée | Recette, anciennes adresses |
| Abus d'un membre de l'équipe | Droits fins, journal en ajout seul, messages privés lisibles seulement s'ils sont signalés et pris en charge | Matrice, journal |
| Extension ou thème piégé | Droit réservé à des personnes nommées, éditeur de code fermé, chaque action au journal | Écrans natifs, actions natives |
| Script extérieur dans l'administration | Politique de contenu sur tout wp-admin et dans l'éditeur Elementor. WordPress et Elementor imposent d'y autoriser les scripts intégrés à la page | Écrans natifs |
| Prise de contrôle par les écrans natifs | Mot de passe actuel demandé pour changer un accès, membres protégés, REST fermée aux rôles sans contenu | Actions natives |
| Vol de la base ou d'une sauvegarde | Pièces, courriels en attente, clés d'API et sauvegardes chiffrés, clés hors de la base | Sauvegarde, disque |
| Nom d'hôte forgé | Liste fermée, `X-Forwarded-Host` ignoré | Hôtes |

Le journal est en ajout seul **dans l'application**. Le compte de la base garde le droit technique d'y écrire : en production, copier le journal vers un stockage séparé.

La double authentification est inactive, sur décision du 30/12/2026. La confirmation par mot de passe des actions sensibles n'en est pas une.

## Données sensibles

| Donnée | Où | Protection |
|---|---|---|
| Mots de passe | `users` | Empreinte WordPress |
| Nom, e-mail, fonction | `users`, `membres` | Droit `pme_membres` ou `pme_verifier` |
| Justificatifs (extrait, délégation) | Dossier privé | Chiffrés, ouverture journalisée |
| Messages privés, demandes de devis, offres | Tables d'échanges | En clair en base, cachés à l'équipe |
| Liens de réinitialisation | `jetons`, `courriels` | Empreinte, courriel chiffré puis vidé après envoi |
| Clés d'API | Registre | Chiffrées, jamais réaffichées |
| Adresses IP | `freins`, `journal` | Empreinte à clé |

## Conservation, export, effacement
- Un membre exporte ses données et efface son compte lui-même. L'effacement retire identité, justificatifs et sessions. Les contenus publics restent sous « Ancien membre ».
- Aucune durée n'est fixée pour les données métier : **décision à prendre**, rien n'est supprimé automatiquement.
- Une sauvegarde contient encore un compte effacé jusqu'à sa rotation. Après une restauration, refaire les effacements demandés depuis.
