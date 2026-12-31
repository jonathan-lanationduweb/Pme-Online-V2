<?php
declare(strict_types=1);
namespace PME\Widgets;
use PME\{Appels, Devis, Editorial, Entreprises, Forum, Reseau, Saisie, Site, Temps};

/** Données réelles glissées dans les sections du front. Rien d'inventé : une liste vide le dit, un nombre vient de la base. */
final class Vivant extends Commun {
    static function lire(string $n, array $a): string { $f = lcfirst(str_replace('_', '', ucwords($n, '_'))); return is_callable([self::class, $f]) ? self::$f(...$a) : ''; }

    static function nombre(string $cle, string $un = '', string $plusieurs = ''): string { $n = Site::chiffres()[$cle] ?? 0; return number_format_i18n($n) . ($un === '' ? '' : ' ' . self::e($n > 1 ? ($plusieurs ?: $un) : $un)); }
    /** Part des sujets résolus. Sans sujet, un tiret : pas de pourcentage sur rien. */
    static function resolus(): string { $c = Site::chiffres(); return $c['sujets'] ? round(100 * $c['resolus'] / $c['sujets']) . "\u{a0}%" : '–'; }
    static function fictif(string $t): string { return PME_ENV === 'production' ? '' : '<p class="fictif">' . self::e($t) . '</p>'; }
    static function edition(): string { return self::e(ucfirst(wp_date('F Y'))); }
    static function lienCompte(): string { $v = Site::visiteur(); return self::url($v['connecte'] ? 'compte' : 'inscription'); }
    static function lienFiche(): string { $v = Site::visiteur(); return self::url($v['connecte'] ? 'mon-entreprise' : 'inscription'); }

    private static function entreprises(int $n): array { static $l = null; $l ??= Entreprises::chercher(['tri' => 'verifiees'] + Saisie::lire([], Entreprises::RECHERCHE), 1, 6)['elements']; return array_slice($l, 0, $n); }
    /** Photo d'illustration selon le métier : la fiche n'a pas de photo à elle. */
    static function photo(array $f): string { $t = mb_strtolower(($f['activite'] ?? '') . ' ' . ($f['secteur'] ?? '')); foreach (['métal|serrur|chaudron|mécan' => 'metallerie', 'menuis|bois|agenc|bâtiment|constr|couv|charpent' => 'etabli', 'boulang|aliment|restau|traiteur|commerce' => 'boulangerie', 'transport|logist|stock|industr' => 'entrepot', 'numér|inform|web|logiciel' => 'numerique', 'jurid|avocat|compta' => 'juridique'] as $m => $i) { if (preg_match("/$m/u", $t)) { return Sections::image("$i.webp"); } } return Sections::image('bureaux.webp'); }

    static function miniEntreprises(): string {
        $h = ''; foreach (self::entreprises(3) as $i => $f) { $h .= '<li><span class="gi-mini-logo' . ($i % 2 ? ' gi-mini-a' : '') . '" aria-hidden="true">' . self::e(Rendu::initiales($f['nom'])) . '</span>' . self::e($f['nom']) . ($f['verifiee'] ? ' ' . Rendu::ic('sceau', 'sceau') . '<span class="sr">vérifiée</span>' : '') . '<span class="mono">' . self::e($f['ville']) . '</span></li>'; }
        return $h === '' ? '' : '<ul class="gi-mini-liste">' . $h . '</ul>';
    }
    static function miniAppels(): string {
        $l = Appels::resumes(1, 0, '', 2)['elements']; if (!$l) { return '<p class="gi-tuile-note">Aucun appel ouvert pour le moment.</p>'; }
        $h = ''; foreach ($l as $a) { $h .= '<li><span>' . self::e($a['titre']) . '</span><span class="mono">' . self::jours($a['limite_le']) . '</span></li>'; } return '<ul class="gi-mini-ao">' . $h . '</ul>';
    }
    static function jours(string $sql): string { $j = (int) floor((strtotime($sql . ' UTC') - time()) / 86400); return $j < 0 ? 'Terminé' : ($j ? "J-$j" : 'Dernier jour'); }
    static function cartesEntreprises(): string {
        $l = self::entreprises(3); if (!$l) { return "<p class=\"muet\">Les premières fiches arrivent.</p>"; } $h = '<ul class="gi-cartes">';
        foreach ($l as $i => $f) { $h .= '<li><a class="gi-carte" href="' . esc_url(Site::lienFiche($f)) . '"><img src="' . self::photo($f) . '" alt="" loading="lazy" width="600" height="400"><div><span class="gi-logo' . ($i % 2 ? ' gi-logo-a' : '') . '" aria-hidden="true">' . self::e(Rendu::initiales($f['nom'])) . '</span><p class="gi-carte-nom">' . self::e($f['nom']) . ($f['verifiee'] ? ' ' . Rendu::ic('sceau', 'sceau') . '<span class="sr">vérifiée</span>' : '') . '</p><p class="muet">' . self::e($f['activite'] ?: $f['secteur']) . '</p>' . ($f['ville'] ? '<p class="gi-carte-lieu">' . Rendu::ic('lieu') . self::e($f['ville']) . '</p>' : '') . '</div></a></li>'; }
        return $h . '</ul>';
    }
    static function parMetier(): string { $h = ''; foreach (array_slice(Site::secteurs(), 0, 8, true) as $i => $n) { $h .= '<li><a class="puce" href="' . self::url('annuaire', ['secteur' => (int) $i]) . '">' . self::e($n) . '</a></li>'; } return '<ul aria-labelledby="gi-par-metier">' . $h . '</ul>'; }
    static function parVille(): string { $h = ''; foreach (Entreprises::villes(10) as $v) { $h .= '<li><a class="puce" href="' . self::url('annuaire', ['ou' => $v]) . '">' . self::e($v) . '</a></li>'; } return $h === '' ? '' : '<ul aria-labelledby="gi-par-ville">' . $h . '</ul>'; }
    static function forumSemaine(): string {
        $l = array_slice(Forum::liste(1)['elements'], 0, 4); if (!$l) { return '<p class="muet">Aucun sujet pour le moment. Ouvrez le premier.</p>'; } $h = '<ul>';
        foreach ($l as $x) { $h .= '<li><a href="' . esc_url(Site::lien('sujet', $x['id'], $x['titre'])) . '">' . self::e($x['titre']) . '</a><span class="mono">' . $x['reponses'] . ($x['reponses'] > 1 ? ' réponses' : ' réponse') . ($x['resolu'] ? ' · résolu' : '') . '</span></li>'; } return $h . '</ul>';
    }

