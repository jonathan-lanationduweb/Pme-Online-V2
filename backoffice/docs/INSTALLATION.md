# Installation locale (Wamp)

Prérequis : Wamp, PHP 8.3, MySQL 8.4, Git Bash, Node 22.12 ou plus. Commandes à lancer depuis `backoffice/`, `php` désignant PHP 8.3.

1. **WordPress 7.2 fr_FR** : télécharger l'archive sur fr.wordpress.org, vérifier son SHA1, copier son contenu dans `public/` sans remplacer `wp-content/plugins` ni `wp-content/mu-plugins`. `wp-config.php` reste dans `backoffice/`, hors du dossier servi.
   **Elementor gratuit** : `php outils/elementor.php` télécharge la version 4.4.5 sur wordpress.org et contrôle son empreinte. Elementor Pro n'est pas nécessaire.
   **Thème** : dans `public/wp-content/themes/pme-online/`, `npm ci` puis `npm run build`.
2. **Base et secrets** : `php outils/preparer.php`. Crée `C:/wamp64/prive-pme-online/secrets-local.php`, la base `pme_online_v2` et un compte limité à cette base.
3. **Tables, rôles, listes de départ** : `php outils/installer.php`. Se relance sans risque : seules les migrations manquantes s'appliquent.
4. **Certificat** : `bash outils/certificat.sh C:/wamp64/prive-pme-online/certificats`.
5. **Hôtes Wamp** : `php outils/wamp.php installer`. Copie les fichiers d'origine, contrôle la syntaxe, remet tout en place en cas d'erreur.
6. **Windows, en administrateur** : `outils/autoriser-windows.ps1`. Ajoute les trois noms au fichier hosts, approuve le certificat, redémarre Apache. Avant de redémarrer, attendre qu'aucun autre site Wamp ne soit en pleine mise à jour.
7. **Premier responsable** : `php outils/acces.php creer`, dans votre propre terminal. Le mot de passe est saisi masqué. Ce compte peut installer des extensions. Pour donner ce droit à un responsable existant : `php outils/acces.php extensions`. Aucun compte ni mot de passe n'est livré.
8. **Tâche planifiée** : `powershell -ExecutionPolicy Bypass -File outils/planifier-windows.ps1`.
9. **Courriels** : installer et lancer Mailpit, voir EXPLOITATION.

La base se consulte dans le phpMyAdmin de Wamp, sur `localhost` seulement. Elle n'est pas servie par l'hôte d'administration.

## Travailler sur le thème
`npm run dev` dans le dossier du thème : les styles et scripts se rechargent en HTTPS, avec le certificat local. Seul l'environnement local s'en sert. Serveur Vite arrêté, le site reprend les fichiers construits. Aucune variable `VITE_*` ne doit contenir de secret : elles finissent dans le navigateur.

## Revenir en arrière

`php outils/wamp.php retirer`, puis redémarrer Apache. `powershell … planifier-windows.ps1 -Retirer`. Les trois lignes du fichier hosts et le certificat « PME-Online local » (magasin Racines de l'ordinateur) se retirent à la main. `php outils/installer.php reculer` annule la dernière migration et **supprime ses tables** : sauvegarder avant.
