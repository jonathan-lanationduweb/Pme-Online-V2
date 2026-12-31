<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }
require __DIR__ . '/inc/vite.php';
require __DIR__ . '/inc/affichage.php';
require __DIR__ . '/inc/menus.php';

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag'); add_theme_support('post-thumbnails'); add_theme_support('responsive-embeds');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['principal' => 'Menu principal', 'pied' => 'Pied de page : plateforme', 'pied-ressources' => 'Pied de page : ressources']);
    add_theme_support('elementor');
});
add_filter('document_title_separator', static fn(): string => '·');
add_filter('body_class', static function (array $c): array { if (is_user_logged_in()) { $c[] = 'membre'; } return array_diff($c, ['logged-in']); });
add_filter('show_admin_bar', '__return_false');
// Rien d'inutile dans les pages publiques.
add_action('init', static function (): void { remove_action('wp_head', 'print_emoji_detection_script', 7); remove_action('wp_print_styles', 'print_emoji_styles'); remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles'); add_filter('emoji_svg_url', '__return_false'); });
add_action('wp_enqueue_scripts', static function (): void { foreach (['wp-block-library', 'classic-theme-styles', 'global-styles'] as $h) { if (!is_singular() || !has_blocks()) { wp_dequeue_style($h); } } }, 100);
/** Pages légales : le texte vient de l'administration PME-Online, le thème ne fait que l'afficher. */
add_filter('template_include', static fn(string $t): string => !is_404() && pme_legale() ? get_theme_file_path('legale.php') : $t);