    // Ressources, guide, académie et blog. Les filtres sont de simples adresses : ils marchent sans script et se partagent.
    static function recherche(): string { return self::e(self::lu('q')); }
    private static function reste(array $q, array $change): array { return array_filter($change + $q, static fn($x) => $x !== '' && $x !== 0); }
    private static function dates(string $j): string { return $j === '' ? '' : self::e(wp_date('d/m/Y', (int) strtotime("$j 12:00"))); }
    private static function contenus(string $g): array { static $o = []; return $o[$g] ??= Editorial::publies($g, 1, '', '', 200)['elements']; }
    static function themes(): string {
        $h = ''; $t = Editorial::themes('guide'); foreach (Editorial::themes('academie') as $k => $n) { $t[$k] = ($t[$k] ?? 0) + $n; } $ici = self::lu('theme');
        foreach ($t as $k => $n) { $k = (string) $k; $h .= '<li><a href="' . self::url('ressources', ['theme' => $k]) . '#bibliotheque"' . ($k === $ici ? ' aria-current="true"' : '') . '><img src="' . Sections::image(self::illustration($k)) . '" alt="" width="320" height="200" loading="lazy"><span><strong>' . self::e($k) . '</strong><small class="mono">' . $n . ($n > 1 ? ' ressources' : ' ressource') . '</small></span></a></li>'; }
        return $h === '' ? '<p class="muet">Les premiers thèmes arrivent.</p>' : '<ul class="grs-themes' . (count($t) > 6 ? ' grs-themes-4' : '') . '">' . $h . '</ul>';
    }
    /** Photo du thème. Un thème inconnu garde la photo des bureaux. */
    static function illustration(string $t): string { foreach (['gér|gest|trésor|pilot' => 'devis', 'jurid|droit' => 'juridique', 'recrut|rh|humain|salari' => 'forum', 'vend|commerc|march' => 'petitdej', 'numér|web' => 'numerique', 'cré|démarr|repri' => 'etabli'] as $m => $i) { if (preg_match("/$m/iu", $t)) { return "$i.webp"; } } return 'bureaux.webp'; }
    const FORMATS = ['fiche' => ['Fiche du Guide', 'document'], 'formation' => ['Formation', 'horloge'], 'article' => ['Article', 'ecran'], 'forum' => ['Réponse du forum', 'bulle']];
    private static function ressources(): array {
        $l = []; foreach (self::contenus('guide') as $c) { $l[] = ['f' => 'fiche', 't' => $c['titre'], 'd' => $c['resume'], 'th' => $c['theme'], 'min' => $c['minutes'], 'u' => Site::lien('guide', $c['id'], $c['titre']), 'le' => $c['modifie_le'], 'niv' => '']; }
        foreach (self::contenus('academie') as $c) { $l[] = ['f' => 'formation', 't' => $c['titre'], 'd' => $c['resume'], 'th' => $c['theme'], 'min' => $c['duree'], 'u' => Site::lien('cours', $c['id'], $c['titre']), 'le' => $c['modifie_le'], 'niv' => Affaires::NIVEAUX[$c['niveau']] ?? '']; }
        foreach (get_posts(['numberposts' => 100, 'has_password' => false]) as $a) { $l[] = ['f' => 'article', 't' => $a->post_title, 'd' => self::extrait($a, 24), 'th' => self::categorie($a), 'min' => self::minutes($a), 'u' => (string) get_permalink($a), 'le' => $a->post_modified_gmt, 'niv' => '']; }
        foreach (Forum::liste(1, 0, '', 'resolus')['elements'] as $s) { $l[] = ['f' => 'forum', 't' => $s['titre'], 'd' => $s['extrait'], 'th' => (string) $s['categorie'], 'min' => 0, 'u' => Site::lien('sujet', $s['id'], $s['titre']), 'le' => $s['actif_le'], 'niv' => '']; } return $l;
    }
    static function bibliotheque(): string {
        $q = self::lu('q'); $th = self::lu('theme', 60); $f = isset(self::FORMATS[self::lu('format')]) ? self::lu('format') : ''; $d = self::num('duree'); $tri = self::lu('tri') === 'court' ? 'court' : ''; $etat = ['q' => $q, 'theme' => $th, 'format' => $f, 'duree' => $d, 'tri' => $tri];
        $sans = static fn(string $t): string => mb_strtolower(remove_accents($t)); $mots = array_filter(explode(' ', $sans($q)), static fn($m) => strlen($m) > 2);
        $l = array_filter(self::ressources(), static function (array $r) use ($mots, $sans, $th, $d): bool { if (($th !== '' && $r['th'] !== $th) || ($d && (!$r['min'] || $r['min'] >= $d))) { return false; } $t = $sans($r['t'] . ' ' . $r['d'] . ' ' . $r['th']); foreach ($mots as $m) { if (!str_contains($t, rtrim($m, 'sx'))) { return false; } } return true; });
        $n = array_count_values(array_column($l, 'f')); if ($f !== '') { $l = array_filter($l, static fn($r) => $r['f'] === $f); }
        usort($l, static fn($a, $b) => $tri ? ($a['min'] ?: 9999) <=> ($b['min'] ?: 9999) : strcmp((string) $b['le'], (string) $a['le'])); $total = count($l); $vus = 9 * self::page(); $u = Site::url('ressources');
        $h = '<button class="btn btn-contour ouvre-filtres" type="button" data-pme-filtres aria-expanded="false" aria-controls="grs-filtres">' . Rendu::ic('reglages') . '<span>Filtrer</span></button><form class="grs-filtres" id="grs-filtres" method="get" action="' . esc_url($u) . '#bibliotheque" aria-label="Filtres"><h2 class="grs-filtres-titre">Affiner</h2>' . ($q !== '' ? '<input type="hidden" name="q" value="' . esc_attr($q) . '">' : '') . ($th !== '' ? '<input type="hidden" name="theme" value="' . esc_attr($th) . '">' : '') . '<fieldset><legend>Format</legend><label><input type="radio" name="format" value=""' . ($f === '' ? ' checked' : '') . '> Tous</label>';
        foreach (self::FORMATS as $k => $x) { $h .= '<label><input type="radio" name="format" value="' . $k . '"' . ($f === $k ? ' checked' : '') . '> ' . $x[0] . ' <span class="mono">' . ($n[$k] ?? 0) . '</span></label>'; }
        $h .= '</fieldset><fieldset><legend>Durée</legend>'; foreach ([0 => 'Toutes', 10 => 'Moins de 10 min', 45 => 'Moins de 45 min'] as $k => $t) { $h .= '<label><input type="radio" name="duree" value="' . $k . '"' . ($d === $k ? ' checked' : '') . "> $t</label>"; }
        $h .= '</fieldset><fieldset><legend>Trier</legend><label><input type="radio" name="tri" value=""' . ($tri ? '' : ' checked') . '> Les plus récentes</label><label><input type="radio" name="tri" value="court"' . ($tri ? ' checked' : '') . '> Les plus courtes</label></fieldset><button class="btn btn-action" type="submit">Appliquer</button></form>';
        $h .= '<div class="grs-resultats"><div class="grs-sec-tete"><h2 class="grs-h2" id="grs-t-biblio">Bibliothèque' . ($th !== '' ? ' <span class="grs-theme-actif">· ' . self::e($th) . ' <a class="lien" href="' . self::url('ressources', self::reste($etat, ['theme' => ''])) . '#bibliotheque">Retirer</a></span>' : '') . '</h2></div><p class="grs-compte" role="status"><strong class="mono">' . $total . '</strong> ressource' . ($total > 1 ? 's' : '') . ($q !== '' ? ' pour « ' . self::e($q) . ' » <a class="lien" href="' . self::url('ressources', self::reste($etat, ['q' => ''])) . '#bibliotheque">Effacer</a>' : '') . '</p>';
        if (!$total) { return $h . '<p class="grs-vide">Rien pour cette recherche. <a class="lien" href="' . self::url('nouveau-sujet') . '">Posez la question sur le forum</a> : un dirigeant a peut-être la réponse.</p></div>'; } $h .= '<ul class="grs-grille">';
        foreach (array_slice($l, 0, $vus) as $r) { [$nom, $ic] = self::FORMATS[$r['f']]; $h .= '<li class="grs-r grs-r-' . $r['f'] . '"><a href="' . esc_url($r['u']) . '"><span class="grs-r-haut"><span class="grs-fmt">' . Rendu::ic($ic) . $nom . '</span><span class="grs-r-th">' . self::e($r['th']) . '</span></span><strong>' . self::e($r['t']) . '</strong><span class="grs-r-d">' . self::e($r['d']) . '</span><span class="grs-r-bas">' . ($r['min'] ? '<span class="mono">' . Affaires::duree($r['min']) . '</span>' : '<span>Résolu</span>') . ($r['niv'] !== '' ? '<span>' . self::e($r['niv']) . '</span>' : '') . '</span></a></li>'; }
        return $h . '</ul>' . ($total > $vus ? '<a class="btn btn-contour grs-plus" href="' . self::url('ressources', self::reste($etat, ['pg' => self::page() + 1])) . '#bibliotheque">Afficher plus de ressources</a>' : '') . '</div>';
    }

