<?php
/** Thème, extensions, menu et pages de départ. Appelé par installer.php et par le jeu de test. Une page modifiée dans WordPress ou Elementor n'est jamais remplacée. */
declare(strict_types=1);
function pme_site(): void {
    require_once ABSPATH . 'wp-admin/includes/plugin.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
    if (get_option('stylesheet') !== 'pme-online') { switch_theme('pme-online'); }
    foreach (['elementor_allow_tracking' => 'no', 'elementor_tracker_notice' => '1', 'elementor_onboarded' => '1', 'elementor_cpt_support' => ['page'], 'elementor_disable_color_schemes' => 'yes', 'elementor_disable_typography_schemes' => 'yes', 'elementor_google_font' => '0', 'elementor_css_print_method' => 'internal', 'elementor_element_cache_ttl' => 'disable', 'elementor_load_fa4_shim' => '', 'elementor_lazy_load_background_images' => '0'] as $k => $v) { if (get_option($k) !== $v) { update_option($k, $v); } }
    // Avatars coupés : WordPress enverrait l'empreinte des e-mails à Gravatar. Posé une seule fois, modifiable dans Réglages > Commentaires.
    if (!get_option('pme_avatars_regles')) { update_option('show_avatars', '0'); update_option('pme_avatars_regles', '1', false); }
    // Elementor réservé aux responsables et à la mise en page. Posé une seule fois : le réglage reste modifiable dans Elementor > Rôles.
    if (get_option('elementor_exclude_user_roles') === false) { update_option('elementor_exclude_user_roles', ['editor', 'author', 'contributor']); }
    foreach (['elementor/elementor.php', 'pme-online-widgets/pme-online-widgets.php'] as $p) { if (is_file(WP_PLUGIN_DIR . "/$p") && !is_plugin_active($p)) { $r = activate_plugin($p, '', false, true); echo is_wp_error($r) ? "$p : " . $r->get_error_message() . "\n" : "Extension activée : $p\n"; } }
    if (class_exists('Elementor\Core\Kits\Manager') && !get_post((int) get_option('elementor_active_kit'))) { delete_option('elementor_active_kit'); Elementor\Core\Kits\Manager::create_default_kit(); }
    $f = WP_PLUGIN_DIR . '/pme-online-widgets/modeles/pages.php'; $image = pme_media('heros.webp', 'Atelier'); foreach (['etabli' => 'Établi de menuisier', 'entrepot' => 'Entrepôt', 'forum' => 'Échange entre dirigeants', 'metallerie' => 'Atelier de métallerie', 'boulangerie' => 'Boulangerie', 'bureaux' => 'Bureaux', 'juridique' => 'Dossier et contrat', 'numerique' => 'Travail sur ordinateur', 'devis' => 'Plans et devis', 'petitdej' => 'Petit-déjeuner professionnel'] as $k => $t) { pme_media("$k.webp", $t); } $n = $maj = 0; $ids = [];
    foreach ((require $f)($image) as $nom => [$titre, $contenu]) {
        if ($x = get_page_by_path($nom)) {
            $ids[$nom] = $x->ID; $neuf = (string) wp_json_encode($contenu); $la = (string) get_post_meta($x->ID, '_elementor_data', true);
            // Page de départ jamais retouchée : elle suit le modèle. Le moindre enregistrement la rend définitive ; ouvrir l'éditeur sans enregistrer ne compte pas.
            if ($la !== '' && $la !== $neuf && $x->post_modified_gmt === $x->post_date_gmt && !array_filter(wp_get_post_revisions($x->ID), static fn($r) => !wp_is_post_autosave($r))) { update_post_meta($x->ID, '_elementor_data', wp_slash($neuf)); delete_post_meta($x->ID, '_elementor_css'); $maj++; }
            continue;
        }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $nom, 'post_title' => $titre], true); if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); } $ids[$nom] = $id; $n++;
        foreach (['_elementor_edit_mode' => 'builder', '_elementor_template_type' => 'wp-page', '_elementor_version' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '4.4.5', '_elementor_data' => wp_slash((string) wp_json_encode($contenu))] as $k => $v) { update_post_meta($id, $k, $v); }
    }
    if ($n) { echo "Pages créées : $n\n"; } if ($maj) { echo "Pages de départ mises à jour : $maj\n"; }
    if (get_option('show_on_front') !== 'page' || get_post_type((int) get_option('page_on_front') ?: -1) !== 'page') { update_option('show_on_front', 'page'); update_option('page_on_front', $ids['accueil']); }
    $lieux = (array) get_theme_mod('nav_menu_locations', []); $sain = static fn($l) => !empty($lieux[$l]) && wp_get_nav_menu_items((int) $lieux[$l]);
    // Menu de départ encore intact : il suit la nouvelle version. Un menu modifié n'est plus touché.
    $origine = ['principal' => [['annuaire' => 'Annuaire'], ['annuaire' => 'Annuaire', 'reseau' => 'Réseau', 'forum' => 'Forum', 'opportunites' => 'Opportunités', 'ressources' => 'Ressources']], 'pied' => [['annuaire' => 'Annuaire', 'inscription' => 'Créer un compte', 'connexion' => 'Connexion'], ['annuaire' => 'Annuaire', 'forum' => 'Forum', 'appels-d-offres' => "Appels d'offres", 'guide' => 'Guide PME', 'academie' => 'Académie', 'blog' => 'Blog', 'questions-frequentes' => 'Questions fréquentes', 'inscription' => 'Créer un compte', 'connexion' => 'Connexion']], 'pied-ressources' => []];
    $intact = static function (string $l) use ($lieux, $origine, $ids): bool { $a = array_values(array_map(static fn($i) => [(int) $i->object_id, str_replace('’', "'", html_entity_decode($i->title, ENT_QUOTES))], wp_get_nav_menu_items((int) $lieux[$l]) ?: [])); foreach ($origine[$l] as $o) { $b = []; foreach ($o as $p => $t) { $b[] = [(int) $ids[$p], $t]; } if ($a === $b) { return true; } } return false; };
    // Entrée : page => titre, ou page => [titre, sous-liens]. Sous-lien : page => [titre, description].
    $menus = ['principal' => ['Menu principal', ['annuaire' => 'Annuaire', 'reseau' => 'Réseau', 'forum' => 'Forum',
            'opportunites' => ['Opportunités', ['opportunites' => ["Vue d'ensemble", "Devis et appels d'offres en un coup d'œil"], 'devis' => ['Demander un devis', ''], 'mes-devis' => ['Mes devis', ''], 'appels-d-offres' => ["Appels d'offres", ''], 'publier-un-appel' => ["Publier un appel d'offres", '']]],
            'ressources' => ['Ressources', ['ressources' => ["Vue d'ensemble", "Tout le guide et l'académie par besoin"], 'guide' => ['Guide PME', 'Fiches pratiques pour créer et gérer'], 'academie' => ['Académie', 'Formations courtes'], 'blog' => ['Blog', 'Actualités et conseils pour les PME'], 'questions-frequentes' => ['Questions fréquentes', '']]]]],
        'pied' => ['Pied de page', ['annuaire' => 'Annuaire', 'opportunites' => 'Opportunités', 'reseau' => 'Réseau', 'forum' => 'Forum', 'appels-d-offres' => "Appels d'offres", 'devis' => 'Demander un devis']],
        'pied-ressources' => ['Pied de page : ressources', ['ressources' => 'Toutes les ressources', 'guide' => 'Guide PME', 'academie' => 'Académie', 'blog' => 'Blog', 'questions-frequentes' => 'Questions fréquentes']]];
    foreach ($menus as $lieu => [$titre, $liens]) {
        if ($sain($lieu)) { if (!$intact($lieu)) { continue; } foreach (wp_get_nav_menu_items((int) $lieux[$lieu]) as $i) { wp_delete_post($i->ID, true); } } $m = wp_get_nav_menu_object($titre); $m = $m ? $m->term_id : wp_create_nav_menu($titre); if (is_wp_error($m)) { continue; }
        $i = 0; $poser = static function (string $p, string $t, string $d = '', int $parent = 0) use ($m, $ids, &$i): int { $r = wp_update_nav_menu_item($m, 0, ['menu-item-title' => $t, 'menu-item-description' => $d, 'menu-item-parent-id' => $parent, 'menu-item-object' => 'page', 'menu-item-object-id' => $ids[$p], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => ++$i]); return is_wp_error($r) ? 0 : $r; };
        foreach ($liens as $p => $t) { if (is_string($t)) { $poser($p, $t); continue; } $n = $poser($p, $t[0]); foreach ($t[1] as $q => [$x, $d]) { $poser($q, $x, $d, $n); } } $lieux[$lieu] = $m;
    }
    set_theme_mod('nav_menu_locations', $lieux); flush_rewrite_rules(false);
}
/** Image du thème déposée dans les médias, pour rester modifiable dans Elementor. Un fichier déjà présent est repris. */
function pme_media(string $nom, string $titre): array {
    $src = get_theme_file_path("src/images/$nom"); if (!is_file($src)) { return []; } $d = wp_upload_dir(null, false); $dest = $d['basedir'] . "/site/$nom";
    if ($x = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_wp_attached_file', 'meta_value' => "site/$nom", 'numberposts' => 1])) { return ['id' => $x[0]->ID, 'url' => wp_get_attachment_url($x[0]->ID)]; }
    wp_mkdir_p(dirname($dest)); if (!is_file($dest)) { copy($src, $dest); } $id = wp_insert_attachment(['post_title' => $titre, 'post_mime_type' => 'image/webp', 'post_status' => 'inherit'], $dest); wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $dest));
    return ['id' => $id, 'url' => $d['baseurl'] . "/site/$nom"];
}
