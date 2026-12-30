# 0.3.1 : clé expirée, version du contrat, alertes fiables

Ce fichier s'ajoute à celui de la 0.3.0 et prime sur le README de la 0.2.0. Schéma 4, migration automatique.

## Clé expirée
- Aucun appel ne part après la date de fin de validité. Vérifier et activer sont refusés (`key_expired`).
- L'état « Clé expirée » est affiché et un incident est ouvert. L'API reste bloquée jusqu'au remplacement de la clé et de sa date.
- Rappels à 30, 7 et 1 jours, puis alerte à l'expiration, une seule fois chacun. Une API sans clé n'expire pas.

## Version du contrat
- `service_version` entre dans l'identité des copies de données. Elle est obligatoire pour une copie JSON.
- La changer efface les copies existantes. Une ancienne copie n'est ni servie, ni restaurable, ni déchiffrable sous la nouvelle version.

## Alertes
- Table `pme_api_alerts`, écrite dans la même transaction que le changement d'état. Un identifiant unique par incident : deux incidents dans la même heure donnent deux alertes.
- États : `pending`, `no_recipient`, `queued` (mise en file confirmée), `sent` (envoi réel), `failed` (relancé chaque heure, 24 fois au plus).
- Une alerte survit à la désactivation et à la modification de l'API.
- `pme_api_send_alert($r, $alerte)` doit rendre `['recipients' => n, 'refs' => [références de file]]`. Un simple `true` ne suffit plus. Sans réponse (`null`), l'envoi passe par `wp_mail`.
- `pme_api_alert_delivery($r, $refs, $relancer)` rend `['sent' => n, 'waiting' => n, 'failed' => n]`.
- « Envoyée » veut dire acceptée par le serveur de messagerie, pas lue par son destinataire.

## Migration depuis la 0.3.0
- Les alertes en attente sont reprises. Les API de disponibilité restent actives.
- Les copies de données sont effacées, car leur version de contrat est inconnue. Une API JSON sans version est désactivée, celle qui en a une est rafraîchie aussitôt.
- Revenir à la 0.3.0 désactive toutes les API : il faut alors les vérifier de nouveau.

Aucun fournisseur n'est enregistré ni contacté. Essais : `backoffice/tests/api-manager/fiabilite-tests.php`.
