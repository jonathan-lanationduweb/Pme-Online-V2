<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

/** Menu de l'administration (Apparence > Menus), rangé par parents. Un sous-menu garde la description saisie sous chaque lien. */
function pme_menu(string $lieu): array {
    static $lu = []; if (isset($lu[$lieu])) { return $lu[$lieu]; } $n = get_nav_menu_locations()[$lieu] ?? 0; $l = $n ? wp_get_nav_menu_items($n) : []; if (!$l) { return $lu[$lieu] = []; }
    $ici = (int) get_queried_object_id(); $chemin = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH); $o = [];
    foreach ($l as $i) {
        $c = (string) wp_parse_url((string) $i->url, PHP_URL_PATH); $x = ['titre' => $i->title, 'url' => $i->url, 'note' => trim((string) $i->description), 'cible' => $i->target, 'enfants' => [], 'ici' => $i->type === 'post_type' && (int) $i->object_id === $ici || ($c !== '' && $c !== '/' && $c === $chemin), 'sous' => strlen($c) > 1 && str_starts_with($chemin, $c)];
        if ($i->menu_item_parent && isset($o[(int) $i->menu_item_parent])) { $o[(int) $i->menu_item_parent]['enfants'][] = $x; } elseif (!$i->menu_item_parent) { $o[(int) $i->ID] = $x; }
    }
    return $lu[$lieu] = array_values($o);
}
function pme_menu_lien(array $x, string $plus = ''): string { return '<a href="' . esc_url($x['url']) . '"' . ($x['ici'] ? ' aria-current="page"' : '') . ($x['cible'] === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>' . esc_html($x['titre']) . ($plus !== '' ? '<small>' . esc_html($plus) . '</small>' : '') . '</a>'; }
/** Barre du haut : un lien, ou un volet quand l'entrée a des sous-liens. */
function pme_menu_haut(): string {
    $h = '';
    foreach (pme_menu('principal') as $x) {
        if (!$x['enfants']) { $x['ici'] = $x['ici'] || $x['sous']; $h .= pme_menu_lien($x); continue; } $la = $x['ici'] || $x['sous'] || array_filter($x['enfants'], static fn($e) => $e['ici'] || $e['sous']);
        $h .= '<details class="deroulant"' . ($la ? ' data-courant' : '') . '><summary>' . esc_html($x['titre']) . ' ' . pme_icone('bas') . '</summary><div>'; foreach ($x['enfants'] as $e) { $h .= pme_menu_lien($e, $e['note']); } $h .= '</div></details>';
    } return $h;
}
/** Menu du téléphone : les mêmes pages, à plat et sans doublon. */
function pme_menu_plat(): string { $vus = []; $h = ''; foreach (pme_menu('principal') as $x) { foreach ([$x, ...$x['enfants']] as $e) { if (isset($vus[$e['url']])) { continue; } $vus[$e['url']] = 1; $h .= pme_menu_lien($e); } } return $h; }
/** Recherche de l'en-tête. Sans script : chaque bouton envoie les mots dans sa rubrique. */
function pme_recherche(): string {
    if (!pme_actif()) { return ''; } $h = '<details class="bulle bulle-recherche"><summary class="icone-btn" aria-label="Rechercher">' . pme_icone('loupe') . '</summary><div class="bulle-panneau"><form class="bulle-form" role="search" method="get" action="' . esc_url(pme_lien('annuaire')) . '"><label class="sr" for="bulle-q">Rechercher</label>' . pme_icone('loupe') . '<input id="bulle-q" class="saisie" name="q" type="search" maxlength="80" autocomplete="off" placeholder="Entreprise, SIREN, métier, sujet"><button class="btn btn-action btn-petit" type="submit">Chercher</button><div class="bulle-portee" role="group" aria-label="Chercher dans une autre rubrique">';
    foreach (['forum' => 'Dans le forum', 'guide' => 'Dans le guide', 'academie' => "Dans l'académie"] as $p => $t) { $h .= '<button type="submit" class="puce" formaction="' . esc_url(pme_lien($p)) . '">' . esc_html($t) . '</button>'; } $h .= '</div></form>';
    $s = array_slice(PME\Site::secteurs(), 0, 4, true); if ($s) { $h .= '<p class="bulle-titre">Métiers de l\'annuaire</p><ul class="bulle-suggestions">'; foreach ($s as $i => $n) { $h .= '<li><a href="' . esc_url(add_query_arg('secteur', (int) $i, pme_lien('annuaire'))) . '">' . esc_html($n) . '</a></li>'; } $h .= '</ul>'; }
    return $h . '</div></details>';
}
