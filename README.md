# PME-Online

Maquette V1 du site, PC et mobile. HTML, CSS et JavaScript simples, sans compilation.

## Arborescence

```
index.html              Accueil
404.html                Page introuvable, et redirection des anciennes adresses
pages/                  Toutes les autres pages (34)
assets/
  css/
    socle.css           Styles communs : couleurs, boutons, en-tête, pied de page, mobile
    pages/              Un fichier par page, du même nom que la page
  js/
    socle.js            En-tête, menus, comptes de démonstration
    interrupteur.js     Interrupteur Login | Register de l'en-tête mobile
    pages/              Un fichier par page, du même nom que la page
  images/
  fonts/
```

Pour modifier l'annuaire : `pages/annuaire.html`, `assets/css/pages/annuaire.css`, `assets/js/pages/annuaire.js`.
Exception : `conditions`, `confidentialite` et `mentions-legales` partagent `juridique.css`.
Certaines pages n'ont pas de script propre.

## Lancer en local

```
python -m http.server 4310 --bind 127.0.0.1
```

Puis ouvrir http://127.0.0.1:4310/

## Conventions

- Le CSS d'une page se charge après `socle.css`.
- Dans `socle.js`, un lien s'écrit avec le seul nom de la page ; `chemin()` et `relier()` ajoutent le bon dossier.
- Après une modification CSS ou JS, augmenter le numéro `?v=` dans toutes les pages.
