# Backoffice PME-Online V2

WordPress 7.2, trois hôtes séparés, données métier dans des tables InnoDB dédiées. Branche `v2/backoffice`, en local seulement.

| Adresse | Rôle |
|---|---|
| https://www.pme-online.local | Site public : thème Vite, pages Elementor, API `pme/v1` |
| https://pme-online.local | Redirigé vers www, chemin et paramètres conservés |
| https://admin.pme-online.local | Administration WordPress native. Connexion de l'équipe : `/acces-equipe/` |

- [Installer](docs/INSTALLATION.md)
- [Exploiter : accès, sauvegarde, tâches, production](docs/EXPLOITATION.md)
- [Fonctions, droits, statuts](docs/FONCTIONS.md)
- [Sécurité et données](docs/SECURITE.md)
- [Rapport de recette, réserves et décisions ouvertes](docs/RECETTE.md)
- [Blocs Elementor](docs/BLOCS.md)
- [Description de l'API](docs/openapi.json)

`public/wp-content/plugins/pme-online-core` porte le métier et ajoute ses menus à wp-admin. `public/wp-content/plugins/pme-online-widgets` contient les blocs Elementor. `public/wp-content/themes/pme-online` est notre thème, pour le site public seulement. `public/wp-content/plugins/pme-online-api-manager` tient le registre des API. `public/wp-content/mu-plugins/pme-separation.php` sépare les hôtes. Le cœur de WordPress et Elementor ne sont ni versionnés ni modifiés. Le front statique, à la racine du dépôt, reste la référence visuelle.
