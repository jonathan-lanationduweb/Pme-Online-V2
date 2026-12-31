<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

/** Icônes du thème. Dessins repris du front V2. */
function pme_icone(string $n, string $classe = ''): string {
    static $p = [
        'sceau' => ['0 0 16 16', '<circle cx="8" cy="8" r="8" fill="currentColor"/><path d="m4.8 8.3 2.1 2.1 4.3-4.6" fill="none" stroke="var(--coche,#FEF9FD)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'],
        'avis' => ['0 0 24 24', '<path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15zM10 21.5h4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>'],
        'messages' => ['0 0 24 24', '<path d="M4 5.5h16v11H11l-4.5 3.5v-3.5H4z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>'],
        'menu' => ['0 0 16 16', '<path d="M2.5 5h11M2.5 11h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>'],
        'bas' => ['0 0 16 16', '<path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>'],
        'loupe' => ['0 0 16 16', '<g fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></g>'],
        'maison' => ['0 0 24 24', '<path d="M4 10.5 12 4l8 6.5V20h-5.5v-5.5h-5V20H4z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>'],
        'annuaire' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></g>'],
        'mallette' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V5.5h6v2M3.5 12.5h17"/></g>'],
        'grille' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/></g>'],
        'reseau' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.2c2.4.1 4.3 1.7 4.9 4.8"/></g>'],
    ];
    [$b, $d] = $p[$n];
    return '<svg' . ($classe ? ' class="' . esc_attr($classe) . '"' : '') . ' viewBox="' . $b . '" aria-hidden="true" focusable="false">' . $d . '</svg>';
}
/** Le thème reste affichable si l'extension PME-Online est coupée. */
function pme_actif(): bool { return class_exists('PME\Site'); }
function pme_lien(string $page): string { return pme_actif() ? PME\Site::url($page) : home_url('/'); }
function pme_visiteur(): array { return pme_actif() ? PME\Site::visiteur() : ['connecte' => false, 'nom' => '']; }
function pme_initiales(string $n): string { $m = preg_split('/[\s-]+/u', trim($n)) ?: []; return mb_strtoupper(mb_substr($m[0] ?? '', 0, 1) . mb_substr($m[1] ?? '', 0, 1)); }
function pme_compteurs(): array { return pme_actif() ? PME\Site::compteurs() : ['avis' => 0, 'messages' => 0]; }
function pme_legale(): ?array { return pme_actif() ? PME\Site::legaleCourante() : null; }
/** Page faite avec Elementor. Si Elementor est coupé, l'extension de widgets fournit un rendu simple ; sinon, le contenu WordPress. */
function pme_contenu(): string {
    $id = (int) get_the_ID(); $mise = get_post_meta($id, '_elementor_edit_mode', true) === 'builder';
    if ($mise && !did_action('elementor/loaded')) { $h = (string) apply_filters('pme_rendu_sans_elementor', '', $id); if ($h !== '') { return $h; } }
    return (string) apply_filters('the_content', get_the_content());
}
function pme_pleine_largeur(): bool { return get_post_meta((int) get_the_ID(), '_elementor_edit_mode', true) === 'builder'; }
