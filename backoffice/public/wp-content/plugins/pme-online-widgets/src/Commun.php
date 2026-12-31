<?php
declare(strict_types=1);
namespace PME\Widgets;
use PME\{Refus, Site, Temps};

/** Briques communes aux blocs de l'espace membre : accès, listes, champs, boutons. Aucune règle de droit ici : l'API et les services décident. */
abstract class Commun {
    private static int $rang = 0;
    protected static function e(mixed $v): string { return esc_html((string) $v); }
    protected static function apercu(): bool { return Rendu::$editeur; }
    protected static function url(string $p, array $q = []): string { return esc_url(Site::url($p) . ($q ? '?' . http_build_query($q) : '')); }
    /** Chemin sans le domaine, pour la page à ouvrir après une action. */
    protected static function chemin(string $p, string $suite = ''): string { return wp_parse_url(Site::url($p), PHP_URL_PATH) . $suite; }
    protected static function lu(string $k, int $max = 80): string { return !self::apercu() && is_string($_GET[$k] ?? null) ? trim(mb_substr(sanitize_text_field(wp_unslash($_GET[$k])), 0, $max)) : ''; }
    protected static function num(string $k): int { $v = self::lu($k, 15); return ctype_digit($v) ? (int) $v : 0; }
    protected static function page(): int { return max(1, min(100000, self::num('pg'))); }
    protected static function id(): string { return 'pme-x' . ++self::$rang; }
    protected static function h2(string $t, string $id = ''): string { return $t === '' ? '' : '<h2 class="pme-h2"' . ($id ? " id=\"$id\"" : '') . '>' . self::e($t) . '</h2>'; }
    protected static function p(string $t): string { return $t === '' ? '' : '<p class="muet">' . self::e($t) . '</p>'; }
    protected static function texte(?string $t): string { return '<div class="px-texte">' . wpautop(esc_html((string) $t)) . '</div>'; }
    protected static function quand(?string $iso, string $f = 'd/m/Y à H:i'): string { return $iso ? '<time datetime="' . esc_attr($iso) . '">' . self::e(wp_date($f, (int) strtotime(str_contains($iso, 'T') ? $iso : $iso . ' UTC'))) . '</time>' : ''; }
    protected static function euros(mixed $c): string { return number_format((int) $c / 100, (int) $c % 100 ? 2 : 0, ',', "\u{202f}") . "\u{a0}€"; }
    protected static function bouton(string $t, string $url, string $classe = 'btn-action'): string { return '<a class="btn ' . $classe . '" href="' . $url . '">' . self::e($t) . '</a>'; }
    protected static function rangee(string ...$b): string { $b = array_filter($b); return $b ? '<div class="gve-actions">' . implode('', $b) . '</div>' : ''; }
    protected static function etat(string $t, string $g = ''): string { return '<span class="etat' . ($g ? " etat-$g" : '') . '">' . self::e($t) . '</span>'; }
    protected static function vide(string $t, string $x = '', string $actions = ''): string { return '<div class="px-vide"><p><strong>' . self::e($t) . '</strong></p>' . self::p($x) . $actions . '</div>'; }

