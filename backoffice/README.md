# Backoffice PME-Online V2

WordPress 7.2, trois hôtes séparés, données métier dans des tables InnoDB dédiées. Branche `v2/backoffice`, en local seulement.

| Adresse | Rôle |
|---|---|
| https://www.pme-online.local | Site public (front V2) et API `pme/v1` |
| https://pme-online.local | Redirigé vers www, chemin et paramètres conservés |
| https://admin.pme-online.local | Administration |

- [Installer](docs/INSTALLATION.md)
- [Exploiter : accès, sauvegarde, tâches, production](docs/EXPLOITATION.md)
- [Fonctions, droits, statuts](docs/FONCTIONS.md)
- [Sécurité et données](docs/SECURITE.md)
- [Rapport de recette, réserves et décisions ouvertes](docs/RECETTE.md)
- [Description de l'API](docs/openapi.json)

`public/wp-content/plugins/pme-online-core` porte le métier. `public/wp-content/plugins/pme-online-api-manager` tient le registre des API. `public/wp-content/mu-plugins/pme-separation.php` sépare les hôtes. Le cœur de WordPress n'est ni versionné ni modifié.
