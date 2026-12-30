# Installation locale (Wamp)

Prérequis : Wamp, PHP 8.3, MySQL 8.4, Git Bash. Commandes à lancer depuis `backoffice/`, `php` désignant PHP 8.3.

1. **WordPress 7.2 fr_FR** : télécharger l'archive sur fr.wordpress.org, vérifier son SHA1, copier son contenu dans `public/` sans remplacer `wp-content/plugins` ni `wp-content/mu-plugins`. `wp-config.php` reste dans `backoffice/`, hors du dossier servi.
2. **Base et secrets** : `php outils/preparer.php`. Crée `C:/wamp64/prive-pme-online/secrets-local.php`, la base `pme_online_v2` et un compte limité à cette base.
3. **Tables, rôles, listes de départ** : `php outils/installer.php`. Se relance sans risque : seules les migrations manquantes s'appliquent.
4. **Certificat** : `bash outils/certificat.sh C:/wamp64/prive-pme-online/certificats`.
5. **Hôtes Wamp** : `php outils/wamp.php installer`. Copie les fichiers d'origine, contrôle la syntaxe, remet tout en place en cas d'erreur.
6. **Windows, en administrateur** : `outils/autoriser-windows.ps1`. Ajoute les trois noms au fichier hosts, approuve le certificat, redémarre Apache. Avant de redémarrer, attendre qu'aucun autre site Wamp ne soit en pleine mise à jour.
7. **Premier responsable** : `php outils/acces.php creer`, dans votre propre terminal. Le mot de passe est saisi masqué. Aucun compte ni mot de passe n'est livré.
8. **Tâche planifiée** : `powershell -ExecutionPolicy Bypass -File outils/planifier-windows.ps1`.
9. **Courriels** : installer et lancer Mailpit, voir EXPLOITATION.

La base se consulte dans le phpMyAdmin de Wamp, sur `localhost` seulement. Elle n'est pas servie par l'hôte d'administration.

## Revenir en arrière

`php outils/wamp.php retirer`, puis redémarrer Apache. `powershell … planifier-windows.ps1 -Retirer`. Les trois lignes du fichier hosts et le certificat « PME-Online local » (magasin Racines de l'ordinateur) se retirent à la main. `php outils/installer.php reculer` annule la dernière migration et **supprime ses tables** : sauvegarder avant.