    static function rubriques(): string { $ici = self::lu('theme', 60); $h = '<nav class="gg-rubriques" aria-label="Rubriques"><a class="gg-rub" href="' . self::url('guide') . '"' . ($ici === '' ? ' aria-current="true"' : '') . '>Tout</a>'; foreach (Editorial::themes('guide') as $k => $n) { $h .= '<a class="gg-rub" href="' . self::url('guide', ['theme' => (string) $k]) . '"' . ((string) $k === $ici ? ' aria-current="true"' : '') . '>' . self::e($k) . '</a>'; } return $h . '</nav>'; }
    private static function filtree(): bool { return self::lu('q') !== '' || self::lu('theme') !== '' || self::page() > 1; }
    static function guideUne(): string {
        $c = self::contenus('guide')[0] ?? null; if (!$c || self::filtree()) { return ''; }
        return '<section class="conteneur gg-une" aria-label="À la une"><a class="gg-une-lien" href="' . esc_url(Site::lien('guide', $c['id'], $c['titre'])) . '"><img src="' . Sections::image(self::illustration($c['theme'])) . '" alt="" width="900" height="600"><div class="gg-une-texte"><p class="gg-rub-etiq">' . ($c['theme'] !== '' ? self::e($c['theme']) . ' · ' : '') . 'à la une</p><h2 class="titre">' . self::e($c['titre']) . '</h2><p>' . self::e($c['resume']) . '</p><div class="gg-f-bas"><p class="gg-meta"><span class="mono">' . $c['minutes'] . ' min</span>' . ($c['verifie_le'] ? ' · vérifiée le ' . self::dates($c['verifie_le']) : '') . '</p><span class="gg-f-suite">Lire la suite ' . Rendu::ic('fleche') . '</span></div></div></a></section>';
    }
    static function guideGrille(): string {
        $q = self::lu('q'); $th = self::lu('theme', 60); $filtre = self::filtree(); $r = $filtre ? Editorial::publies('guide', self::page(), $q, $th) : ['elements' => array_slice(self::contenus('guide'), 1, 19), 'page' => 1, 'pages' => (int) ceil(count(self::contenus('guide')) / 20)];
        if (!$r['elements']) { return '<p class="gg-vide">' . ($filtre ? 'Aucune fiche pour cette recherche. <a class="lien" href="' . self::url('guide') . '">Voir toutes les fiches</a>' : 'Les premières fiches arrivent.') . '</p>'; }
        $formes = [' gg-f-haute', ' gg-f-large gg-f-nuit', '', ' gg-f-glace', ' gg-f-image', '', ' gg-f-large', '', ' gg-f-image', ' gg-f-large', ' gg-f-large']; $h = '<div class="gg-grille' . ($filtre ? ' gg-filtree' : '') . '">';
        foreach ($r['elements'] as $i => $c) { $f = $filtre ? '' : $formes[$i % 11]; $h .= '<a class="gg-f' . $f . '" href="' . esc_url(Site::lien('guide', $c['id'], $c['titre'])) . '">' . (preg_match('/haute|image/', $f) ? '<img src="' . Sections::image(str_contains($f, 'haute') ? 'bureaux.webp' : ($i % 2 ? 'boulangerie.webp' : 'entrepot.webp')) . '" alt="" width="600" height="' . (str_contains($f, 'haute') ? 800 : 400) . '" loading="lazy">' : '') . '<span class="gg-rub-etiq">' . self::e($c['theme'] ?: 'Fiche') . '</span><span class="gg-f-titre' . (str_contains($f, 'nuit') ? ' titre' : '') . '">' . self::e($c['titre']) . '</span><span class="gg-f-extrait">' . self::e($c['resume']) . '</span><span class="gg-f-bas"><span class="gg-f-meta"><span class="mono">' . $c['minutes'] . ' min</span></span><span class="gg-f-suite">Lire la suite ' . Rendu::ic('fleche') . '</span></span></a>'; }
        return $h . '</div>' . self::pages(['page' => $r['page'], 'pages' => (int) $r['pages']], Site::url('guide'), array_filter(['q' => $q, 'theme' => $th]));
    }
    static function guideForum(): string { $l = array_slice(Forum::liste(1, 0, '', 'resolus')['elements'], 0, 3); if (!$l) { return '<p class="muet">Aucune question résolue pour le moment.</p>'; } $h = '<ul class="gg-forum-liste">'; foreach ($l as $s) { $h .= '<li><a href="' . esc_url(Site::lien('sujet', $s['id'], $s['titre'])) . '"><span class="gg-forum-q">' . self::e($s['titre']) . '</span><span class="gg-forum-m"><span class="mono">' . $s['reponses'] . ($s['reponses'] > 1 ? ' réponses' : ' réponse') . '</span> · ' . self::e($s['categorie']) . '</span></a></li>'; } return $h . '</ul>'; }

