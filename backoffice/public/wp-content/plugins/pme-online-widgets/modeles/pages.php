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
    $compte = static fn(string $b): array => [$boite(['content_width' => 'full', 'flex_direction' => 'column', 'min_height' => ['unit' => 'vh', 'size' => 80], 'flex_justify_content' => 'center', 'padding' => $px(64, 16, 64, 16), 'css_classes' => 'pme-scene', 'background_background' => 'classic', 'background_color' => '#1C3041', 'background_image' => ($i = pme_media('bureaux.webp', 'Bureaux')) ? $i : null, 'background_position' => 'center center', 'background_size' => 'cover', 'background_overlay_background' => 'gradient', 'background_overlay_color' => '#1C3041E6', 'background_overlay_color_b' => '#89043D8C', 'background_overlay_gradient_angle' => ['unit' => 'deg', 'size' => 160], 'background_overlay_opacity' => ['unit' => 'px', 'size' => 1]], [$bloc($b)])];
    // Bandeau sombre des pages d'entrée, puis contenu. Les pages d'un membre ont le menu de son espace à gauche.
    $bandeau = static fn(string $t, string $x, array $plus = []): array => $boite(['padding' => $px(56, 32, 48, 32), 'padding_mobile' => $px(36, 16, 32, 16), 'css_classes' => 'pme-bandeau', 'background_background' => 'classic', 'background_color' => '#1C3041'] + $large, [$titre($t, 'h1', $taille(56, 44, 34)), $texte("<p>$x</p>", ['_margin' => $px(12, 0, 0, 0)]), ...$plus]);
    $ecart = ['flex_gap' => ['unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '24', 'isLinked' => true]];
    $corps = static fn(array $e): array => $boite($ecart + ['padding' => $px(40, 32, 72, 32), 'padding_mobile' => $px(24, 16, 48, 16)] + $large, $e);
    $espace = static fn(string $t, array $b): array => [$corps([$rang([$col(23, [$bloc('pme-espace-menu')]), $col(77, [...($t !== '' ? [$titre($t, 'h1', $taille(44, 38, 32))] : []), ...array_map(static fn($n) => $bloc($n), $b)], $ecart)])])];
    $carte = static fn(string $t, string $x, string $b, string $u): array => $col(50, [$titre($t, 'h2', $taille(24, 22, 21)), $texte("<p>$x</p>", ['_margin' => $px(8, 0, 20, 0)]), $bloc('button', ['text' => $b, 'link' => ['url' => $u, 'is_external' => '', 'nofollow' => '']])], ['css_classes' => 'pme-carte']);
    $qr = static function (string $t, array $l) use ($bloc): array { $o = []; foreach ($l as $q => $r) { $o[] = "$q\n$r"; } return $bloc('pme-questions', ['titre' => $t, 'questions' => implode("\n\n", $o)]); };
    // Sections pleine largeur reprises du front : une boîte Elementor par section, à déplacer ou retirer librement.
    $sections = static fn(string ...$l): array => array_map(static fn($n) => $boite(['content_width' => 'full', 'flex_direction' => 'column'], [$bloc("pme-$n")]), $l);
    return [
        'accueil' => ['PME-Online', $sections('accueil-heros', 'accueil-constat', 'accueil-usages', 'accueil-etapes', 'accueil-badge', 'accueil-apercu', 'espace-partenaire', 'accueil-questions', 'partenaire', 'accueil-final')],
        'annuaire' => ['Annuaire', [...$sections('annuaire-tete'),
            $boite(['padding' => $px(0, 32, 72, 32), 'padding_mobile' => $px(0, 16, 48, 16)] + $large, [
                $bloc('pme-annuaire-filtres'),
                $rang([$col(41, [$bloc('pme-annuaire-carte')]), $col(59, [$bloc('pme-annuaire-liste'), $bloc('pme-annuaire-inviter')], $ecart)], ['padding' => $px(24, 0, 0, 0)]),
            ]),
        ]],
        'entreprise' => ['Entreprise', [
            $boite(['content_width' => 'full', 'flex_direction' => 'column'], [$bloc('pme-fiche-identite')]),
            $boite(['padding' => $px(40, 32, 72, 32), 'padding_mobile' => $px(28, 16, 48, 16)] + $large, [$rang([$col(66, [$bloc('pme-fiche-details')]), $col(34, [$bloc('pme-fiche-actions'), $bloc('pme-fiche-membres')], $ecart)])]),
        ]],
        'connexion' => ['Connexion', $compte('pme-connexion')],
        'inscription' => ['Créer un compte', [$rang([$col(57.5, [$bloc('pme-inscription')], ['css_classes' => 'pme-inscrire', 'padding' => $px(56, 32, 64, 32), 'padding_mobile' => $px(32, 16, 40, 16)]), $col(42.5, [$bloc('pme-inscription-avantages')])], ['css_classes' => 'pme-scinde', 'flex_gap' => ['unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true]])]],
        'mot-de-passe' => ['Mot de passe oublié', $compte('pme-mot-de-passe')],
        'revendiquer' => ['Revendiquer une fiche', [$boite(['padding' => $px(56, 32, 72, 32), 'padding_mobile' => $px(32, 16, 48, 16)] + $large, [$bloc('pme-revendication')])]],
        'mon-entreprise' => ['Mon entreprise', $espace('', ['pme-rattachement'])],
        'mon-dossier' => ['Mon dossier', $espace('', ['pme-dossier'])],
        'mon-compte' => ['Mon compte', $espace('Mon compte', ['pme-profil', 'pme-securite', 'pme-preferences', 'pme-decisions', 'pme-confidentialite'])],
        'ma-fiche' => ['Fiche et équipe', $espace('Fiche et équipe', ['pme-fiche-edition', 'pme-equipe'])],
        'notifications' => ['Notifications', $espace('Notifications', ['pme-notifications'])],
        'messages' => ['Messages', [$corps([$titre('Messages', 'h1', $taille(44, 38, 32)), $bloc('pme-conversations')])]],
        'mes-devis' => ['Mes devis', $espace('Mes devis', ['pme-devis-liste'])],
        'mes-appels' => ["Mes appels d'offres", $espace("Mes appels d'offres", ['pme-appels-miens'])],
        'reseau' => ['Réseau', [...$sections('reseau-tete'), $corps([$rang([$col(70, [$bloc('pme-publier'), $bloc('pme-fil')], $ecart), $col(30, [$bloc('pme-relations'), $bloc('pme-reseau-rail')], $ecart)])])]],
        'forum' => ['Forum', [...$sections('forum-tete'), $boite(['padding' => $px(32, 32, 0, 32), 'padding_mobile' => $px(24, 16, 0, 16)] + $ecart + $large, [$bloc('pme-forum-categories'), $bloc('pme-forum-liste')]), ...$sections('forum-pied')]],
        'sujet' => ['Sujet du forum', $sections('forum-sujet')],
        'nouveau-sujet' => ['Nouveau sujet', [$corps([$titre('Ouvrir un sujet', 'h1', $taille(44, 38, 32)), $bloc('pme-forum-nouveau')])]],
        'signaler' => ['Signaler un contenu', [$corps([$titre('Signaler un contenu', 'h1', $taille(44, 38, 32)), $bloc('pme-signaler')])]],
        'opportunites' => ['Opportunités', $sections('opportunites-tete', 'opportunites-voies', 'partenaire-clair', 'opportunites-comment')],
        'devis' => ['Demander un devis', [...$sections('devis-tete'), $corps([$bloc('pme-devis-demande')]), ...$sections('devis-garanties')]],
        'appels-d-offres' => ["Appels d'offres", [...$sections('appels-tete'), $corps([$bloc('pme-appels-liste')]), ...$sections('partenaire-clair')]],
        'appel-d-offres' => ["Appel d'offres", [$corps([$bloc('pme-appel-detail')])]],
        'publier-un-appel' => ["Publier un appel d'offres", [$corps([$titre("Publier un appel d'offres", 'h1', $taille(44, 38, 32)), $bloc('pme-appel-publier')])]],
        'ressources' => ['Ressources', $sections('ressources-tete', 'ressources-portes', 'partenaire-clair', 'ressources-themes', 'ressources-parcours', 'ressources-bibliotheque', 'ressources-calcul')],
        'guide' => ['Guide PME', $sections('guide-liste', 'guide-parcours', 'guide-forum')],
        'fiche-guide' => ['Fiche du guide', $sections('guide-fiche')],
        'academie' => ['Académie', $sections('academie-tete', 'academie-etapes', 'academie-parcours', 'academie-liste')],
        'cours' => ['Cours', $sections('cours')],
        'blog' => ['Blog', $sections('blog', 'partenaire-blog')],
        'questions-frequentes' => ['Questions fréquentes', $sections('faq')],
    ];
};
