<?php
declare(strict_types=1);
namespace PME\Widgets;
use PME\{Entreprises, Fichiers, Refus, Saisie, Site, Sources, Temps, Verifications};

/** HTML des blocs, sans Elementor ni SQL. Tout texte passe par e() ou esc_url(). Les droits sont ceux des services appelés. */
final class Rendu {
    private const ICONES = ['sceau' => ['0 0 16 16', '<circle cx="8" cy="8" r="8" fill="currentColor"/><path d="m4.8 8.3 2.1 2.1 4.3-4.6" fill="none" stroke="var(--coche,#FEF9FD)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'], 'loupe' => ['0 0 16 16', '<g fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></g>'],
        'lieu' => ['0 0 16 16', '<g fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M8 14.5s4.5-4.2 4.5-7.8a4.5 4.5 0 0 0-9 0c0 3.6 4.5 7.8 4.5 7.8z"/><circle cx="8" cy="6.7" r="1.6"/></g>'], 'fleche' => ['0 0 16 16', '<path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>'],
        'coche' => ['0 0 16 16', '<path d="m3.5 8.5 3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'], 'cadenas' => ['0 0 16 16', '<g fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><rect x="3.5" y="7" width="9" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></g>'],
        'reglages' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 7h9M19 7h1M4 17h1M11 17h9"/><circle cx="16" cy="7" r="2.5"/><circle cx="8" cy="17" r="2.5"/></g>']];
    static bool $editeur = false;

    static function bloc(string $bloc, array $s, bool $editeur = false): string {
        if (!isset(Catalogue::blocs()[$bloc])) { return ''; }
        self::$editeur = $editeur; $s = array_replace(Catalogue::defauts($bloc), array_filter($s, static fn($v) => $v !== null)); $f = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $bloc))));
        try { $h = is_callable([Espace::class, $f]) ? Espace::$f($s) : (is_callable([Affaires::class, $f]) ? Affaires::$f($s) : self::$f($s)); }
        catch (Refus $x) { $h = self::avis($x->getMessage(), 'erreur'); }
        catch (\Throwable $x) { $n = bin2hex(random_bytes(4)); error_log("PME bloc $n $bloc : " . $x->getMessage() . ' @ ' . basename($x->getFile()) . ':' . $x->getLine()); $h = self::avis("Cette partie de la page n'a pas pu être chargée. Rechargez la page dans un instant. Référence : $n.", 'erreur'); }
        return $h === '' ? '' : '<div class="pmew pmew-' . $bloc . '"' . ($editeur ? ' data-apercu' : '') . '>' . $h . '</div>';
    }
    static function sansElementor(string $h, int $page): string {
        $d = json_decode((string) get_post_meta($page, '_elementor_data', true), true); if (!is_array($d)) { return $h; } wp_enqueue_style('pme-widgets'); wp_enqueue_script('pme-widgets');
        $lire = static function (array $l) use (&$lire): string {
            $o = '';
            foreach ($l as $x) {
                $s = (array) ($x['settings'] ?? []); $t = (string) ($x['widgetType'] ?? '');
                if (str_starts_with($t, 'pme-')) { $b = substr($t, 4); $o .= self::bloc($b, array_intersect_key($s, Catalogue::blocs()[$b]['champs'] ?? [])); }
                elseif ($t === 'heading') { $n = in_array($s['header_size'] ?? 'h2', ['h1', 'h2', 'h3', 'h4'], true) ? ($s['header_size'] ?? 'h2') : 'p'; $o .= "<$n>" . wp_kses_post((string) ($s['title'] ?? '')) . "</$n>"; }
                elseif ($t === 'text-editor') { $o .= '<div class="texte">' . wp_kses_post((string) ($s['editor'] ?? '')) . '</div>'; }
                elseif ($t === 'button') { $o .= '<p><a class="btn btn-action" href="' . esc_url((string) ($s['link']['url'] ?? '')) . '">' . esc_html((string) ($s['text'] ?? '')) . '</a></p>'; }
                $o .= $lire((array) ($x['elements'] ?? []));
            } return $o;
        };
        return '<div class="conteneur page-simple pmew-secours">' . $lire($d) . '</div>';
    }

    // --- Briques -----------------------------------------------------------
    private static function e(mixed $v): string { return esc_html((string) $v); }
    private static function ic(string $n, string $c = ''): string { [$b, $p] = self::ICONES[$n]; return '<svg' . ($c ? " class=\"$c\"" : '') . " viewBox=\"$b\" aria-hidden=\"true\" focusable=\"false\">$p</svg>"; }
    static function oui(array $s, string $k): bool { return ($s[$k] ?? '') === 'yes'; }
    static function avis(string $t, string $genre = 'info'): string { return '<p class="pme-avis pme-avis-' . $genre . '" role="' . ($genre === 'erreur' ? 'alert' : 'status') . '">' . self::e($t) . '</p>'; }
    /** Adresse choisie par la mise en page : page du site ou https seulement. */
    private static function adresse(string $u): string { $u = trim($u); if ($u === '') { return ''; } return preg_match('#^/(?!/)#', $u) ? PME_URL_PUBLIC . $u : (str_starts_with($u, 'https://') ? $u : ''); }
    static function initiales(string $n): string { $m = array_values(array_filter(preg_split('/[\s-]+/u', $n) ?: [], static fn($x) => !in_array(mb_strtolower($x), ['les', 'des', 'de', 'la', 'le', 'du', 'et'], true))); return mb_strtoupper(mb_substr($m[0] ?? $n, 0, 1) . mb_substr($m[1] ?? '', 0, 1)); }
    static function siren(string $s): string { return implode("\u{202f}", str_split($s, 3)); }
    private static function jour(?string $iso): string { return $iso ? wp_date('d/m/Y', (int) strtotime($iso)) : ''; }
    static function sceau(string $t = 'Entreprise vérifiée'): string { return '<span class="pme-badge">' . self::ic('sceau', 'sceau') . '<span class="sr">' . self::e($t) . '</span></span>'; }

    /** Filtres lus dans l'adresse. Une valeur inconnue est ignorée et signalée, jamais transmise. */
    static function criteres(): array {
        static $c = null; if ($c !== null) { return $c; } $c = ['d' => Saisie::lire([], Entreprises::RECHERCHE), 'page' => 1, 'ignore' => false]; if (self::$editeur) { return $c; }
        $g = array_map(static fn($v) => is_string($v) ? wp_unslash($v) : '', $_GET);
        foreach (Entreprises::RECHERCHE as $k => $r) { if (($g[$k] ?? '') === '') { continue; } try { $c['d'][$k] = Saisie::lire([$k => $g[$k]], [$k => $r])[$k]; } catch (Refus) { $c['ignore'] = true; } }
        $ou = mb_substr(sanitize_text_field($g['ou'] ?? ''), 0, 60); if ($ou !== '') { if (preg_match('/^\d{2,3}$/D', $ou)) { $c['d']['departement'] = $ou; } else { $c['d']['q'] = trim(mb_substr($c['d']['q'] . ' ' . $ou, 0, 80)); } }
        $c['page'] = max(1, min(100000, (int) ($g['pg'] ?? 1))); return $c;
    }
    private static function lienPage(int $n): string { $d = array_filter(self::criteres()['d'], static fn($v) => $v !== '' && $v !== 0 && $v !== 'nom'); return esc_url(Site::url('annuaire') . ($d || $n > 1 ? '?' . http_build_query($d + ($n > 1 ? ['pg' => $n] : [])) : '') . '#resultats'); }
    /** Fiche demandée : numéro fixe, puis adresse. Dans l'éditeur, première fiche publique, en lecture seule. */
    private static function fiche(array $s): ?array {
        if ((int) ($s['fiche_id'] ?? 0)) { return Entreprises::fiche((int) $s['fiche_id']); } if ($f = Site::ficheCourante()) { return $f; }
        if (self::$editeur && ($l = Entreprises::chercher(Saisie::lire([], Entreprises::RECHERCHE), 1, 1)['elements'])) { return Entreprises::fiche($l[0]['id']); } return null;
    }
    private static function champ(string $id, string $label, string $type, string $ac, array $o = []): string {
        $i = '<input class="saisie" id="' . $id . '" name="' . ($o['nom'] ?? str_replace('pme-', '', $id)) . '" type="' . $type . '" autocomplete="' . $ac . '"' . (empty($o['libre']) ? ' required' : '') . ' maxlength="' . ($o['max'] ?? 100) . '"' . (isset($o['min']) ? ' minlength="' . $o['min'] . '"' : '') . (isset($o['aide']) ? ' aria-describedby="' . $id . '-a"' : '') . '>';
        return '<div class="champ"><label for="' . $id . '">' . self::e($label) . '</label>' . ($type === 'password' ? '<div class="pme-secret">' . $i . '<button type="button" class="pme-voir" data-pme-voir="' . $id . '" aria-pressed="false">Afficher</button></div>' : $i) . (isset($o['aide']) ? '<p class="aide" id="' . $id . '-a">' . self::e($o['aide']) . '</p>' : '') . '</div>';
    }
    static function formulaire(string $genre, string $dedans, string $bouton, array $data = [], string $plus = ''): string {
        $d = ''; foreach ($data as $k => $v) { $d .= ' data-' . $k . '="' . esc_attr((string) $v) . '"'; }
        return '<form class="pme-form" data-pme="' . $genre . '"' . $d . ' method="post" novalidate>' . $dedans . '<p class="pme-avis pme-avis-erreur" role="alert" hidden></p>' . ($plus === '' ? '' : '<div class="gve-actions">') . '<button class="btn btn-action" type="submit"' . (self::$editeur ? ' disabled' : '') . '>' . self::e($bouton) . '</button>' . ($plus === '' ? '' : $plus . '</div>') . '<noscript><p class="pme-avis pme-avis-erreur">Activez JavaScript pour envoyer ce formulaire.</p></noscript></form>';
    }

    // --- Annuaire ----------------------------------------------------------
    private static function recherche(array $s): string {
        return '<form class="pme-cherche" role="search" method="get" action="' . esc_url(Site::url('annuaire')) . '"><div><label for="pme-r-q">' . self::e($s['label_quoi']) . '</label><input id="pme-r-q" name="q" maxlength="80" placeholder="' . esc_attr($s['exemple_quoi']) . '"></div>'
            . (self::oui($s, 'ou') ? '<div><label for="pme-r-ou">' . self::e($s['label_ou']) . '</label><input id="pme-r-ou" name="ou" maxlength="60" placeholder="' . esc_attr($s['exemple_ou']) . '"></div>' : '') . '<button class="btn btn-clair" type="submit">' . self::ic('loupe') . self::e($s['bouton']) . '</button></form>';
    }
    private static function annuaireFiltres(array $s): string {
        ['d' => $d, 'ignore' => $ignore] = self::criteres();
        $sel = static function (string $n, string $l, string $tous, array $o) use ($d): string { $h = '<div class="ga-select"><label for="pme-f-' . $n . '">' . self::e($l) . '</label><select class="saisie" id="pme-f-' . $n . '" name="' . $n . '"><option value="">' . self::e($tous) . '</option>'; foreach ($o as $k => $t) { $h .= '<option value="' . esc_attr((string) $k) . '"' . selected((string) $d[$n], (string) $k, false) . '>' . self::e($t) . '</option>'; } return $h . '</select></div>'; };
        $actifs = count(array_filter([$d['secteur'], $d['region'], $d['taille'], $d['verifiees'], $d['departement']]));
        return '<form class="ga-filtres' . (self::oui($s, 'collant') ? ' ga-collant' : '') . '" id="pme-filtres" method="get" action="' . esc_url(Site::url('annuaire')) . '#resultats" role="search" aria-label="Filtrer l\'annuaire"><div class="ga-filtres-grille">'
            . '<div class="ga-cherche">' . self::ic('loupe') . '<label class="sr" for="pme-f-q">' . self::e($s['exemple']) . '</label><input class="saisie" type="search" id="pme-f-q" name="q" maxlength="80" placeholder="' . esc_attr($s['exemple']) . '" value="' . esc_attr($d['q']) . '"></div>'
            . '<button class="btn btn-contour ga-ouvrir" type="button" data-pme-filtres aria-expanded="false" aria-controls="pme-f-plus">' . self::ic('reglages') . '<span>Filtrer' . ($actifs ? " ($actifs)" : '') . '</span></button><div class="ga-plus" id="pme-f-plus">'
            . (self::oui($s, 'metier') ? $sel('secteur', 'Métier', 'Tous les métiers', array_column(\PME\Liste::secteurs(), 'nom', 'id')) : '') . (self::oui($s, 'region') ? $sel('region', 'Région', 'Toute la France', array_map(static fn($r) => $r[0], Entreprises::REGIONS)) : '') . (self::oui($s, 'taille') ? $sel('taille', 'Taille', 'Toutes tailles', Entreprises::TAILLES) : '')
            . (self::oui($s, 'verifiees') ? '<label class="ga-bascule"><input type="checkbox" name="verifiees" value="1"' . checked((bool) $d['verifiees'], true, false) . '><span>' . self::ic('sceau', 'sceau') . 'Vérifiées uniquement</span></label>' : '')
            . ($d['departement'] !== '' ? '<input type="hidden" name="departement" value="' . esc_attr($d['departement']) . '">' : '') . '</div><button class="btn btn-action ga-valider" type="submit">Rechercher</button>' . ($actifs || $d['q'] !== '' ? '<a class="btn btn-contour" href="' . esc_url(Site::url('annuaire')) . '">Tout effacer</a>' : '') . '</div>'
            . ($ignore ? self::avis("Un filtre n'a pas été reconnu : il a été ignoré.") : '') . '</form>';
    }
    private static function annuaireListe(array $s): string {
        ['d' => $d, 'page' => $page] = self::criteres(); $r = Entreprises::chercher($d, $page, max(1, min(50, (int) $s['par_page']))); $n = $r['total'];
        $h = '<div class="ga-liste-tete" id="resultats"><h2 role="status"><span class="mono">' . number_format_i18n($n) . '</span> ' . ($n > 1 ? 'résultats' : 'résultat') . '</h2>';
        if (self::oui($s, 'tri_visible') && $n > 1) { $h .= '<label class="ga-tri"><span>Trier par</span><select class="saisie" name="tri" form="pme-filtres">'; foreach (Entreprises::TRIS as $k => $t) { $h .= '<option value="' . $k . '"' . selected($d['tri'], $k, false) . '>' . self::e($t) . '</option>'; } $h .= '</select></label>'; }
        $h .= '</div>'; if (!$n) { return $h . '<div class="ga-vide"><h3>' . self::e($s['vide_titre']) . '</h3><p>' . self::e($s['vide_texte']) . '</p><a class="btn btn-contour btn-petit" href="' . esc_url(Site::url('annuaire')) . '">Voir toutes les entreprises</a></div>'; }
        $h .= '<ol class="ga-resultats">';
        foreach ($r['elements'] as $f) {
            $h .= '<li class="ga-res" id="fiche-' . $f['id'] . '"><article><span class="ga-logo' . ($f['id'] % 2 ? '' : ' ga-logo-a') . '" aria-hidden="true">' . self::e(self::initiales($f['nom'])) . '</span><div class="ga-res-corps"><h3><a href="' . esc_url(Site::lienFiche($f)) . '">' . self::e($f['nom']) . '</a> ' . ($f['verifiee'] ? self::sceau() : '<span class="ga-inscrite">' . self::e($s['non_verifiee']) . '</span>') . '</h3>'
                . (($a = $f['activite'] ?: $f['secteur']) ? '<p class="ga-res-act">' . self::e($a) . '</p>' : '');
            if (self::oui($s, 'meta')) { $h .= '<p class="ga-res-meta">' . ($f['ville'] ? '<span>' . self::ic('lieu') . self::e($f['ville']) . ($f['code_postal'] ? ' (' . self::e(substr($f['code_postal'], 0, 2)) . ')' : '') . '</span>' : '') . ($f['effectif'] ? '<span>' . self::e($f['effectif']) . '</span>' : '') . ($f['creation'] ? '<span class="mono">depuis ' . self::e(substr($f['creation'], 0, 4)) . '</span>' : '') . '</p>'; }
            if (self::oui($s, 'services') && $f['services']) { $h .= '<ul class="ga-services" aria-label="Services">'; foreach (array_slice($f['services'], 0, 4) as $x) { $h .= '<li>' . self::e($x) . '</li>'; } $h .= '</ul>'; }
            $h .= '</div><span class="ga-res-actions" aria-hidden="true"><span class="btn btn-contour btn-petit">' . self::e($s['bouton']) . '</span></span></article></li>';
        }
        $h .= '</ol>'; if ($r['pages'] > 1) {
            $h .= '<nav class="ga-pages" aria-label="Pages de résultats">'; $av = 0;
            foreach (array_unique([1, $r['page'] - 1, $r['page'], $r['page'] + 1, $r['pages']]) as $p) { if ($p < 1 || $p > $r['pages']) { continue; } if ($av && $p > $av + 1) { $h .= '<span aria-hidden="true">…</span>'; } $h .= $p === $r['page'] ? '<span class="ga-page-cour" aria-current="page"><span class="sr">Page </span>' . $p . '</span>' : '<a href="' . self::lienPage($p) . '"><span class="sr">Page </span>' . $p . '</a>'; $av = $p; }
            $h .= ($r['page'] < $r['pages'] ? '<a class="btn btn-contour btn-petit" href="' . self::lienPage($r['page'] + 1) . '" rel="next">Page suivante ' . self::ic('fleche') . '</a>' : '') . '</nav>';
        } return $h;
    }
    private static function annuaireCarte(array $s): string {
        $r = Entreprises::chercher(['tri' => 'nom'] + self::criteres()['d'], 1, 500); $pts = ''; $vus = []; $hors = 0;
        foreach ($r['elements'] as $f) {
            if ($f['latitude'] === null || $f['longitude'] === null) { $hors++; continue; } $x = 251 + ($f['longitude'] + 1.5536) * 68.8; $y = 57 + (50.633 - $f['latitude']) * 100; if ($x < 0 || $x > 1020 || $y < 0 || $y > 1000) { $hors++; continue; }
            $k = round($x / 16) . '|' . round($y / 16); $i = $vus[$k] = ($vus[$k] ?? -1) + 1; if ($i) { $x += 24 * cos($i * 1.3); $y += 24 * sin($i * 1.3); } // Deux entreprises d'une même ville restent distinctes.
            $pts .= '<a class="ga-pin' . ($f['verifiee'] ? ' ga-pin-v' : '') . '" href="' . esc_url(Site::lienFiche($f)) . '" data-fiche="' . $f['id'] . '" aria-label="' . esc_attr($f['nom'] . ', ' . $f['ville'] . ($f['verifiee'] ? ', vérifiée' : '')) . '" transform="translate(' . round($x) . ' ' . round($y) . ')"><title>' . self::e($f['nom']) . '</title><circle class="ga-halo" r="26"/><circle class="ga-point" r="11"/></a>';
        }
        static $fond = null; $fond ??= (string) file_get_contents(dirname(__DIR__) . '/assets/france.svg.txt');
        return '<section class="ga-carte' . (self::oui($s, 'collant') ? ' ga-collant' : '') . '" aria-labelledby="pme-carte-t"><div class="ga-carte-tete"><h2 id="pme-carte-t">' . self::e($s['titre']) . '</h2>' . (self::oui($s, 'legende') ? '<ul class="ga-legende"><li><span class="ga-l-v"></span>Vérifiée</li><li><span class="ga-l-i"></span>Non vérifiée</li></ul>' : '')
            . '</div><svg class="ga-carte-svg" viewBox="0 0 1020 1000" role="group" aria-label="Carte de France des résultats">' . $fond . $pts . '</svg><p class="ga-carte-note">' . ($pts === '' ? 'Aucun résultat à placer sur la carte.' : 'Touchez un point pour retrouver l\'entreprise.') . ($hors ? ' ' . $hors . ' sans position connue.' : '') . '</p></section>';
    }

    // --- Fiche -------------------------------------------------------------
    private static function ficheIdentite(array $s): string {
        $f = self::fiche($s); if (!$f) { return ''; } $img = is_array($s['image']) ? (string) ($s['image']['url'] ?? '') : '';
        $meta = array_filter([$f['activite'] ?: $f['secteur'], $f['ville'] ? '@' . $f['ville'] : '', self::oui($s, 'siren') ? '#SIREN ' . self::siren($f['siren']) : '', $f['forme'] . ($f['creation'] ? ($f['forme'] ? ', ' : '') . 'depuis ' . substr($f['creation'], 0, 4) : '')]);
        $h = '<div class="ge-banniere' . ($img ? '' : ' ge-banniere-unie') . '">' . ($img ? '<img src="' . esc_url($img) . '" alt="">' : '') . (self::oui($s, 'ariane') ? '<nav class="ge-ariane" aria-label="Fil d\'Ariane"><a href="' . esc_url(Site::url('annuaire')) . '">Annuaire</a><span aria-hidden="true">/</span><span aria-current="page">' . self::e($f['nom']) . '</span></nav>' : '') . '</div>'
            . '<div class="ge-identite"><span class="ge-logo" aria-hidden="true">' . self::e(self::initiales($f['nom'])) . '</span><div class="ge-identite-texte"><h1 class="titre ge-nom">' . self::e($f['nom']) . ($f['verifiee'] ? ' ' . self::sceau($s['texte_verifiee']) : '') . '</h1><p class="ge-meta">';
        foreach ($meta as $m) { $h .= '<span' . ($m[0] === '@' ? ' class="ge-lieu">' . self::ic('lieu') . self::e(substr($m, 1)) : ($m[0] === '#' ? ' class="mono">' . self::e(substr($m, 1)) : '>' . self::e($m))) . '</span>'; }
        return $h . '</p><p class="ge-signes">' . ($f['verifiee'] ? '<span class="puce" data-badge="verifie">' . self::e($s['texte_verifiee']) . ' le ' . self::e(self::jour($f['verifiee_le'])) . '</span>' : '<span class="ga-inscrite" data-badge="aucun">' . self::e($s['texte_non']) . '</span>') . (PME_ENV !== 'production' ? '<span class="fictif">Entreprise fictive</span>' : '') . '</p></div></div>';
    }
    private static function ficheDetails(array $s): string {
        $f = self::fiche($s); if (!$f) { return ''; } $h = '';
        if (self::oui($s, 'presentation')) { $h .= '<section class="ge-texte" aria-label="Présentation">' . ($f['presentation'] !== '' ? wpautop(esc_html($f['presentation'])) : '<p class="muet">' . self::e($s['sans_presentation']) . '</p>') . '</section>'; }
        if (self::oui($s, 'services') && $f['services']) { $h .= '<section><h2 class="pme-h2">Services</h2><ul class="ga-services">'; foreach ($f['services'] as $x) { $h .= '<li>' . self::e($x) . '</li>'; } $h .= '</ul></section>'; }
        $liens = array_filter([$f['site'], ...$f['reseaux']], static fn($u) => preg_match('#^https?://#', (string) $u)); if ($liens) { $h .= '<section><h2 class="pme-h2">Sur le web</h2><ul class="ge-liens">'; foreach ($liens as $u) { $h .= '<li><a class="lien" href="' . esc_url($u) . '" target="_blank" rel="noopener noreferrer nofollow">' . self::e(preg_replace('#^www\.#', '', (string) wp_parse_url($u, PHP_URL_HOST))) . '<span class="sr"> (nouvel onglet)</span></a></li>'; } $h .= '</ul></section>'; }
        if (self::oui($s, 'registre')) {
            $h .= '<section class="ge-registre"><h2>' . ($f['verifiee'] ? self::ic('sceau', 'sceau') . 'Identité vérifiée' : 'Données du registre') . '</h2><dl>';
            foreach (['Dénomination' => $f['nom'], 'Forme juridique' => $f['forme'], 'SIREN' => self::siren($f['siren']), 'Création' => self::jour($f['creation']), 'Effectif' => $f['effectif'], 'Activité' => trim($f['activite'] . ($f['naf'] ? ' (' . $f['naf'] . ')' : '')), 'Siège' => trim($f['adresse'] . ', ' . $f['code_postal'] . ' ' . $f['ville'], ', ')] as $k => $v) { if ($v !== '') { $h .= '<div><dt>' . $k . '</dt><dd' . (in_array($k, ['SIREN', 'Création'], true) ? ' class="mono"' : '') . '>' . self::e($v) . '</dd></div>'; } }
            $h .= '</dl>' . ($f['source'] ? '<p class="fictif">Source : ' . self::e($f['source']['nom']) . ', reçue le ' . self::e(self::jour($f['source']['mise_a_jour'])) . '.' . (Sources::disponible() ? '' : ' La source ne répond pas pour le moment : ces données sont les dernières reçues.') . (Sources::mode() === 'fictive' ? ' Données fictives.' : '') . '</p>' : '') . '</section>';
        }
        if (self::oui($s, 'etablissements') && count($f['etablissements'] ?? []) > 1) { $h .= '<section><h2 class="pme-h2">Établissements</h2><ul class="ge-etabs">'; foreach ($f['etablissements'] as $b) { $h .= '<li><strong>' . self::e($b['nom'] ?: $f['nom']) . '</strong>' . ($b['siege'] ? '<span class="ga-inscrite">Siège</span>' : '') . '<span class="muet">' . self::e($b['adresse'] . ', ' . $b['code_postal'] . ' ' . $b['ville']) . '</span><span class="mono">SIRET ' . self::e(self::siren(substr($b['siret'], 0, 9)) . "\u{202f}" . substr($b['siret'], 9)) . '</span></li>'; } $h .= '</ul></section>'; }
        return $h;
    }
    private static function ficheActions(array $s): string {
        $f = self::fiche($s); if (!$f) { return ''; } $v = Site::visiteur(); $id = $f['id']; $etat = self::$editeur ? 'libre' : Site::revendication($id); $h = '';
        $mienne = $v['entreprise'] && (int) $v['entreprise']['id'] === $id; $demande = $v['demande'] && (int) $v['demande']['entreprise_id'] === $id;
        if ($mienne || $demande) { $h .= '<h2>' . ($mienne ? 'Votre entreprise' : 'Votre demande est en cours') . '</h2><p>' . ($mienne ? 'Vous êtes rattaché à cette fiche.' : ($v['demande']['revendication'] ? "L'équipe examine votre justificatif." : 'Votre demande pour rejoindre cette entreprise attend une réponse.')) . '</p><a class="btn btn-clair" href="' . esc_url(Site::url($mienne || $v['demande']['revendication'] ? 'dossier' : 'mon-entreprise')) . '">' . ($mienne || $v['demande']['revendication'] ? 'Voir mon dossier' : 'Voir ma demande') . '</a>'; }
        elseif ($etat === 'libre' && !$v['entreprise'] && !$v['demande']) { $lien = Site::url('revendiquer') . '?fiche=' . $id; $h .= '<h2>' . self::e($s['titre']) . '</h2><p>' . self::e($s['texte']) . '</p><a class="btn btn-action" href="' . esc_url($v['connecte'] || self::$editeur ? $lien : Site::url('connexion') . '?retour=' . rawurlencode('/revendiquer/?fiche=' . $id)) . '">' . self::e($s['bouton']) . '</a>' . ($v['connecte'] ? '' : '<p class="ge-note">Un compte gratuit est demandé.</p>'); }
        elseif ($etat === 'revendiquee' && $v['actif'] && !$v['entreprise'] && !$v['demande']) { $h .= '<h2>Vous travaillez ici ?</h2><p>Cette fiche est déjà gérée. Demandez à rejoindre l\'entreprise.</p><a class="btn btn-clair" href="' . esc_url(Site::url('mon-entreprise') . '?q=' . rawurlencode($f['siren']) . '#pme-trouvees') . '">Demander à rejoindre</a>'; }
        elseif ($etat === 'en_cours') { $h .= '<h2>Fiche en cours de vérification</h2><p>Une demande est déjà examinée pour cette entreprise.</p>'; }
        elseif ($etat === 'suspendue') { $h .= '<h2>Revendication suspendue</h2><p>La source officielle ne répond pas pour le moment. Réessayez plus tard.</p>'; }
        $c = Site::contact($id); $b = '';
        foreach (['message' => 'Envoyer un message', 'devis' => 'Demander un devis'] as $k => $t) { $u = self::adresse((string) $s["page_$k"]); if ($u !== '' && ($c[$k] || $c['motif'] === 'connexion')) { $b .= '<a class="btn ' . ($k === 'devis' ? 'btn-action' : 'btn-fantome') . '" href="' . esc_url($c[$k] ? add_query_arg('entreprise', $id, $u) : Site::url('connexion') . '?retour=' . rawurlencode((string) wp_parse_url($u, PHP_URL_PATH) . "?entreprise=$id")) . '">' . $t . '</a>'; } }
        if ($c['motif'] === 'sans_destinataire') { $b .= '<p class="ge-note">Aucun compte vérifié ne gère cette fiche : elle ne peut pas encore recevoir de message ni de demande de devis.</p>'; }
        $o = $h || $b ? '<section class="ge-actions" aria-label="Actions">' . $h . $b . '</section>' : '';
        if (self::oui($s, 'garantie')) { $o .= '<section class="ge-garantie"><h2>' . self::ic('sceau', 'sceau') . 'Ce que garantit le badge</h2><ul><li>L\'entreprise existe et elle est active.</li><li>La personne qui gère la fiche a le droit de la représenter.</li></ul><p>Il ne juge pas la qualité des travaux et ne s\'achète pas.</p></section>'; } return $o;
    }

    // --- Revendication et dossier ------------------------------------------
    private static function revendication(array $s): string {
        $f = null; $id = isset($_GET['fiche']) && is_string($_GET['fiche']) && ctype_digit($_GET['fiche']) ? (int) $_GET['fiche'] : 0;
        if (self::$editeur) { $f = self::fiche([]); } elseif ($id) { try { $f = Entreprises::fiche($id); } catch (Refus) {} }
        $h = '<h1 class="titre">' . self::e($s['titre']) . '</h1>'; $vers = static fn(string $t, string $u, string $b) => $h . '<p>' . self::e($t) . '</p><p><a class="btn btn-action" href="' . esc_url($u) . '">' . self::e($b) . '</a></p>';
        if (!$f) { return $vers("Choisissez d'abord votre entreprise dans l'annuaire, puis ouvrez sa fiche.", Site::url('annuaire'), "Ouvrir l'annuaire"); }
        $v = Site::visiteur();
        if (!self::$editeur) {
            if (!$v['connecte']) { return $vers('Connectez-vous pour revendiquer la fiche de ' . $f['nom'] . '.', Site::url('connexion') . '?retour=' . rawurlencode('/revendiquer/?fiche=' . $f['id']), 'Se connecter'); }
            if (!$v['actif']) { return $h . self::avis('Votre compte ne permet pas cette action pour le moment.', 'erreur'); }
            if ($v['entreprise'] || $v['demande']) { return $vers('Votre compte est déjà rattaché à une entreprise, ou une demande est en cours.', Site::url('mon-entreprise'), 'Ouvrir Mon entreprise'); }
            $e = Site::revendication($f['id']); if ($e !== 'libre') { return $h . self::avis(['revendiquee' => 'Cette fiche est déjà gérée par un autre compte.', 'en_cours' => 'Une demande est déjà en cours pour cette entreprise.', 'suspendue' => 'La source officielle ne répond pas pour le moment. Réessayez plus tard.'][$e], 'erreur') . '<p><a class="lien" href="' . esc_url(Site::lienFiche($f)) . '">Retour à la fiche</a></p>'; }
        }
        $d = self::rappel($f['nom'], $f['siren'], trim($f['code_postal'] . ' ' . $f['ville']))
            . self::preuve($s['aide']);
        return $h . self::formulaire('revendiquer', $d, $s['bouton'], ['fiche' => $f['id'], 'succes' => $s['succes'], 'suite' => (string) wp_parse_url(Site::url('dossier'), PHP_URL_PATH)]);
    }
    /** Méthode et pièces : mêmes règles pour une fiche revendiquée et pour une entreprise ajoutée. */
    private static function preuve(string $aide): string {
        return '<fieldset class="pme-choix"><legend>Comment prouvez-vous votre droit d\'agir ?</legend><label><input type="radio" name="methode" value="A" checked><span><strong>Je suis dirigeant inscrit au registre</strong><small>Pièce d\'identité, comparée au registre.</small></span></label><label><input type="radio" name="methode" value="B"><span><strong>J\'ai une délégation signée</strong><small>Document signé par un dirigeant inscrit, avec sa pièce d\'identité.</small></span></label></fieldset>'
            . self::pieces('Justificatif') . '<p class="pme-prive">' . self::ic('cadenas') . '<span>' . self::e($aide) . '</span></p>';
    }
    private static function pieces(string $l): string { static $n = 0; $i = 'pme-pieces-' . ++$n; return '<div class="champ"><label for="' . $i . '">' . self::e($l) . '</label><input class="saisie pme-fichier" id="' . $i . '" name="pieces" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple required aria-describedby="' . $i . '-a"><p class="aide" id="' . $i . '-a">PDF, JPG ou PNG. 8 Mo par fichier, 4 fichiers au plus.</p></div>'; }

    private static function rappel(string $nom, string $siren, string $ville, string $plus = ''): string { return '<div class="pme-rappel"><span class="ga-logo" aria-hidden="true">' . self::e(self::initiales($nom)) . '</span><div><strong>' . self::e($nom) . '</strong><span class="mono">SIREN ' . self::e(self::siren($siren)) . '</span>' . ($ville !== '' ? '<span class="muet">' . self::e($ville) . '</span>' : '') . $plus . '</div></div>'; }
    /** Rattacher son compte : chercher, puis revendiquer, rejoindre ou ajouter. Le serveur recontrôle chaque droit. */
    private static function rattachement(array $s): string {
        $v = Site::visiteur(); $ici = (string) wp_parse_url(Site::url('mon-entreprise'), PHP_URL_PATH); $dossier = esc_url(Site::url('dossier'));
        $h = (isset($_GET['etape']) && !self::$editeur ? self::etapes(3) : '') . '<h1 class="titre">' . self::e($s['titre']) . '</h1>';
        if (!self::$editeur) {
            if (!$v['connecte']) { return $h . '<p>Connectez-vous pour rattacher votre compte à votre entreprise.</p><p><a class="btn btn-action" href="' . esc_url(Site::url('connexion') . '?retour=' . rawurlencode($ici)) . '">Se connecter</a></p>'; }
            if (!$v['actif']) { return $h . self::avis('Votre compte ne permet pas cette action pour le moment.', 'erreur'); }
            if ($e = Site::monEntreprise()) { return $h . self::maFiche($e, $s, $dossier); }
            if ($d = $v['demande']) {
                $h .= $d['publiee'] ? self::rappel($d['nom'], $d['siren'], '') : '<p>Entreprise : <span class="mono">SIREN ' . self::e(self::siren($d['siren'])) . '</span></p>'; // Fiche non publiée : son nom n'est pas dévoilé.
                if ($d['revendication']) { return $h . '<p>Votre justificatif est en cours d\'examen.</p><p><a class="btn btn-action" href="' . $dossier . '">Voir mon dossier</a></p>'; }
                return $h . '<p>Votre demande pour rejoindre cette entreprise est envoyée. Vous serez prévenu par e-mail de la réponse.</p>' . self::formulaire('renoncer', '', 'Annuler ma demande', ['suite' => $ici]);
            }
        }
        $q = self::$editeur ? 'Atelier' : trim(mb_substr(sanitize_text_field(is_string($_GET['q'] ?? null) ? wp_unslash($_GET['q']) : ''), 0, 80));
        $h .= '<p class="muet">' . self::e($s['texte']) . '</p><form class="pme-trouver" method="get" action="' . esc_url($ici) . '#pme-trouvees" role="search">' . (isset($_GET['etape']) ? '<input type="hidden" name="etape" value="3">' : '') . '<div class="champ"><label for="pme-ent-q">' . self::e($s['label']) . '</label><input class="saisie" id="pme-ent-q" name="q" type="search" maxlength="80" required value="' . esc_attr($q) . '"></div><button class="btn btn-action" type="submit"' . (self::$editeur ? ' disabled' : '') . '>' . self::ic('loupe') . self::e($s['bouton']) . '</button></form>';
        $r = null; if (self::$editeur) { $r = ['total' => 1, 'elements' => [['id' => 0, 'nom' => 'Atelier Exemple', 'siren' => '000000000', 'code_postal' => '69007', 'ville' => 'Lyon', 'etat' => 'libre']]]; } elseif ($q !== '') { $r = Site::trouver($q); }
        if ($r) {
            $h .= '<section id="pme-trouvees" aria-label="Résultats"><h2 class="pme-h2">' . ($r['total'] ? $r['total'] . ($r['total'] > 1 ? ' entreprises trouvées' : ' entreprise trouvée') : 'Aucune entreprise trouvée') . '</h2>';
            if (!$r['total']) { $h .= '<p>Vérifiez le numéro ou essayez avec le nom.</p>'; } else {
                $h .= '<ul class="pme-ents">';
                foreach ($r['elements'] as $f) {
                    $h .= '<li>' . self::rappel($f['nom'], $f['siren'], trim($f['code_postal'] . ' ' . $f['ville'])) . match ($f['etat']) {
                        'libre' => '<a class="btn btn-action btn-petit" href="' . esc_url(Site::url('revendiquer') . '?fiche=' . (int) $f['id']) . '">C\'est mon entreprise<span class="sr"> : ' . self::e($f['nom']) . '</span></a>',
                        'revendiquee' => self::formulaire('rejoindre', '<p class="muet">Déjà gérée par un autre compte.</p>', 'Demander à rejoindre', ['siren' => $f['siren'], 'suite' => $ici]),
                        'en_cours' => '<p class="muet">Une demande est déjà examinée pour cette entreprise.</p>', default => '<p class="muet">La source officielle ne répond pas. Réessayez plus tard.</p>' } . '</li>';
                }
                $h .= '</ul>' . ($r['total'] > count($r['elements']) ? '<p class="muet">Précisez le nom ou saisissez le SIREN pour réduire la liste.</p>' : '');
            }
            $h .= '</section>';
        }
        if (self::oui($s, 'creation') && $r) {
            $o = '<option value="">Non précisé</option>'; foreach (Site::secteurs() as $i => $n) { $o .= '<option value="' . (int) $i . '">' . self::e($n) . '</option>'; }
            $h .= '<details class="pme-ajout"' . ($r['total'] ? '' : ' open') . '><summary>Mon entreprise n\'apparaît pas</summary><p class="muet">' . self::e($s['texte_creation']) . '</p>'
                . self::formulaire('ajouter', self::champ('pme-siren', 'SIREN', 'text', 'off', ['max' => 11, 'aide' => '9 chiffres. Il figure sur vos factures.']) . self::champ('pme-raison', "Nom de l'entreprise", 'text', 'organization', ['nom' => 'nom', 'max' => 190]) . self::champ('pme-forme', 'Forme juridique (facultatif)', 'text', 'off', ['max' => 60, 'libre' => 1]) . '<div class="pme-duo">' . self::champ('pme-cp', 'Code postal (facultatif)', 'text', 'postal-code', ['nom' => 'code_postal', 'max' => 5, 'libre' => 1]) . self::champ('pme-ville', 'Ville (facultatif)', 'text', 'address-level2', ['max' => 120, 'libre' => 1]) . '</div><div class="champ"><label for="pme-secteur">Métier (facultatif)</label><select class="saisie" id="pme-secteur" name="secteur_id">' . $o . '</select></div>', 'Ajouter mon entreprise', ['suite' => $ici]) . '</details>';
        }
        return $h;
    }
    private static function maFiche(array $e, array $s, string $dossier): string {
        $etat = $e['badge'] ? '<span class="etat">Entreprise vérifiée</span>' : '<span class="etat etat-attente">Non vérifiée</span>';
        $h = self::rappel($e['nom'], $e['siren'], $e['ville'], $etat) . '<p>' . ($e['role'] === 'proprietaire' ? 'Vous administrez cette entreprise.' : 'Votre compte est rattaché à cette entreprise.') . '</p>';
        if (!$e['active']) { return $h . self::avis("Cette fiche n'est plus publiée. Vous ne pouvez pas déposer de justificatif pour le moment.", 'erreur'); }
        $liens = ($e['publiee'] ? '<a class="btn btn-contour" href="' . esc_url(Site::lienFiche($e)) . '">Voir la fiche</a>' : '') . '<a class="btn btn-contour" href="' . $dossier . '">Voir mon dossier</a>';
        if ($e['badge']) { return $h . '<p class="gve-actions">' . $liens . '</p>'; }
        if ($e['dossier']) { return $h . '<p>' . ($e['dossier'] === 'le_mien' ? "Votre justificatif est en cours d'examen." : 'Un collègue a déjà déposé un justificatif, en cours d\'examen.') . '</p><p class="gve-actions">' . $liens . '</p>'; }
        return $h . '<h2 class="pme-h2">Faire vérifier l\'entreprise</h2><p class="muet">Déposez un justificatif pour obtenir le badge bleu, publier et recevoir des demandes.</p>' . self::formulaire('verifier', self::preuve($s['aide']), 'Envoyer mon justificatif', ['suite' => (string) wp_parse_url(Site::url('dossier'), PHP_URL_PATH)]) . '<p class="gve-actions">' . $liens . '</p>';
    }

    private const ETATS = ['deposee' => 'Déposé', 'en_revue' => 'En revue', 'complement' => 'Complément demandé', 'approuvee' => 'Approuvé', 'refusee' => 'Refusé', 'annulee' => 'Annulé'], PIECES = ['quarantaine' => ["Analyse en cours", 'attente'], 'sain' => ['Reçue', ''], 'rejete' => ['Rejetée par le contrôle de sécurité', 'alerte'], 'efface' => ['Supprimée', 'attente']];
    private static function dossier(array $s): string {
        $h = '<h1 class="titre">' . self::e($s['titre']) . '</h1>'; $v = Site::visiteur();
        if (self::$editeur) { $l = [['id' => 0, 'methode' => 'A', 'etat' => 'en_revue', 'message' => '', 'motif' => '', 'cree_le' => Temps::sql(-86400), 'decide_le' => null, 'entreprise_id' => 0, 'nom' => 'Atelier Exemple', 'badge' => 'aucun', 'badge_le' => null, 'badge_fin' => null, 'badge_motif' => '', 'ent_etat' => 'active', 'source_etat' => 'a_jour', 'pieces' => [['id' => 0, 'nom' => 'justificatif-exemple.pdf', 'taille' => 120000, 'etat' => 'sain', 'cree_le' => Temps::sql()]]]]; }
        elseif (!$v['connecte']) { return $h . '<p>Connectez-vous pour suivre votre demande.</p><p><a class="btn btn-action" href="' . esc_url(Site::url('connexion') . '?retour=' . rawurlencode('/mon-dossier/')) . '">Se connecter</a></p>'; }
        else { $l = Site::dossiers(); }
        if (!$l) { return $h . ($v['entreprise'] ? '<p>Votre compte est rattaché à ' . self::e($v['entreprise']['nom']) . '.</p>' : '<p>' . self::e($s['vide']) . '</p>') . '<p><a class="btn btn-action" href="' . esc_url(Site::url('mon-entreprise')) . '">Ouvrir Mon entreprise</a></p>'; }
        $h .= self::unDossier(array_shift($l), true); if ($l && self::oui($s, 'historique')) { $h .= '<section class="gve-bloc"><h2>Anciens dossiers</h2><ul class="gve-anciens">'; foreach ($l as $x) { $h .= '<li><strong>' . self::e($x['nom']) . '</strong><span class="mono">' . self::e(Temps::fr($x['cree_le'], 'd/m/Y')) . '</span><span class="etat">' . self::ETATS[$x['etat']] . '</span>' . ($x['motif'] ? '<span class="muet">' . self::e($x['motif']) . '</span>' : '') . '</li>'; } $h .= '</ul></section>'; } return $h;
    }
    private static function unDossier(array $d, bool $courant): string {
        $f = ['id' => (int) $d['entreprise_id'], 'nom' => $d['nom']]; $publiee = $d['ent_etat'] === 'active' && $d['source_etat'] !== 'retiree'; $badge = $publiee && in_array($d['badge'], ['verifie', 'a_renouveler'], true); $e = $d['etat']; $rang = ['deposee' => 0, 'complement' => 0, 'en_revue' => 1, 'approuvee' => 2][$e] ?? -1;
        $h = '<section class="gve-bloc gve-tete"><div class="gve-id"><span class="gve-logo" aria-hidden="true">' . self::e(self::initiales($d['nom'])) . '</span><div><h2>' . self::e($d['nom']) . '</h2><p class="muet">Dossier ' . (int) $d['id'] . ', déposé le ' . self::e(Temps::fr($d['cree_le'], 'd/m/Y')) . '. ' . self::e(Verifications::METHODES[$d['methode']]) . '.</p></div></div>';
        if ($rang >= 0) { $h .= '<ol class="gve-frise" aria-label="État du dossier">'; foreach (['Déposé', 'En revue', 'Vérifié'] as $i => $t) { $x = $i < $rang || $e === 'approuvee' ? 'fait' : ($i === $rang ? 'actif' : ''); $h .= '<li' . ($x ? " data-etat=\"$x\"" : '') . ($x === 'actif' ? ' aria-current="step"' : '') . '><span class="gve-pt">' . ($x === 'fait' ? self::ic('coche') : '') . '</span><strong>' . $t . '</strong></li>'; } $h .= '</ol>'; }
        $texte = match (true) {
            !$publiee => ['alerte', "La fiche n'est plus publiée.", $d['source_etat'] === 'retiree' ? 'La source officielle a retiré cette entreprise.' : "La fiche a été suspendue par l'équipe."],
            $e === 'approuvee' && $badge => ['', 'Votre entreprise est vérifiée.', 'Badge valable jusqu\'au ' . Temps::fr($d['badge_fin'], 'd/m/Y') . '.'], $e === 'approuvee' => ['alerte', 'Le badge a été retiré.', $d['badge_motif']],
            $e === 'complement' => ['alerte', 'Un complément est demandé.', $d['message']], $e === 'refusee' => ['alerte', 'Votre demande est refusée.', 'Motif : ' . $d['motif'] . '.'], $e === 'annulee' => ['attente', 'Votre demande est annulée.', !empty($d['revendication']) ? 'La fiche est de nouveau libre.' : 'Vous pouvez en déposer une nouvelle.'],
            $e === 'en_revue' => ['attente', 'Votre dossier est examiné.', "Vous serez prévenu par e-mail dès qu'une décision est prise."], default => ['attente', 'Votre dossier attend sa prise en charge.', 'Rien à faire pour le moment.'] };
        $h .= '<div class="gve-etat" data-dossier="' . esc_attr($e) . '"><p class="etat' . ($texte[0] ? ' etat-' . $texte[0] : '') . '"><strong>' . self::e($texte[1]) . '</strong></p>' . ($texte[2] !== '' ? '<p>' . self::e($texte[2]) . '</p>' : '') . '</div>';
        $a = ''; $visible = $publiee && ($badge || $d['source_etat'] === 'a_jour'); $libre = $publiee && Site::revendication($f['id']) === 'libre'; if ($visible && $f['id']) { $a .= '<a class="btn btn-contour btn-petit" href="' . esc_url(Site::lienFiche($f)) . '">Voir la fiche</a>'; } if ($courant && in_array($e, ['refusee', 'annulee'], true) && empty($d['revendication'])) { $a .= '<a class="btn btn-action btn-petit" href="' . esc_url(Site::url('mon-entreprise')) . '">Déposer un nouveau justificatif</a>'; } elseif (in_array($e, ['refusee', 'annulee'], true) && $libre) { $a .= '<a class="btn btn-action btn-petit" href="' . esc_url(Site::url('revendiquer') . '?fiche=' . $f['id']) . '">Refaire une demande</a>'; }
        if (in_array($e, ['deposee', 'complement'], true)) { $a .= '<button class="btn btn-contour btn-petit" type="button" data-pme-annuler="' . (int) $d['id'] . '">Annuler ma demande</button>'; } $h .= ($a ? '<div class="gve-actions">' . $a . '</div>' : '') . '<p class="pme-avis pme-avis-erreur" role="alert" hidden></p></section>';
        $h .= '<section class="gve-bloc"><h2>Justificatifs</h2><ul class="gve-pieces">'; foreach ($d['pieces'] as $i => $p) { [$t, $c] = self::PIECES[$p['etat']]; $h .= '<li><span class="gve-num mono">' . ($i + 1) . '</span><div><strong>' . self::e($p['nom']) . '</strong><p class="muet">' . self::e(size_format((int) $p['taille'])) . ', déposé le ' . self::e(Temps::fr($p['cree_le'], 'd/m/Y')) . '</p></div><span class="etat' . ($c ? " etat-$c" : '') . '">' . $t . '</span></li>'; } $h .= '</ul>';
        if ($e === 'complement') { $h .= self::formulaire('completer', self::pieces('Ajouter un document'), 'Envoyer le complément', ['dossier' => (int) $d['id']]); } return $h . '</section>';
    }

    // --- Compte ------------------------------------------------------------
    private static function carte(array $s, string $dedans): string { return '<div class="gco-carte"><h1 class="titre">' . self::e($s['titre']) . '</h1>' . ($s['texte'] !== '' ? '<p class="muet">' . self::e($s['texte']) . '</p>' : '') . $dedans . '</div>'; }
    /** Les trois temps de l'inscription. */
    private static function etapes(int $n): string { $h = '<ol class="pme-etapes" aria-label="Étapes de l\'inscription">'; foreach (['Adresse', 'Compte', 'Entreprise'] as $i => $t) { $h .= '<li' . ($i + 1 === $n ? ' aria-current="step"' : '') . '><span class="mono" aria-hidden="true">' . ($i + 1) . '</span>' . $t . '</li>'; } return $h . '</ol>'; }
    private static function dejaConnecte(): string { $v = Site::visiteur(); return $v['connecte'] && !self::$editeur ? '<div class="gco-carte"><h1 class="titre">Vous êtes connecté</h1><p>Compte : ' . self::e($v['nom']) . '</p><a class="btn btn-action" href="' . esc_url(Site::url($v['entreprise'] || $v['demande'] ? 'dossier' : 'mon-entreprise')) . '">' . ($v['entreprise'] || $v['demande'] ? 'Ouvrir mon dossier' : 'Rattacher mon entreprise') . '</a><button class="btn btn-contour" type="button" data-pme-deconnexion>Se déconnecter</button></div>' : ''; }
    private static function connexion(array $s): string {
        return self::dejaConnecte() ?: self::carte($s, self::formulaire('connexion', self::champ('pme-email', 'Adresse e-mail', 'email', 'username') . self::champ('pme-mdp', 'Mot de passe', 'password', 'current-password', ['nom' => 'mot_de_passe', 'max' => 4096]), $s['bouton'], ['suite' => (string) wp_parse_url(Site::url('dossier'), PHP_URL_PATH)]) . '<p class="gco-lien"><a class="lien" href="' . esc_url(Site::url('mot-de-passe')) . '">Mot de passe oublié</a><br><a class="lien" href="' . esc_url(Site::url('inscription')) . '">Lien de confirmation non reçu</a></p><p class="gco-creer">Pas encore de compte ? <a class="lien" href="' . esc_url(Site::url('inscription')) . '">Créer un compte gratuit</a></p>');
    }
    private static function inscription(array $s): string {
        if ($x = self::dejaConnecte()) { return $x; } $l = Site::legales(); $lien = static fn($c) => isset($l[$c]) ? '<a class="lien" href="' . esc_url(PME_URL_PUBLIC . "/$c/") . '" target="_blank" rel="noopener">' . self::e(mb_strtolower($l[$c])) . '</a>' : ($c === 'conditions' ? "conditions d'utilisation" : 'politique de confidentialité');
        // Deux temps : l'adresse d'abord, puis l'identité et le mot de passe, une fois le lien reçu ouvert.
        return self::carte($s, self::etapes(1) . '<div class="pme-succes" role="status" tabindex="-1" hidden></div><div class="pme-renvoi" data-pme-renvoi hidden><p class="aide">Rien reçu ? Regardez dans les indésirables. Trois envois par heure au plus.</p><div class="gve-actions"><button class="btn btn-contour btn-petit" type="button" data-pme-renvoyer>Renvoyer l\'e-mail</button><button class="btn btn-contour btn-petit" type="button" data-pme-corriger>Modifier l\'adresse</button></div><p class="pme-avis pme-avis-erreur" role="alert" hidden></p></div>' . self::formulaire('inscription', self::champ('pme-email', 'Adresse e-mail professionnelle', 'email', 'email'), $s['bouton'])
            . '<div data-pme-terminer hidden><p class="pme-adresse" tabindex="-1"></p>' . self::formulaire('terminer', '<fieldset class="pme-choix"><legend>Vous venez pour</legend><label><input type="radio" name="suite" value="entreprise" checked><span><strong>Mon entreprise</strong><small>La rattacher et obtenir le badge bleu.</small></span></label><label><input type="radio" name="suite" value="client"><span><strong>Trouver des entreprises</strong><small>Consulter l\'annuaire. Vous pourrez ajouter la vôtre plus tard.</small></span></label></fieldset><div class="pme-duo">' . self::champ('pme-prenom', 'Prénom', 'text', 'given-name', ['max' => 60]) . self::champ('pme-nom', 'Nom', 'text', 'family-name', ['max' => 60]) . '</div>' . self::champ('pme-mdp', 'Mot de passe', 'password', 'new-password', ['nom' => 'mot_de_passe', 'max' => 4096, 'min' => 12, 'aide' => '12 caractères au moins.']) . self::champ('pme-mdp2', 'Confirmer le mot de passe', 'password', 'new-password', ['nom' => 'confirmation', 'max' => 4096, 'min' => 12])
            . '<label class="case"><input type="checkbox" name="conditions" value="1" required><span>J\'accepte les ' . $lien('conditions') . ' et la ' . $lien('confidentialite') . '.</span></label>', 'Créer mon compte', ['entreprise' => (string) wp_parse_url(Site::url('mon-entreprise'), PHP_URL_PATH) . '?etape=3', 'client' => (string) wp_parse_url(Site::url('annuaire'), PHP_URL_PATH)]) . '</div><p class="gco-creer">Déjà un compte ? <a class="lien" href="' . esc_url(Site::url('connexion')) . '">Se connecter</a></p>');
    }
    private static function motDePasse(array $s): string {
        return self::carte($s, '<div class="pme-succes" role="status" tabindex="-1" hidden></div>' . self::formulaire('oubli', self::champ('pme-email', 'Adresse e-mail', 'email', 'email'), $s['bouton'])
            . '<div data-pme-nouveau hidden>' . self::formulaire('nouveau', self::champ('pme-mdp', 'Nouveau mot de passe', 'password', 'new-password', ['nom' => 'mot_de_passe', 'max' => 4096, 'min' => 12, 'aide' => '12 caractères au moins.']) . self::champ('pme-mdp2', 'Confirmer le mot de passe', 'password', 'new-password', ['nom' => 'confirmation', 'max' => 4096, 'min' => 12]), 'Enregistrer') . '</div><p class="gco-lien"><a class="lien" href="' . esc_url(Site::url('connexion')) . '">Retour à la connexion</a></p>');
    }
}
