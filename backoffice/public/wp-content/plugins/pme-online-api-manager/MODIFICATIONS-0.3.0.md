# 0.3.0 : adaptation à PME-Online V2

Ce fichier prime sur le README de la 0.2.0.

- Champs ajoutés : version de l'API, droits de la clé, dépendances, fin de validité de la clé, latence dans l'historique. Schéma 3, migration automatique depuis 0.1 et 0.2. De 0.2 à 0.3, les API actives le restent.
- Une dépendance déclarée bloque la suppression.
- L'écran est dans l'administration PME-Online. Celui de wp-admin et la tâche WP-Cron sont coupés.
- Le contrôle est lancé par le planificateur de Windows. La commande WP-CLI du README n'est pas utilisée.
- Les alertes vont aux personnes ayant le droit `pme_manage_apis`, par la file de courriels commune.
- `http-tests.php` n'est pas repris : ses cas sont dans `backoffice/tests/recette.py`.
- Les tests d'intégration et de migration sont dans `backoffice/tests/api-manager/`.

Aucun fournisseur n'est enregistré. OAuth, pagination et webhooks restent à définir fournisseur par fournisseur.
