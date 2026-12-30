<?php
/** Pages de départ, au format Elementor. Posées une seule fois : ensuite, elles se modifient dans Elementor et ne sont jamais remplacées. */
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }
return static function (array $img): array {
    $id = static function (): string { static $n = 0; return substr(md5('pme-modele-' . ++$n), 0, 7); };
    $px = static fn(int $h, int $d, int $b, int $g): array => ['unit' => 'px', 'top' => (string) $h, 'right' => (string) $d, 'bottom' => (string) $b, 'left' => (string) $g, 'isLinked' => false];
    $boite = static fn(array $s, array $e, bool $dedans = false): array => ['id' => $id(), 'elType' => 'container', 'isInner' => $dedans, 'settings' => $s + ['flex_gap' => ['unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true], 'padding' => $px(0, 0, 0, 0)], 'elements' => $e];
    $bloc = static fn(string $t, array $s = []): array => ['id' => $id(), 'elType' => 'widget', 'widgetType' => $t, 'settings' => $s, 'elements' => []];
    $titre = static fn(string $t, string $n, array $s = []): array => $bloc('heading', ['title' => $t, 'header_size' => $n] + $s);
    $texte = static fn(string $h, array $s = []): array => $bloc('text-editor', ['editor' => $h] + $s);
    $taille = static fn(int $g, int $t, int $m): array => ['typography_typography' => 'custom', 'typography_font_size' => ['unit' => 'px', 'size' => $g], 'typography_font_size_tablet' => ['unit' => 'px', 'size' => $t], 'typography_font_size_mobile' => ['unit' => 'px', 'size' => $m]];
    $l = ['unit' => 'px', 'size' => 1240]; $large = ['content_width' => 'boxed', 'boxed_width' => $l, 'flex_direction' => 'column', 'padding_tablet' => $px(0, 32, 0, 32), 'padding_mobile' => $px(0, 16, 0, 16)];
    $col = static fn(float $p, array $e, array $s = []): array => $boite(['content_width' => 'full', 'width' => ['unit' => '%', 'size' => $p], 'width_tablet' => ['unit' => '%', 'size' => 100], 'width_mobile' => ['unit' => '%', 'size' => 100], 'flex_direction' => 'column'] + $s, $e, true);
    $rang = static fn(array $e, array $s = []): array => $boite(['content_width' => 'full', 'flex_direction' => 'row', 'flex_direction_tablet' => 'column', 'flex_direction_mobile' => 'column', 'flex_gap' => ['unit' => 'px', 'size' => 32, 'column' => '32', 'row' => '32', 'isLinked' => true], 'flex_wrap' => 'nowrap'] + $s, $e, true);
    $etape = static fn(string $n, string $t, string $x): array => $col(33.33, [$titre($n . '. ' . $t, 'h3', $taille(22, 22, 20) + ['_margin' => $px(0, 0, 8, 0)]), $texte("<p>$x</p>")]);
    $fond = $img ? ['background_background' => 'classic', 'background_color' => '#1C3041', 'background_image' => $img, 'background_position' => 'center center', 'background_size' => 'cover', 'background_overlay_background' => 'gradient', 'background_overlay_color' => '#1C3041', 'background_overlay_color_b' => '#1C304199', 'background_overlay_gradient_angle' => ['unit' => 'deg', 'size' => 100], 'background_overlay_opacity' => ['unit' => 'px', 'size' => .93]] : ['background_background' => 'classic', 'background_color' => '#1C3041'];
    $compte = static fn(string $b): array => [$boite(['content_width' => 'full', 'flex_direction' => 'column', 'min_height' => ['unit' => 'vh', 'size' => 80], 'flex_justify_content' => 'center', 'padding' => $px(64, 16, 64, 16), 'css_classes' => 'pme-scene'] + $fond, [$bloc($b)])];
    return [
        'accueil' => ['PME-Online', [
            $boite(['min_height' => ['unit' => 'vh', 'size' => 88], 'flex_justify_content' => 'center', 'padding' => $px(96, 32, 96, 32), 'padding_mobile' => $px(56, 16, 56, 16), 'css_classes' => 'pme-heros'] + $large + $fond, [
                $titre("Trouver une PME. <em>Savoir qu'elle existe.</em> Lui écrire.", 'h1', $taille(96, 64, 44) + ['_element_width' => 'initial', '_element_custom_width' => ['unit' => 'px', 'size' => 960], '_element_custom_width_mobile' => ['unit' => '%', 'size' => 100]]),
                $texte("<p>PME-Online réunit les petites et moyennes entreprises dans un annuaire relié au registre public, avec un badge bleu qui prouve qui est qui.</p>", ['_margin' => $px(28, 0, 36, 0)] + $taille(19, 18, 17)),
                $bloc('pme-recherche'),
            ]),
            $boite(['padding' => $px(112, 32, 104, 32), 'padding_mobile' => $px(64, 16, 56, 16)] + $large, [
                $titre('Votre entreprise y est peut-être déjà.', 'h2', $taille(52, 42, 32) + ['_margin' => $px(0, 0, 40, 0)]),
                $rang([$etape('1', 'Trouvez sa fiche', "Cherchez par nom, métier ou ville. Les fiches viennent du registre."), $etape('2', 'Revendiquez-la', "Déposez un justificatif. Il est chiffré et vu seulement par l'équipe de vérification."), $etape('3', 'Obtenez le badge', "Après contrôle, la fiche affiche le badge bleu. Il est gratuit et ne s'achète pas.")]),
                $bloc('button', ['text' => "Ouvrir l'annuaire", 'link' => ['url' => '/annuaire/', 'is_external' => '', 'nofollow' => ''], '_margin' => $px(40, 0, 0, 0)]),
            ]),
        ]],
        'annuaire' => ['Annuaire', [
            $boite(['padding' => $px(56, 32, 24, 32), 'padding_mobile' => $px(32, 16, 16, 16)] + $large, [$titre('Annuaire des PME', 'h1', $taille(60, 48, 38)), $texte('<p>Filtrez par métier, par région ou par taille. Le badge bleu signale les entreprises vérifiées.</p>', ['_margin' => $px(12, 0, 0, 0)])]),
            $boite(['padding' => $px(0, 32, 72, 32), 'padding_mobile' => $px(0, 16, 48, 16)] + $large, [
                $bloc('pme-annuaire-filtres'),
                $rang([$col(63, [$bloc('pme-annuaire-liste')]), $col(37, [$bloc('pme-annuaire-carte')])], ['padding' => $px(24, 0, 0, 0)]),
            ]),
        ]],
        'entreprise' => ['Entreprise', [
            $boite(['content_width' => 'full', 'flex_direction' => 'column'], [$bloc('pme-fiche-identite')]),
            $boite(['padding' => $px(40, 32, 72, 32), 'padding_mobile' => $px(28, 16, 48, 16)] + $large, [$rang([$col(66, [$bloc('pme-fiche-details')]), $col(34, [$bloc('pme-fiche-actions')])])]),
        ]],
        'connexion' => ['Connexion', $compte('pme-connexion')],
        'inscription' => ['Créer un compte', $compte('pme-inscription')],
        'mot-de-passe' => ['Mot de passe oublié', $compte('pme-mot-de-passe')],
        'revendiquer' => ['Revendiquer une fiche', [$boite(['padding' => $px(56, 32, 72, 32), 'padding_mobile' => $px(32, 16, 48, 16)] + $large, [$bloc('pme-revendication')])]],
        'mon-entreprise' => ['Mon entreprise', [$boite(['padding' => $px(56, 32, 72, 32), 'padding_mobile' => $px(32, 16, 48, 16)] + $large, [$bloc('pme-rattachement')])]],
        'mon-dossier' => ['Mon dossier', [$boite(['padding' => $px(56, 32, 72, 32), 'padding_mobile' => $px(32, 16, 48, 16)] + $large, [$bloc('pme-dossier')])]],
    ];
};
