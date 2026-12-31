<?php
/** Installe WordPress et applique les migrations. Peut être relancé sans risque : ne remplace jamais une donnée existante. */
declare(strict_types=1);
require __DIR__ . '/commun.php';
$s = pme_secrets(); $neuf = false; mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); [$h, $p] = explode(':', $s['db_hote']); $db = new mysqli($h, $s['db_utilisateur'], $s['db_mot_de_passe'], $s['db_nom'], (int) $p);
if (!$db->query("SHOW TABLES LIKE 'pmeo\\_options'")->num_rows) { $neuf = true; define('WP_INSTALLING', true); } $db->close();
pme_wordpress(); global $wpdb;
$wpdb->query('SET SESSION default_storage_engine=InnoDB');
if ($neuf) {
    require_once ABSPATH . 'wp-admin/includes/upgrade.php'; add_filter('pre_wp_mail', '__return_true');
    // Compte technique d'installation, supprimé juste après : aucun mot de passe par défaut ne subsiste.
    $r = wp_install('PME-Online', 'installation', 'installation@invalid.invalid', false, '', bin2hex(random_bytes(32)), 'fr_FR');
    $wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE user_id=" . (int) $r['user_id']); $wpdb->query("DELETE FROM {$wpdb->users} WHERE ID=" . (int) $r['user_id']); $wpdb->query("DELETE FROM {$wpdb->posts}"); $wpdb->query("DELETE FROM {$wpdb->comments}");
    foreach (['users_can_register' => 0, 'default_role' => 'subscriber', 'blog_public' => 0, 'default_comment_status' => 'closed', 'default_ping_status' => 'closed', 'admin_email' => 'administration@invalid.invalid', 'timezone_string' => 'Europe/Paris', 'date_format' => 'd/m/Y', 'time_format' => 'H:i', 'active_plugins' => ['pme-online-api-manager/pme-online-api-manager.php', 'pme-online-core/pme-online-core.php']] as $k => $v) { update_option($k, $v); }
    echo "WordPress installé. Relance pour les migrations.\n"; passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__), $c); exit($c);
}
require_once ABSPATH . 'wp-admin/includes/upgrade.php'; if ((int) get_option('db_version') !== (int) $GLOBALS['wp_db_version']) { wp_upgrade(); }
if (($argv[1] ?? '') === 'reculer') { echo 'Migration annulée : ' . (PME\Migrations::reculer() ?: 'aucune') . "\n"; exit; }
$m = PME\Migrations::appliquer(); echo $m ? 'Migrations appliquées : ' . implode(', ', $m) . "\n" : "Base à jour.\n";
PME\Roles::installer(); if (!function_exists('dbDelta')) { exit(1); } PME_API_Manager::upgrade();
global $wp_rewrite; $wp_rewrite->set_permalink_structure('/%postname%/'); flush_rewrite_rules(false);
foreach (['secteurs' => ['Agriculture et environnement', 'Artisanat', 'Bâtiment et travaux publics', 'Commerce et distribution', 'Communication et marketing', 'Conseil et services aux entreprises', 'Énergie', 'Formation', 'Hôtellerie et restauration', 'Immobilier', 'Industrie', 'Numérique', 'Santé et social', 'Transport et logistique', 'Autre'],
    'categories' => ['Gestion et finances', 'Juridique', 'Ressources humaines', 'Commercial', 'Numérique', 'Création et reprise', 'Présentations', 'Retours de terrain', 'La plateforme']] as $t => $l) { if (!PME\Db::n("SELECT COUNT(*) FROM {{$t}}")) { foreach ($l as $i => $n) { PME\Db::inserer($t, ['code' => sanitize_title($n), 'nom' => $n, 'position' => $i + 1]); } echo "Liste de départ : $t\n"; } }
// Descriptions de départ, celles du front. Une description déjà écrite par l'équipe n'est jamais remplacée.
foreach (['gestion-et-finances' => 'Factures, relances, banque, expert-comptable', 'juridique' => 'Bail commercial, contrats, statuts, litiges', 'ressources-humaines' => 'Recruter, former, payer, garder ses équipes', 'commercial' => "Prospection, prix, appels d'offres", 'numerique' => 'Logiciels, sauvegardes, site internet, sécurité', 'creation-et-reprise' => "Statuts, reprise d'entreprise, aides au démarrage", 'presentations' => 'Dites qui vous êtes et ce que vous cherchez', 'retours-de-terrain' => "Ce qui a marché, ce qui a raté, chiffres à l'appui", 'la-plateforme' => "Annonces de l'équipe, nouveautés, vos idées"] as $c => $x) { PME\Db::modifier('categories', ['description' => $x], ['code' => $c, 'description' => '']); }
require __DIR__ . '/site.php'; pme_site();
// Hors production, l'annuaire se remplit avec les entreprises fictives du dépôt. Aucune source réelle n'est branchée ici.
if (PME_ENV !== 'production') { if (get_option('pme_source_' . PME\Sources::AFG) === false) { PME\Sources::regler(PME\Sources::AFG, 'fictive'); } if (PME\Sources::mode() === 'fictive') { echo 'Entreprises fictives : ' . PME\Sources::synchroniser(true) . ".\n"; } }
$q = "SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema=DATABASE() AND engine<>'InnoDB'"; foreach ($wpdb->get_col($q) as $x) { $wpdb->query('ALTER TABLE `' . esc_sql($x) . '` ENGINE=InnoDB'); } // Tables créées par une extension avec le moteur par défaut du serveur.
$x = $wpdb->get_col($q); if ($x) { echo 'ATTENTION, tables hors InnoDB : ' . implode(', ', $x) . "\n"; exit(1); }
echo 'Tables InnoDB : ' . $wpdb->get_var("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()") . '. MySQL ' . $wpdb->get_var('SELECT VERSION()') . '. WordPress ' . get_bloginfo('version') . ".\n";