    /** Avancement du membre dans un cours, en pour cent. */
    private static function part(array $c): int { static $o = []; return $o[$c['id']] ??= $c['modules'] && !self::apercu() ? (int) round(100 * count(array_intersect(array_column($c['modules'], 'code'), Editorial::faits($c['id']))) / count($c['modules'])) : 0; }
    static function apprentissage(): string {
        foreach (is_user_logged_in() ? self::contenus('academie') : [] as $c) { $p = self::part($c); if ($p && $p < 100) { return '<div class="gac-moi"><div class="gac-moi-carte"><p class="gac-moi-sur">Mon apprentissage</p><h2>' . self::e($c['titre']) . '</h2><progress class="gac-jauge" max="100" value="' . $p . '" aria-label="Progression"></progress><p class="mono">' . $p . ' % terminé</p><a class="btn btn-action" href="' . esc_url(Site::lien('cours', $c['id'], $c['titre'])) . '">Reprendre</a></div></div>'; } }
        return '<div class="gac-moi"><img src="' . Sections::image('etabli.webp') . '" alt="" width="640" height="420"></div>';
    }
    static function parcours(): string {
        $t = []; foreach (array_reverse(self::contenus('academie')) as $c) { $t[$c['theme'] ?: 'Autres cours'][] = $c; } $rang = static fn(string $x): int => ($y = array_search($x, ['Démarrer', 'Vendre', 'Piloter'], true)) === false ? 9 : $y; uksort($t, static fn($a, $b) => $rang($a) <=> $rang($b)); if (!$t) { return '<p class="muet">Les premiers cours arrivent.</p>'; } $h = '<div class="gac-parcours">';
        foreach ($t as $k => $l) { $h .= '<article class="gac-p"><img src="' . Sections::image(self::illustration((string) $k)) . '" alt="" width="640" height="360" loading="lazy"><div class="gac-p-txt"><h3>' . self::e($k) . '</h3><p class="mono">' . count($l) . ' cours · ' . Affaires::duree(array_sum(array_column($l, 'duree'))) . '</p><ol>'; foreach ($l as $i => $c) { $p = self::part($c); $h .= '<li><a href="' . esc_url(Site::lien('cours', $c['id'], $c['titre'])) . '"><span class="gac-num' . ($p === 100 ? ' fait' : '') . '">' . ($p === 100 ? Rendu::ic('coche') . '<span class="sr">Terminé</span>' : $i + 1) . '</span><span><strong>' . self::e($c['titre']) . '</strong><small>' . Affaires::duree($c['duree']) . ($p && $p < 100 ? " · $p %" : '') . '</small></span></a></li>'; } $h .= '</ol></div></article>'; } return $h . '</div>';
    }
    private static function choisis(): array { $t = self::lu('theme', 60); $n = self::lu('niveau'); return array_values(array_filter(self::contenus('academie'), static fn($c) => ($t === '' || $c['theme'] === $t) && ($n === '' || $c['niveau'] === $n))); }
    static function coursCompte(): string { $n = count(self::choisis()); return "$n cours"; }
    static function coursFiltres(): string {
        $t = self::lu('theme', 60); $n = self::lu('niveau'); $puce = static fn(string $k, string $x): string => '<a class="puce" href="' . self::url('academie', array_filter(['theme' => $k, 'niveau' => $n])) . '#catalogue"' . ($k === $t ? ' aria-current="true"' : '') . '>' . self::e($x) . '</a>';
        $h = '<div class="gac-filtres"><div class="gac-themes" role="group" aria-label="Thème">' . $puce('', 'Tous les thèmes'); foreach (Editorial::themes('academie') as $k => $_) { $h .= $puce((string) $k, (string) $k); }
        $h .= '</div><form class="gac-niveau" method="get" action="' . self::url('academie') . '#catalogue">' . ($t !== '' ? '<input type="hidden" name="theme" value="' . esc_attr($t) . '">' : '') . '<label for="gac-niveau">Niveau</label><select class="saisie" id="gac-niveau" name="niveau"><option value="">Tous</option>'; foreach (Affaires::NIVEAUX as $k => $x) { $h .= '<option value="' . $k . '"' . ($k === $n ? ' selected' : '') . '>' . self::e($x) . '</option>'; } return $h . '</select><button class="btn btn-contour btn-petit" type="submit">Filtrer</button></form></div>';
    }
    const PHOTOS = ['devis', 'bureaux', 'metallerie', 'boulangerie', 'juridique', 'numerique', 'forum', 'entrepot'];
    static function cours(): string {
        $l = self::choisis(); if (!$l) { return '<p class="gac-vide">' . (self::contenus('academie') ? 'Aucun cours ne correspond à ces filtres.' : 'Les premiers cours arrivent.') . '</p>'; } $h = '<div class="gac-cours">';
        foreach ($l as $i => $c) { $p = self::part($c); [$k, $m, $a] = $p === 100 ? ['fini', 'Terminé', 'Revoir le cours'] : ($p ? ['encours', 'En cours', "Reprendre · $p %"] : ['neuf', 'Ouvert', 'Voir le cours']); $n = count($c['modules']); $h .= '<article class="gac-c"><img src="' . Sections::image(self::PHOTOS[$i % 8] . '.webp') . '" alt="" width="640" height="360" loading="lazy"><div class="gac-c-txt"><p class="gac-c-haut"><span>' . self::e($c['theme']) . "</span><span class=\"gac-etat gac-etat-$k\">$m</span></p><h3><a href=\"" . esc_url(Site::lien('cours', $c['id'], $c['titre'])) . '">' . self::e($c['titre']) . '</a></h3><p>' . self::e($c['resume']) . '</p><p class="mono">' . Affaires::duree($c['duree']) . " · $n " . ($n > 1 ? 'modules' : 'module') . ' · ' . self::e(Affaires::NIVEAUX[$c['niveau']] ?? '') . "</p><span class=\"gac-c-lien\">$a " . Rendu::ic('fleche') . '</span></div></article>'; } return $h . '</div>';
    }

