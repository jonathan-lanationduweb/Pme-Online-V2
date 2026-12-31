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
    // Bandeau sombre des pages d'entrée, puis contenu. Les pages d'un membre ont le menu de son espace à gauche.
    $bandeau = static fn(string $t, string $x, array $plus = []): array => $boite(['padding' => $px(56, 32, 48, 32), 'padding_mobile' => $px(36, 16, 32, 16), 'css_classes' => 'pme-bandeau', 'background_background' => 'classic', 'background_color' => '#1C3041'] + $large, [$titre($t, 'h1', $taille(56, 44, 34)), $texte("<p>$x</p>", ['_margin' => $px(12, 0, 0, 0)]), ...$plus]);
    $ecart = ['flex_gap' => ['unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '24', 'isLinked' => true]];
    $corps = static fn(array $e): array => $boite($ecart + ['padding' => $px(40, 32, 72, 32), 'padding_mobile' => $px(24, 16, 48, 16)] + $large, $e);
    $espace = static fn(string $t, array $b): array => [$corps([$rang([$col(23, [$bloc('pme-espace-menu')]), $col(77, [...($t !== '' ? [$titre($t, 'h1', $taille(44, 38, 32))] : []), ...array_map(static fn($n) => $bloc($n), $b)], $ecart)])])];
    $carte = static fn(string $t, string $x, string $b, string $u): array => $col(50, [$titre($t, 'h2', $taille(24, 22, 21)), $texte("<p>$x</p>", ['_margin' => $px(8, 0, 20, 0)]), $bloc('button', ['text' => $b, 'link' => ['url' => $u, 'is_external' => '', 'nofollow' => '']])], ['css_classes' => 'pme-carte']);
    $qr = static function (string $t, array $l) use ($bloc): array { $o = []; foreach ($l as $q => $r) { $o[] = "$q\n$r"; } return $bloc('pme-questions', ['titre' => $t, 'questions' => implode("\n\n", $o)]); };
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
            $boite(['padding' => $px(40, 32, 72, 32), 'padding_mobile' => $px(28, 16, 48, 16)] + $large, [$rang([$col(66, [$bloc('pme-fiche-details')]), $col(34, [$bloc('pme-fiche-actions'), $bloc('pme-fiche-membres')], $ecart)])]),
        ]],
        'connexion' => ['Connexion', $compte('pme-connexion')],
        'inscription' => ['Créer un compte', $compte('pme-inscription')],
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
        'reseau' => ['Réseau', [$bandeau('Votre réseau', 'Les publications des entreprises vérifiées, et les personnes avec qui vous travaillez.'), $corps([$rang([$col(66, [$bloc('pme-publier'), $bloc('pme-fil')], $ecart), $col(34, [$bloc('pme-relations')])])])]],
        'forum' => ['Forum', [$bandeau('Forum des dirigeants', 'Des questions de terrain, des réponses signées par des entreprises vérifiées. La lecture est ouverte à tous.'), $corps([$rang([$col(27, [$bloc('pme-forum-categories')]), $col(73, [$bloc('pme-forum-liste')])])])]],
        'sujet' => ['Sujet du forum', [$corps([$bloc('pme-forum-sujet')])]],
        'nouveau-sujet' => ['Nouveau sujet', [$corps([$titre('Ouvrir un sujet', 'h1', $taille(44, 38, 32)), $bloc('pme-forum-nouveau')])]],
        'signaler' => ['Signaler un contenu', [$corps([$titre('Signaler un contenu', 'h1', $taille(44, 38, 32)), $bloc('pme-signaler')])]],
        'opportunites' => ['Opportunités', [$bandeau('Trouver du travail ou un prestataire', "Décrivez un besoin, comparez les réponses, ou répondez aux appels d'offres d'autres entreprises."), $corps([
            $rang([$carte('Demander un devis', "Décrivez votre besoin une seule fois et envoyez-le à cinq entreprises vérifiées au plus.", 'Demander un devis', '/devis/'), $carte('Suivre mes devis', 'Retrouvez vos demandes, comparez les réponses et choisissez une entreprise.', 'Voir mes devis', '/mes-devis/')]),
            $rang([$carte("Répondre à un appel d'offres", "Consultez les besoins publiés par des entreprises vérifiées et envoyez votre proposition.", "Voir les appels d'offres", '/appels-d-offres/'), $carte("Publier un appel d'offres", "Présentez votre besoin et recevez les réponses au même endroit. Une entreprise vérifiée est demandée.", 'Publier', '/publier-un-appel/')]),
        ])]],
        'devis' => ['Demander un devis', [$corps([$titre('Demander un devis', 'h1', $taille(44, 38, 32)), $bloc('pme-devis-demande')])]],
        'appels-d-offres' => ["Appels d'offres", [$bandeau("Appels d'offres", 'Des besoins publiés par des entreprises vérifiées, avec une date limite de réponse.'), $corps([$bloc('pme-appels-liste')])]],
        'appel-d-offres' => ["Appel d'offres", [$corps([$bloc('pme-appel-detail')])]],
        'publier-un-appel' => ["Publier un appel d'offres", [$corps([$titre("Publier un appel d'offres", 'h1', $taille(44, 38, 32)), $bloc('pme-appel-publier')])]],
        'ressources' => ['Ressources', [$bandeau('Ressources pour les dirigeants', 'Des fiches, des cours et les réponses aux questions courantes.'), $corps([
            $rang([$carte('Guide PME', 'Des fiches pratiques, avec leur date de vérification et leurs sources.', 'Ouvrir le guide', '/guide/'), $carte('Académie', 'Des cours découpés en modules. Votre progression est gardée dans votre compte.', 'Voir les cours', '/academie/')]),
            $rang([$carte('Blog', "Les actualités et les articles de l'équipe PME-Online.", 'Lire le blog', '/blog/'), $carte('Questions fréquentes', 'Le compte, le badge bleu, les devis, le forum et vos données.', 'Lire les réponses', '/questions-frequentes/')]),
        ])]],
        'guide' => ['Guide PME', [$bandeau('Le guide PME', "Des fiches courtes et datées pour les décisions de dirigeant."), $corps([$bloc('pme-guide-liste')])]],
        'fiche-guide' => ['Fiche du guide', [$corps([$bloc('pme-guide-fiche')])]],
        'academie' => ['Académie', [$bandeau('Académie', 'Des cours à suivre à votre rythme. Vous reprenez où vous étiez.'), $corps([$bloc('pme-academie-liste')])]],
        'cours' => ['Cours', [$corps([$bloc('pme-cours')])]],
        'blog' => ['Blog', [$bandeau('Le blog', 'Actualités et conseils pour les dirigeants.'), $corps([$bloc('pme-blog')])]],
        'questions-frequentes' => ['Questions fréquentes', [$bandeau('Questions fréquentes', 'Les réponses courtes aux questions que posent les dirigeants.'), $corps([
            $qr('Compte', ['Comment créer un compte ?' => "Indiquez votre adresse e-mail et ouvrez le lien reçu. Vous choisissez ensuite votre mot de passe. Le compte est gratuit et personnel.", 'Que puis-je faire sans badge bleu ?' => "Lire l'annuaire, le forum et le guide, demander des devis et écrire à une entreprise vérifiée. Publier, répondre au forum ou à un appel d'offres demande une entreprise vérifiée.", 'Comment supprimer mon compte ?' => "Dans « Mon compte », rubrique « Supprimer mon compte ». Vous pouvez télécharger vos données avant."]),
            $qr('Badge bleu', ['Que prouve le badge bleu ?' => "L'entreprise existe et la personne qui gère sa fiche a le droit de la représenter. Il ne dit rien de la qualité du travail.", 'Comment prouver que je représente mon entreprise ?' => "Vous choisissez une méthode et déposez un justificatif. Il est chiffré et vu seulement par l'équipe de vérification.", 'Le badge est-il payant ?' => "Non. Il est gratuit et ne s'achète pas."]),
            $qr("Devis et appels d'offres", ['À combien d\'entreprises puis-je envoyer ma demande ?' => 'Cinq au plus, toutes vérifiées. Elles seules voient votre demande.', "S'agit-il de marchés publics ?" => "Non. Ce sont des appels d'offres privés, publiés par des entreprises vérifiées.", 'Puis-je modifier ma réponse ?' => "À un appel d'offres, oui, jusqu'à la date limite et tant qu'elle n'est pas présélectionnée. Une réponse à un devis ne se modifie plus."]),
            $qr('Forum et messages', ['Pourquoi seules les entreprises vérifiées publient-elles ?' => "Pour que chaque réponse vienne d'une personne dont l'entreprise est connue.", 'Mon nom est-il visible ?' => "Les visiteurs voient votre prénom et une initiale. Vous pouvez afficher votre nom complet dans « Mon compte ».", 'Que faire face à un contenu abusif ?' => "Utilisez « Signaler » sous le contenu. L'équipe l'examine et vous informe de la suite.", 'Puis-je bloquer une personne ?' => 'Oui, depuis une conversation ou une publication. Vous pouvez la débloquer dans « Mon compte ».']),
        ])]],
    ];
};
