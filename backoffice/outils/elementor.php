<?php
/** Pose Elementor (version gratuite, non modifiée) : paquet officiel, empreinte vérifiée avant ouverture. Usage : php outils/elementor.php [paquet.zip] */
declare(strict_types=1);
require __DIR__ . '/commun.php';
const PME_ELEMENTOR = '4.4.5', PME_ELEMENTOR_SHA256 = 'a3b13114456d153d22d82c598f672031ab6a03fb671f0742a03c3387105e479b';
$d = dirname(__DIR__) . '/public/wp-content/plugins'; if (is_dir("$d/elementor")) { exit("Elementor est déjà en place.\n"); }
$z = $argv[1] ?? ''; $tmp = ''; if ($z === '') { $z = $tmp = tempnam(sys_get_temp_dir(), 'pme'); if (!copy('https://downloads.wordpress.org/plugin/elementor.' . PME_ELEMENTOR . '.zip', $z)) { exit("Téléchargement impossible.\n"); } }
try {
    if (!is_file($z) || !hash_equals(PME_ELEMENTOR_SHA256, (string) hash_file('sha256', $z))) { fwrite(STDERR, "Empreinte différente de celle attendue : rien n'est installé.\n"); exit(1); }
    $a = new ZipArchive(); if ($a->open($z) !== true || !$a->extractTo($d)) { fwrite(STDERR, "Ouverture du paquet impossible.\n"); exit(1); } $a->close(); echo 'Elementor ' . PME_ELEMENTOR . " posé.\n";
} finally { if ($tmp) { @unlink($tmp); } }
