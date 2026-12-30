<?php
/** Jetons CSRF valides pour les sessions de la recette : permet de tester les droits eux-mêmes, et pas seulement l'absence de jeton. */
declare(strict_types=1);
require dirname(__DIR__) . '/outils/commun.php'; if (pme_env() !== 'test') { exit(1); } pme_wordpress(); $o = [];
foreach (json_decode(stream_get_contents(STDIN), true) as $nom => [$id, $cookie]) { $_COOKIE[LOGGED_IN_COOKIE] = $cookie; wp_set_current_user($id); foreach (array_keys(PME\Ecrans::actions()) as $a) { $o[$nom][$a] = wp_create_nonce('pme|' . $a); } } echo json_encode($o);
