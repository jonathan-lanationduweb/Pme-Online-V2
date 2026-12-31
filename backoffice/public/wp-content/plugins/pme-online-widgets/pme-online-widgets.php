<?php
/**
 * Plugin Name: PME-Online Widgets
 * Description: Blocs PME-Online pour Elementor : annuaire, fiche d'entreprise, revendication, dossier et compte. Présentation seulement, les règles sont dans l'extension PME-Online.
 * Version: 1.0.0
 * Requires PHP: 8.2
 */
declare(strict_types=1);
namespace PME\Widgets;
if (!defined('ABSPATH')) { exit; }
const VERSION = '1.0.0';
add_action('plugins_loaded', static function (): void {
    if (!class_exists('PME\Site')) { add_action('admin_notices', static function (): void { echo '<div class="notice notice-error"><p>PME-Online Widgets a besoin de l\'extension PME-Online.</p></div>'; }); return; }
    require_once __DIR__ . '/src/Catalogue.php'; require_once __DIR__ . '/src/Rendu.php'; require_once __DIR__ . '/src/Commun.php'; require_once __DIR__ . '/src/Espace.php'; require_once __DIR__ . '/src/Affaires.php'; require_once __DIR__ . '/src/Vivant.php'; require_once __DIR__ . '/src/Sections.php';
    add_action('init', static function (): void { foreach (['css' => 'wp_register_style', 'js' => 'wp_register_script'] as $e => $f) { $f('pme-widgets', plugins_url("assets/widgets.$e", __FILE__), [], (string) filemtime(__DIR__ . "/assets/widgets.$e"), $e === 'js' ? ['strategy' => 'defer', 'in_footer' => true] : 'all'); } });
    add_action('elementor/elements/categories_registered', static function ($m): void { $m->add_category('pme-online', ['title' => 'PME-Online', 'icon' => 'eicon-site-identity']); });
    add_action('elementor/widgets/register', static function ($m): void { require_once __DIR__ . '/src/Widgets.php'; foreach (classes() as $c) { $m->register(new $c()); } });
    // Elementor coupé : les pages gardent leurs textes et leurs blocs PME-Online, sans la mise en page.
    add_filter('pme_rendu_sans_elementor', [Rendu::class, 'sansElementor'], 10, 2);
}, 20);
