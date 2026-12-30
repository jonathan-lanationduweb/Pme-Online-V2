# État de référence : lot 1

Validé fonctionnellement le 30/12/2026, sous réserve de contrôles complémentaires. Commit de référence du code : `74029a6`, branche `v2/backoffice`.

## Ce qui ne doit pas changer
- L'administration WordPress native : tableau de bord, menus et écrans d'origine.
- Le métier dans les menus des extensions `pme-online-core` et `pme-online-api-manager`.
- Le thème Vite `pme-online`, Elementor gratuit et les blocs de `pme-online-widgets`.
- Les deux hôtes séparés, `/connexion/` pour les membres et `/acces-equipe/` pour l'équipe.
- Google et la double authentification inactifs. Aucune API réelle.

## Retrouver cet état
- Code, sans toucher à la branche : `git worktree add ../reference-lot-1 74029a6`
- Base : une sauvegarde chiffrée est gardée hors du dépôt. Essai et restauration : voir `EXPLOITATION.md`, « Sauvegarde ».

## Résultats
`RECETTE.md` donne les résultats de ce commit. Ces séries ne couvrent pas tout : des contrôles complémentaires ont montré ensuite des points à corriger, traités avant le lot 2 après validation de son plan.