    private static function extrait(\WP_Post $a, int $n): string { return wp_trim_words(wp_strip_all_tags($a->post_excerpt ?: strip_shortcodes($a->post_content)), $n); }
    private static function minutes(\WP_Post $a): int { return max(1, (int) ceil(count(preg_split('/\s+/', trim(wp_strip_all_tags($a->post_content)))) / 180)); }
    private static function categorie(\WP_Post $a): string { foreach (get_the_category($a->ID) as $c) { if ($c->term_id !== (int) get_option('default_category')) { return $c->name; } } return ''; }
    private static function articles(): \WP_Query { static $w = null; $c = self::num('categorie'); return $w ??= new \WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 10, 'paged' => self::page(), 'ignore_sticky_posts' => true, 'has_password' => false] + ($c ? ['cat' => $c] : [])); }
    private static function photoArticle(\WP_Post $a, string $t): string { $i = get_the_post_thumbnail($a, 'large', ['alt' => '']); return $i !== '' ? $i : '<img src="' . Sections::image(self::illustration($t)) . '" alt="" width="640" height="400" loading="lazy">'; }
    private static function unique(): bool { return !self::num('categorie') && self::page() === 1; }
    static function blogUne(): string {
        $a = self::articles()->posts[0] ?? null; if (!$a || !self::unique()) { return ''; } $c = self::categorie($a);
        return '<section class="conteneur" aria-label="À la une"><a class="gbl-une" href="' . esc_url(get_permalink($a)) . '">' . self::photoArticle($a, $c) . '<span class="gbl-une-txt">' . ($c !== '' ? '<span class="gbl-cat">' . self::e($c) . '</span>' : '') . '<strong class="titre">' . self::e(get_the_title($a)) . '</strong><span>' . self::e(self::extrait($a, 32)) . '</span><span class="gbl-meta mono">' . self::quand($a->post_date_gmt, 'd/m/Y') . ' · ' . self::minutes($a) . ' min</span></span></a></section>';
    }
    static function blogPuces(): string { $l = get_categories(['hide_empty' => true, 'exclude' => [(int) get_option('default_category')]]); if (!$l) { return ''; } $ici = self::num('categorie'); $h = '<div class="gbl-puces" role="group" aria-label="Catégories"><a class="puce" href="' . self::url('blog') . '#articles"' . ($ici ? '' : ' aria-current="true"') . '>Tous</a>'; foreach ($l as $c) { $h .= '<a class="puce" href="' . self::url('blog', ['categorie' => $c->term_id]) . '#articles"' . ($ici === $c->term_id ? ' aria-current="true"' : '') . '>' . self::e($c->name) . '</a>'; } return $h . '</div>'; }
    static function blogGrille(): string {
        $w = self::articles(); $l = self::unique() && count($w->posts) > 1 ? array_slice($w->posts, 1) : (self::unique() ? [] : $w->posts); if (!$w->posts) { return '<p class="gbl-vide">Aucun article publié pour le moment.</p>'; } $h = $l ? '<ul class="gbl-grille">' : '';
        foreach ($l as $a) { $c = self::categorie($a); $h .= '<li><a href="' . esc_url(get_permalink($a)) . '">' . self::photoArticle($a, $c) . ($c !== '' ? '<span class="gbl-cat">' . self::e($c) . '</span>' : '') . '<strong>' . self::e(get_the_title($a)) . '</strong><span class="gbl-ext">' . self::e(self::extrait($a, 20)) . '</span><span class="gbl-meta mono">' . self::quand($a->post_date_gmt, 'd/m') . ' · ' . self::minutes($a) . ' min</span></a></li>'; }
        return $h . ($l ? '</ul>' : '') . self::pages(['page' => self::page(), 'pages' => (int) $w->max_num_pages], Site::url('blog'), array_filter(['categorie' => self::num('categorie')]));
    }

    // Forum, réseau et opportunités.
    static function depuis(string $iso): string { $t = (int) strtotime(str_contains($iso, 'T') ? $iso : "$iso UTC"); return '<time datetime="' . esc_attr($iso) . '" title="' . esc_attr(wp_date('d/m/Y à H:i', $t)) . '">' . (time() - $t < 60 ? "à l'instant" : (time() - $t > 2592000 ? 'le ' . self::e(wp_date('d/m/Y', $t)) : 'il y a ' . self::e(human_time_diff($t)))) . '</time>'; }
    /** Vue demandée : index, recents, categorie, recherche, ou l'un des deux filtres. */
    static function vueForum(): string { $f = self::lu('filtre'); if (in_array($f, ['sans-reponse', 'resolus'], true)) { return $f; } return self::num('categorie') ? 'categorie' : (self::lu('q') !== '' ? 'recherche' : (self::lu('vue') === 'recents' || self::page() > 1 ? 'recents' : 'index')); }
    static function forumOnglets(): string {
        $v = self::vueForum(); $n = Site::chiffres()['sans_reponse'] ?? 0; $h = '<div class="gfm-barre"><div class="conteneur gfm-barre-ligne"><nav class="gfm-onglets" aria-label="Vues du forum">';
        foreach (['index' => ['Catégories', []], 'recents' => ['Derniers sujets', ['vue' => 'recents']], 'sans-reponse' => ['Sans réponse' . ($n ? ' <span class="mono">' . (int) $n . '</span>' : ''), ['filtre' => 'sans-reponse']], 'resolus' => ['Résolus', ['filtre' => 'resolus']]] as $k => [$t, $q]) { $h .= '<a href="' . self::url('forum', $q) . '"' . ($v === $k ? ' aria-current="page"' : '') . '>' . $t . '</a>'; }
        return $h . '</nav></div></div>';
    }
    static function forumAttente(): string { $l = array_slice(Forum::liste(1, 0, '', 'sans-reponse')['elements'], 0, 3); if (!$l) { return '<p>Toutes les questions ont une réponse.</p>'; } $h = '<ul class="gfm-attente">'; foreach ($l as $x) { $h .= '<li><a href="' . esc_url(Site::lien('sujet', $x['id'], $x['titre'])) . '">' . self::e($x['titre']) . '</a><span class="gfm-meta">' . self::e($x['categorie']) . ' · ' . self::depuis($x['actif_le']) . '</span></li>'; } return $h . '</ul>'; }

    static function reseauBande(): string {
        $h = ''; foreach (self::entreprises(6) as $f) { $h .= '<li><a href="' . esc_url(Site::lienFiche($f)) . '"><img src="' . self::photo($f) . '" width="600" height="400" alt=""><span>' . self::e($f['nom']) . ' <span class="mono">' . self::e($f['ville']) . '</span></span></a></li>'; }
        return $h === '' ? '' : '<ul class="gr-bande" aria-label="Entreprises du réseau, photos d\'illustration">' . $h . '</ul>';
    }
    static function reseauSuivre(): string {
        $v = Site::visiteur(); $h = ''; foreach (self::entreprises(6) as $i => $f) { $id = (int) $f['id']; if (!$f['verifiee'] || $id === (int) ($v['entreprise']['id'] ?? 0)) { continue; } $x = $v['actif'] && Reseau::suivi($id);
            $h .= '<li><span class="gr-carre' . ['', ' gr-carre-a', ' gr-carre-g'][$i % 3] . '" aria-hidden="true">' . self::e(Rendu::initiales($f['nom'])) . '</span><span class="gr-r-qui"><a href="' . esc_url(Site::lienFiche($f)) . '">' . self::e($f['nom']) . '</a><span class="gr-meta">' . self::e(implode(' · ', array_filter([$f['activite'] ?: $f['secteur'], $f['ville']]))) . '</span></span>' . ($v['actif'] ? self::action($x ? 'Suivi' : 'Suivre', 'PUT', "/entreprises/$id/suivi", ['suivre' => !$x], '', $x ? 'btn-action' : 'btn-contour', '', $f['nom']) : '') . '</li>'; }
        return $h === '' ? '<p class="gr-meta">Les premières entreprises vérifiées arrivent.</p>' : '<ul class="gr-r-liste">' . $h . '</ul>' . self::erreur();
    }
    static function reseauSujets(): string {
        $h = ''; foreach (array_slice(Forum::liste(1)['elements'], 0, 3) as $x) { $h .= '<li><a href="' . esc_url(Site::lien('sujet', $x['id'], $x['titre'])) . '"><span class="gr-meta">Forum · ' . self::e($x['categorie']) . '</span><strong>' . self::e($x['titre']) . '</strong><span class="gr-meta"><span class="mono">' . $x['reponses'] . '</span> ' . ($x['reponses'] > 1 ? 'réponses' : 'réponse') . '</span></a></li>'; }
        return $h === '' ? '<p class="gr-meta">Aucun sujet pour le moment.</p>' : '<ol class="gr-sujets">' . $h . '</ol>';
    }
    /** Fil du visiteur : uniquement ce qui est déjà public, soit le forum, les appels résumés et le guide. */
    static function filPublic(): string {
        $l = []; $tete = static fn(string $ic, string $nom, string $sous): string => '<header class="gr-post-tete"><span class="gr-logo' . $ic . '" aria-hidden="true">' . self::e(Rendu::initiales($nom)) . '</span><div><span class="gr-nom">' . self::e($nom) . '</span><span class="gr-meta">' . $sous . '</span></div></header>';
        foreach (array_slice(Forum::liste(1)['elements'], 0, 5) as $x) { $a = $x['auteur']; $u = esc_url(Site::lien('sujet', $x['id'], $x['titre'])); $l[] = [$x['actif_le'], 'Forum', $tete(' gr-logo-a', $a['nom'] ?? 'Ancien membre', ($a && $a['entreprise'] ? self::e($a['entreprise']['nom']) . ' · ' : '') . self::e($x['categorie'])) . '<h3 class="gr-question"><a href="' . $u . '">' . self::e($x['titre']) . '</a></h3><p class="gr-texte">' . self::e($x['extrait']) . '</p><p class="gr-stats"><a href="' . $u . '"><span class="mono">' . $x['reponses'] . '</span> ' . ($x['reponses'] > 1 ? 'réponses' : 'réponse') . '</a>' . ($x['resolu'] ? '<span class="gfm-etiq gfm-etiq-resolu">' . Rendu::ic('coche') . 'Résolu</span>' : '') . '</p>']; }
        foreach (Appels::resumes(1, 0, '', 4)['elements'] as $a) { $u = esc_url(Site::lien('appel', (int) $a['id'])); $b = Affaires::budget($a); $l[] = [(string) $a['publie_le'], "Appel d'offres", '<div class="gr-ao"><h3 class="gr-ao-titre"><a href="' . $u . '">' . self::e($a['titre']) . '</a></h3><dl class="gr-ao-meta">' . ($a['zone'] !== '' ? '<div><dt>Zone</dt><dd>' . self::e($a['zone']) . '</dd></div>' : '') . ($b !== '' ? '<div><dt>Budget indicatif</dt><dd class="mono">' . $b . '</dd></div>' : '') . '</dl><div class="gr-ao-bas"><span class="gr-meta">Clôture le ' . self::quand($a['limite_le'], 'd/m/Y') . '</span><a class="btn btn-action btn-petit" href="' . $u . '">Voir et répondre</a></div></div>']; }
        foreach (array_slice(self::contenus('guide'), 0, 2) as $c) { $l[] = [(string) $c['modifie_le'], 'Guide PME', '<a class="gr-lecture" href="' . esc_url(Site::lien('guide', $c['id'], $c['titre'])) . '"><img src="' . Sections::image(self::illustration($c['theme'])) . '" width="1536" height="1024" alt="" loading="lazy"><span><strong>' . self::e($c['titre']) . '</strong><span class="gr-meta">' . self::e($c['resume']) . '</span></span></a>']; }
        $t = static fn(string $d): int => (int) strtotime(str_contains($d, 'T') ? $d : "$d UTC"); usort($l, static fn($a, $b) => $t($b[0]) <=> $t($a[0])); $h = '<div class="gr-fil">'; foreach ($l as [$d, $g, $x]) { $h .= '<article class="gr-post"><div class="gr-tranche"><span class="gr-genre">' . $g . '</span>' . self::depuis($d) . '</div><div class="gr-post-corps">' . $x . '</div></article>'; } return $l ? $h . '</div>' : '';
    }

    static function devisMax(): string { return (string) Devis::MAX; }
    static function appelsBientot(string $jours = '7'): string { $f = Temps::sql((int) $jours * 86400); return (string) count(array_filter(Appels::resumes(1, 0, '', 100)['elements'], static fn($a) => $a['limite_le'] < $f)); }
    static function voieAppels(): string {
        $h = ''; foreach (Appels::resumes(1, 0, '', 3)['elements'] as $a) { $h .= '<li><a href="' . esc_url(Site::lien('appel', (int) $a['id'])) . '"><span class="gop-delai mono">' . self::jours($a['limite_le']) . '</span><strong>' . self::e($a['titre']) . '</strong><span>' . implode(' · ', array_filter([self::e($a['zone']), Affaires::budget($a)])) . '</span></a></li>'; }
        return $h === '' ? '<p>Aucun appel ouvert pour le moment.</p>' : '<ul class="gop-liste">' . $h . '</ul>';
    }
    /** Devis : les dernières demandes du membre. Le visiteur voit comment cela se passe, jamais la demande d'un autre. */
    static function voieDevis(): string {
        $v = Site::visiteur(); $h = '';
        if ($v['actif']) { $recus = $v['verifie'] ? array_slice(Devis::recues(1)['elements'], 0, 3) : []; foreach ($recus ?: array_slice(Devis::envoyees(1)['elements'], 0, 3) as $d) { [$t, $g] = $recus ? (Affaires::REPONSES[$d['etat']] ?? ['Reçue', '']) : Affaires::DEVIS[$d['etat']]; if ($recus && $d['etat'] === 'en_attente') { $t = 'Reçue, à traiter'; $g = 'alerte'; } $h .= '<li><a href="' . self::url('mes-devis', ['id' => $d['id']]) . '">' . self::etat($t, $g) . '<strong>' . self::e($d['titre']) . '</strong></a></li>'; } }
        if ($h === '') { foreach ([['1', 'Décrivez votre besoin', 'Métier, lieu, délai et budget, en quelques questions.'], ['2', 'Choisissez les entreprises', 'Elles seules voient la demande et peuvent y répondre.'], ['3', 'Comparez les réponses', 'Prix, délai et conditions sont présentés côte à côte.']] as [$n, $t, $x]) { $h .= '<li><div class="gop-pas"><span class="mono" aria-hidden="true">' . $n . '</span><strong>' . $t . '</strong><span class="muet">' . $x . '</span></div></li>'; } }
        return '<ul class="gop-liste">' . $h . '</ul>';
    }
    /** Suite d'une fiche : d'abord le même thème, puis un cours et une question du forum. */
    static function lies(array $c): string {
        $l = array_filter(self::contenus('guide'), static fn($x) => $x['id'] !== $c['id']); usort($l, static fn($a, $b) => ($b['theme'] === $c['theme']) <=> ($a['theme'] === $c['theme'])); $o = [];
        foreach (array_slice($l, 0, 2) as $x) { $o[] = ['Fiche · ' . $x['theme'], $x['titre'], $x['minutes'] . ' min', Site::lien('guide', $x['id'], $x['titre'])]; }
        foreach (array_slice(Forum::liste(1, 0, '', 'resolus')['elements'], 0, 1) as $x) { $o[] = ['Sujet du forum', $x['titre'], $x['reponses'] . ($x['reponses'] > 1 ? ' réponses' : ' réponse'), Site::lien('sujet', $x['id'], $x['titre'])]; }
        foreach (array_slice(self::contenus('academie'), 0, 1) as $x) { $o[] = ["Cours de l'Académie", $x['titre'], Affaires::duree($x['duree']), Site::lien('cours', $x['id'], $x['titre'])]; } if (!$o) { return ''; }
        $h = '<section class="gar-lies" aria-labelledby="gar-lies-t"><div class="conteneur"><h2 class="gar-lies-titre" id="gar-lies-t">Pour aller plus loin</h2><div class="gar-lies-grille">'; foreach ($o as [$g, $t, $m, $u]) { $h .= '<a href="' . esc_url($u) . '"><span class="gar-lies-type">' . self::e($g) . '</span><span class="gar-lies-nom">' . self::e($t) . '</span><span class="mono">' . self::e($m) . '</span></a>'; } return $h . '</div></div></section>';
    }
    /** Bas d'un sujet : une fiche du guide qui partage un mot du titre, puis d'autres sujets de la même catégorie. */
    static function sujetLoin(array $x): string {
        $mots = static fn(string $t): array => array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower($t)) ?: [], static fn($m) => mb_strlen($m) > 6); $ici = $mots($x['titre']); $f = null; foreach (self::contenus('guide') as $c) { if (array_intersect($mots($c['titre']), $ici)) { $f = $c; break; } }
        $h = $f ? '<a class="gs-fiche" href="' . esc_url(Site::lien('guide', $f['id'], $f['titre'])) . '"><span class="gs-gris">Fiche du Guide PME</span><strong class="titre">' . self::e($f['titre']) . '</strong><span class="gs-gris">' . self::e($f['resume']) . '</span></a>' : ''; $l = '';
        foreach (array_slice(array_filter(Forum::liste(1, (int) $x['categorie_id'])['elements'], static fn($y) => $y['id'] !== $x['id']), 0, 3) as $y) { $l .= '<li><a href="' . esc_url(Site::lien('sujet', $y['id'], $y['titre'])) . '">' . self::e($y['titre']) . '</a><span class="mono">' . $y['reponses'] . ' rép.</span></li>'; }
        return '<section class="gs-loin" aria-labelledby="gs-loin-t"><h2 class="gs-loin-titre" id="gs-loin-t">Pour aller plus loin</h2>' . $h . ($l ? '<ul class="gs-autres">' . $l . '</ul>' : '') . '<a class="lien" href="' . self::url('forum') . '">Retour au forum</a></section>';
    }
}
