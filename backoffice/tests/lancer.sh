#!/usr/bin/env bash
# Recette complète sur la base de test : jeu fictif, puis les deux parties en parallèle.
cd "$(dirname "$0")"; export PME_ENV=test XDEBUG_MODE=off PYTHONIOENCODING=utf-8 PYTHONDONTWRITEBYTECODE=1 PHP="${PHP:-C:/wamp64/bin/php/php8.3.28/php.exe}"; S="${1:-.sortie}"; mkdir -p "$S"
: > "${PME_PRIVE:-C:/wamp64/prive-pme-online}/journaux/wordpress-test.log"
"$PHP" ../outils/installer.php > "$S/installer.txt" && "$PHP" jeu.php || exit 1
python recette.py droits > "$S/droits.txt" 2>&1 & A=$!; python recette.py parcours > "$S/parcours.txt" 2>&1 & B=$!
wait $A; a=$?; wait $B; b=$?; cat "$S/droits.txt" "$S/parcours.txt"; exit $((a || b))
