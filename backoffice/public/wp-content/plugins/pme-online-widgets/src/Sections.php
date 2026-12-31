<?php
declare(strict_types=1);
namespace PME\Widgets;
use PME\{Site, Temps};

/**
 * Sections du front V2. Le balisage est dans modeles/sections/<bloc>.html, avec quatre sortes de repères :
 *   {{cle|Libellé|Texte}}   texte modifiable dans Elementor, toujours échappé
 *   [[img|cle|Libellé|x.webp]]   photo modifiable   ·   [[ic|nom|classe]]   icône
 *   [[url|page|suite]]   adresse d'une page du site   ·   [[v|nom]]   donnée réelle, lue par Vivant
 *   [[si|visiteur]]…[[fin]]   partie réservée au visiteur ou au membre
 */
final class Sections {
    private static ?array $textes = null;
    private static function textes(): array { if (self::$textes === null) { self::$textes = []; foreach (glob(dirname(__DIR__) . '/modeles/sections/*.html') ?: [] as $f) { self::$textes[basename($f, '.html')] = (string) file_get_contents($f); } } return self::$textes; }
    static function existe(string $b): bool { return isset(self::textes()[$b]); }
    /** Première ligne de chaque modèle : <!-- titre | icône | page | données --> */
    static function blocs(): array {
        static $o = null; if ($o !== null) { return $o; } $o = [];
        foreach (self::textes() as $b => $t) {
            preg_match('/^<!--(.*?)-->/s', $t, $m); [$titre, $icone, $page, $services] = array_map('trim', array_pad(explode('|', $m[1] ?? ''), 4, '')); $champs = [];
            preg_match_all('/\{\{(\w+)\|([^|}]*)\|(.*?)\}\}|\[\[img\|(\w+)\|([^|\]]*)\|([^\]]*)\]\]/su', $t, $l, PREG_SET_ORDER);
            foreach ($l as $x) { if (($x[4] ?? '') !== '') { $champs[$x[4]] = [$x[5], 'image', '']; } else { $champs[$x[1]] ??= [$x[2], mb_strlen($x[3]) > 70 ? 'long' : 'texte', $x[3]]; } }
            $o[$b] = ['titre' => $titre, 'icone' => $icone ?: 'eicon-section', 'page' => $page, 'services' => $services ?: 'Textes et liens', 'droits' => 'Tout public', 'champs' => $champs];
        } return $o;
    }
    static function image(string $f): string { $d = wp_upload_dir(null, false); return esc_url($d['baseurl'] . '/site/' . $f); }
    static function rendre(string $b, array $s): string {
        $t = (string) preg_replace('/^<!--.*?-->\s*/s', '', self::textes()[$b]); $v = Site::visiteur();
        $t = (string) preg_replace_callback('/\[\[si\|(\w+)\]\](.*?)\[\[fin\]\]/s', static fn($m) => (Rendu::$editeur ? $m[1] === 'visiteur' : match ($m[1]) { 'visiteur' => !$v['connecte'], 'membre' => $v['connecte'], 'verifie' => $v['verifie'], default => false }) ? $m[2] : '', $t);
        return (string) preg_replace_callback('/\{\{(\w+)\|[^|}]*\|(.*?)\}\}|\[\[(\w+)\|(.*?)\]\]/su', static function (array $m) use ($s): string {
            if ($m[1] !== '') { return esc_html((string) ($s[$m[1]] ?? $m[2])); } $p = explode('|', $m[4]);
            return match ($m[3]) {
                'img' => ($u = is_array($s[$p[0]] ?? null) ? (string) ($s[$p[0]]['url'] ?? '') : '') !== '' ? esc_url($u) : self::image($p[2]),
                'ic' => Rendu::ic($p[0], $p[1] ?? ''), 'url' => esc_url(Site::url($p[0]) . html_entity_decode($p[1] ?? '', ENT_QUOTES)), 'v' => Vivant::lire($p[0], array_slice($p, 1)), default => '' };
        }, $t);
    }
}
