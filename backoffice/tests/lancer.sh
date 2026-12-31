#!/usr/bin/env bash
# Recette complète sur la base de test. Deux séries à la fois : au-delà, le poste ralentit et fausse les délais.
# Usage : bash tests/lancer.sh [dossier-des-résultats] [groupe…]   Groupes : droits navigateur serveur
cd "$(dirname "$0")"; export PME_ENV=test XDEBUG_MODE=off PYTHONIOENCODING=utf-8 PYTHONDONTWRITEBYTECODE=1 PHP="${PHP:-C:/wamp64/bin/php/php8.3.28/php.exe}"; S="${1:-.sortie/recette}"; shift; mkdir -p "$S"; G="${*:-droits navigateur serveur}"
JOURNAL="${PME_PRIVE:-C:/wamp64/prive-pme-online}/journaux/wordpress-test.log"
neuf() { : > "$JOURNAL"; "$PHP" -d xdebug.mode=off ../outils/installer.php > "$S/installer.txt" && "$PHP" -d xdebug.mode=off jeu.php > "$S/jeu.txt" || exit 1; }
py() { python recette.py "$1" > "$S/$1.txt" 2>&1; }
py2() { python "$1.py" > "$S/$1.txt" 2>&1; }
for g in $G; do case $g in
  droits) neuf; py ecrans & py actions & wait; "$PHP" aide.php liberer; py natif & py hotes & wait; neuf; py parcours;;
  navigateur) neuf; node ecrans.mjs "$S/ecrans" > "$S/ecrans-visuels.txt" 2>&1 & sleep 12; node site.mjs editeur "$S/site" > "$S/site-editeur.txt" 2>&1 & wait; neuf; node site.mjs pages "$S/site" > "$S/site-pages.txt" 2>&1 & sleep 12; node site.mjs parcours "$S/site" > "$S/site-parcours.txt" 2>&1 & wait; neuf; node espace.mjs "$S/espace" > "$S/espace.txt" 2>&1;;
  serveur) neuf; A=../public/wp-content/plugins/pme-online-api-manager; "$PHP" $A/tests.php > "$S/api-unitaires.txt" 2>&1; "$PHP" api-manager/integration-tests.php > "$S/api-integration.txt" 2>&1; "$PHP" api-manager/migration-tests.php > "$S/api-migration.txt" 2>&1; "$PHP" api-manager/fiabilite-tests.php > "$S/api-fiabilite.txt" 2>&1; py2 inscription; py2 rattachement; py2 membres; "$PHP" metier.php migrations > "$S/metier.txt" 2>&1; neuf;;
esac; done
grep -hE "ÉCHEC|échec\(s\)|problème\(s\)|tests OK|^PASS|^ - |Traceback|ARRÊT" "$S"/*.txt | sort -u
