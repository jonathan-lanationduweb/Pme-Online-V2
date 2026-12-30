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
add_filter('pme_api_send_alert', static function ($r, string $genre, int $id): bool {
    foreach (get_users(['capability' => 'pme_manage_apis']) as $u) { if (!get_user_meta($u->ID, 'pme_desactive', true)) { Avis::courriel($u->user_email, "$genre sur une API", "Un changement d'état concerne l'API numéro $id.\n\nConsultez sa fiche : " . PME_URL_ADMIN . Natif::url("/api/$id"), "api|$id|$genre|" . $u->ID . '|' . gmdate('YmdH')); } }
    return true;
}, 10, 3);
