<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

/** Icônes du thème. Dessins repris du front V2. */
function pme_icone(string $n, string $classe = ''): string {
    $p = ['sceau' => ['0 0 16 16', '<circle cx="8" cy="8" r="8" fill="currentColor"/><path d="m4.8 8.3 2.1 2.1 4.3-4.6" fill="none" stroke="var(--coche,#FEF9FD)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'], 'avis' => ['0 0 24 24', '<path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15zM10 21.5h4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>'], 'messages' => ['0 0 24 24', '<path d="M4 5.5h16v11H11l-4.5 3.5v-3.5H4z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>'], 'menu' => ['0 0 24 24', '<path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>']][$n];
    return '<svg' . ($classe ? ' class="' . esc_attr($classe) . '"' : '') . ' viewBox="' . $p[0] . '" aria-hidden="true" focusable="false">' . $p[1] . '</svg>';
}
/** Le thème reste affichable si l'extension PME-Online est coupée. */
function pme_actif(): bool { return class_exists('PME\Site'); }
function pme_lien(string $page): string { return pme_actif() ? PME\Site::url($page) : home_url('/'); }
function pme_visiteur(): array { return pme_actif() ? PME\Site::visiteur() : ['connecte' => false, 'nom' => '']; }
function pme_compteurs(): array { return pme_actif() ? PME\Site::compteurs() : ['avis' => 0, 'messages' => 0]; }
function pme_legale(): ?array { return pme_actif() ? PME\Site::legaleCourante() : null; }
/** Page faite avec Elementor. Si Elementor est coupé, l'extension de widgets fournit un rendu simple ; sinon, le contenu WordPress. */
function pme_contenu(): string {
    $id = (int) get_the_ID(); $mise = get_post_meta($id, '_elementor_edit_mode', true) === 'builder';
    if ($mise && !did_action('elementor/loaded')) { $h = (string) apply_filters('pme_rendu_sans_elementor', '', $id); if ($h !== '') { return $h; } }
    return (string) apply_filters('the_content', get_the_content());
}
function pme_pleine_largeur(): bool { return get_post_meta((int) get_the_ID(), '_elementor_edit_mode', true) === 'builder'; }