    /** Ce qui manque au visiteur pour utiliser ce bloc, avec le moyen d'y remédier. Vide : la voie est libre. */
    protected static function porte(string $niveau, string $quoi): string {
        if (self::apercu()) { return ''; } $v = Site::visiteur();
        if (!$v['connecte']) { $r = (string) ($_SERVER['REQUEST_URI'] ?? '/'); return self::vide('Connectez-vous pour ' . $quoi . '.', 'Le compte est gratuit.', self::rangee(self::bouton('Se connecter', esc_url(Site::url('connexion') . '?retour=' . rawurlencode($r))), self::bouton('Créer un compte', self::url('inscription'), 'btn-contour'))); }
        if ($niveau !== 'connecte' && !$v['actif']) { return self::vide('Votre compte est suspendu.', 'Vous pouvez lire la décision et déposer un recours.', self::rangee(self::bouton('Voir la décision', self::url('compte') . '#decisions'))); }
        if ($niveau === 'verifie' && !$v['verifie']) { return self::vide('Il faut une entreprise vérifiée pour ' . $quoi . '.', 'Le badge bleu est gratuit. Il demande un justificatif.', self::rangee(self::bouton('Faire vérifier mon entreprise', self::url('mon-entreprise')))); }
        return '';
    }
    /** Personne et entreprise. Les noms abrégés viennent du service, pas d'ici. */
    protected static function auteur(?array $a, string $sous = ''): string {
        $n = $a['nom'] ?? 'Ancien membre'; $e = $a['entreprise'] ?? null;
        return '<div class="px-auteur"><span class="avatar" aria-hidden="true">' . self::e(Rendu::initiales($n)) . '</span><div><strong>' . self::e($n) . '</strong><span class="muet">' . ($e ? '<a href="' . esc_url(Site::lienFiche($e)) . '">' . self::e($e['nom']) . '</a>' . ($e['verifiee'] ? ' ' . Rendu::sceau() : '') : '') . ($e && $sous !== '' ? ' · ' : '') . $sous . '</span></div></div>';
    }
    /** @param array{type?:string, valeur?:mixed, max?:int, min?:int, aide?:string, libre?:bool, ac?:string, hors?:bool, attr?:string} $o */
    protected static function saisie(string $nom, string $label, array $o = []): string {
        $i = self::id(); $t = $o['type'] ?? 'text'; $v = (string) ($o['valeur'] ?? ''); $a = ' id="' . $i . '" name="' . $nom . '" maxlength="' . ($o['max'] ?? 160) . '"' . (isset($o['min']) ? ' minlength="' . $o['min'] . '"' : '') . (empty($o['libre']) ? ' required' : '') . (isset($o['aide']) ? " aria-describedby=\"$i-a\"" : '') . (empty($o['hors']) ? '' : ' data-hors') . (isset($o['attr']) ? ' ' . $o['attr'] : '');
        $c = $t === 'long' || $t === 'lignes' ? '<textarea class="saisie" rows="' . ($t === 'lignes' ? 4 : 6) . '"' . $a . ($t === 'lignes' ? ' data-type="lignes"' : '') . '>' . esc_textarea($v) . '</textarea>'
            : '<input class="saisie" type="' . $t . '" autocomplete="' . ($o['ac'] ?? 'off') . '"' . $a . ($t === 'password' ? '' : ' value="' . esc_attr($v) . '"') . '>';
        if ($t === 'password') { $c = '<div class="pme-secret">' . $c . '<button type="button" class="pme-voir" data-pme-voir="' . $i . '" aria-pressed="false">Afficher</button></div>'; }
        return '<div class="champ"><label for="' . $i . '">' . self::e($label) . (empty($o['libre']) || $t === 'search' ? '' : ' <span class="px-libre">(facultatif)</span>') . '</label>' . $c . (isset($o['aide']) ? "<p class=\"aide\" id=\"$i-a\">" . self::e($o['aide']) . '</p>' : '') . '</div>';
    }
    protected static function liste(string $nom, string $label, array $choix, mixed $v = '', string $tous = ''): string {
        $i = self::id(); $h = $tous === '' ? '' : '<option value="">' . self::e($tous) . '</option>'; foreach ($choix as $k => $t) { $h .= '<option value="' . esc_attr((string) $k) . '"' . ((string) $k === (string) $v ? ' selected' : '') . '>' . self::e($t) . '</option>'; }
        return '<div class="champ"><label for="' . $i . '">' . self::e($label) . '</label><select class="saisie" id="' . $i . '" name="' . $nom . '"' . ($tous === '' || $tous === 'Choisir' ? ' required' : '') . '>' . $h . '</select></div>';
    }
    protected static function coche(string $nom, string $label, bool $oui, string $aide = '', string $attr = ''): string { return '<label class="case"><input type="checkbox" name="' . $nom . '"' . ($attr ? " $attr" : ' value="1"') . ($oui ? ' checked' : '') . '><span>' . self::e($label) . ($aide !== '' ? '<small class="aide">' . self::e($aide) . '</small>' : '') . '</span></label>'; }
    protected static function depot(string $usage, string $label): string { $i = self::id(); return '<div class="champ"><label for="' . $i . '">' . self::e($label) . ' <span class="px-libre">(facultatif)</span></label><input class="saisie pme-fichier" id="' . $i . '" name="fichier_id" type="file" accept=".pdf,.jpg,.jpeg,.png" data-usage="' . $usage . '" aria-describedby="' . $i . '-a"><p class="aide" id="' . $i . '-a">Un fichier PDF, JPG ou PNG, 8 Mo au plus. Il est contrôlé avant de pouvoir être ouvert.</p></div>'; }
    /** Formulaire envoyé à l'API : les noms des champs sont ceux de l'API. $suite : page ouverte ensuite, « {id} » est remplacé. Sans suite ni message, la page est rechargée. */
    protected static function form(string $methode, string $chemin, string $dedans, string $bouton, array $o = []): string {
        return Rendu::formulaire($o['genre'] ?? 'api', $dedans, $bouton, array_filter(['methode' => $methode, 'chemin' => $chemin, 'suite' => $o['suite'] ?? '', 'succes' => $o['succes'] ?? '', 'brouillon' => $o['brouillon'] ?? '', 'version' => $o['version'] ?? ''], static fn($x) => $x !== ''), $o['plus'] ?? '');
    }
    /** Bouton qui appelle l'API. $confirme : texte affiché au premier clic, l'action part au second. */
    protected static function action(string $t, string $methode, string $chemin, ?array $corps = null, string $confirme = '', string $classe = 'btn-contour', string $suite = '', string $pour = ''): string {
        return '<button class="btn ' . $classe . ' btn-petit" type="button" data-pme-appel="' . $methode . ' ' . esc_attr($chemin) . '"' . ($corps !== null ? ' data-corps="' . esc_attr((string) wp_json_encode($corps)) . '"' : '') . ($confirme !== '' ? ' data-confirme="' . esc_attr($confirme) . '"' : '') . ($suite !== '' ? ' data-suite="' . esc_attr($suite) . '"' : '') . (self::apercu() ? ' disabled' : '') . '>' . self::e($t) . ($pour !== '' ? '<span class="sr"> : ' . self::e($pour) . '</span>' : '') . '</button>';
    }
    protected static function erreur(): string { return '<p class="pme-avis pme-avis-erreur" role="alert" data-pme-erreur hidden></p>'; }
    protected static function pages(array $r, string $base, array $q = [], string $ancre = ''): string {
        if ($r['pages'] < 2) { return ''; } $u = static fn(int $n) => esc_url($base . '?' . http_build_query($q + ['pg' => $n]) . $ancre); $p = $r['page'];
        return '<nav class="ga-pages" aria-label="Pages">' . ($p > 1 ? '<a class="btn btn-contour btn-petit px-gauche" href="' . $u($p - 1) . '">Page précédente</a>' : '') . '<span>Page ' . $p . ' sur ' . $r['pages'] . '</span>' . ($p < $r['pages'] ? '<a class="btn btn-contour btn-petit" href="' . $u($p + 1) . '">Page suivante</a>' : '') . '</nav>';
    }
    /** Onglets en liens : chaque vue a son adresse. */
    protected static function onglets(string $label, array $l, string $actif): string { $h = '<nav class="px-onglets" aria-label="' . esc_attr($label) . '">'; foreach ($l as $k => [$t, $u]) { $h .= '<a href="' . esc_url($u) . '"' . ((string) $k === $actif ? ' aria-current="page"' : '') . '>' . self::e($t) . '</a>'; } return $h . '</nav>'; }
    protected static function piece(int $id): string { if (!$id || !($f = Site::piece($id))) { return ''; } return $f['pret'] ? '<button class="btn btn-contour btn-petit" type="button" data-pme-piece="' . $id . '" data-nom="' . esc_attr($f['nom']) . '">Télécharger ' . self::e($f['nom']) . '</button>' : '<p class="muet">' . self::e($f['nom']) . '</p>'; }
    protected static function signaler(string $objet, int $id): string { return '<a class="px-discret" href="' . self::url('signaler', ['objet' => $objet, 'id' => $id]) . '">Signaler<span class="sr"> ce contenu</span></a>'; }
    protected static function faux(string $n = 'Alice Exemple'): array { return ['id' => 0, 'nom' => $n, 'entreprise' => ['id' => 0, 'nom' => 'Atelier Exemple', 'verifiee' => true]]; }
    protected static function iso(): string { return gmdate('Y-m-d\TH:i:s\Z', time() - 7200); }
}
