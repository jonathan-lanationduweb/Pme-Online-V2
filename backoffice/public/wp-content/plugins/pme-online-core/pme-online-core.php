<?php
/**
 * Plugin Name: PME-Online
 * Description: Comptes, entreprises, vérifications, réseau, forum, devis, appels d'offres, contenus, modération et administration.
 * Version: 1.2.0
 * Requires PHP: 8.2
 */
declare(strict_types=1);
namespace PME;
if (!defined('ABSPATH')) { exit; }
if (!defined('PME_CONTEXTE') || !class_exists('PME_Separation')) { return; }
foreach (['Socle', 'Acces', 'Comptes', 'Entreprises', 'Sources', 'Site', 'Echanges', 'Contenus', 'Api', 'Admin', 'Ecrans', 'Natif'] as $f) { require_once __DIR__ . "/src/$f.php"; }
Sessions::brancher(); Site::brancher(); Natif::brancher();
add_action('init', [Editorial::class, 'enregistrer'], 5);
add_action('rest_api_init', [Api::class, 'brancher']);
add_action('init', [Admin::class, 'servir'], 20);
add_filter('pre_wp_mail', [Avis::class, 'natif'], 10, 2);
// Alertes du registre API : par la file de courriels, aux personnes qui le gèrent.
add_filter('pme_api_send_alert', static fn($r, array $a) => Avis::alerteApi($a), 10, 2);
add_filter('pme_api_alert_delivery', static fn($r, array $refs, bool $relancer) => Avis::suiviAlerte($refs, $relancer), 10, 3);
