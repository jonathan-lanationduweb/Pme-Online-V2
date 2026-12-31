<?php
/**
 * Plugin Name: PME-Online : séparation public / administration
 * Description: Extension obligatoire. Filtre les routes selon l'hôte, pose les en-têtes de sécurité, lie chaque session à son hôte.
 */
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }
if (!defined('PME_CONTEXTE')) { http_response_code(500); exit; }

final class PME_Separation {
    static function chemin(): string {
        $c = parse_url('http://x' . ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $c = is_string($c) ? rawurldecode($c) : '/';
        return '/' . ltrim((string) preg_replace('#/{2,}#', '/', $c), '/');
    }

    static function refuser(int $code = 404): never {
        status_header($code);
        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');
        exit($code === 404 ? 'Page introuvable.' : 'Accès refusé.');
    }

    /** Première barrière, avant l'authentification. Le script réellement exécuté compte autant que l'adresse. */
    static function filtrer(): void {
        if (PHP_SAPI === 'cli') { return; }
        self::entetes();
        $script = strtolower(basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $c = strtolower(self::chemin());
        if (in_array($script, ['xmlrpc.php', 'wp-signup.php', 'wp-activate.php', 'wp-trackback.php', 'wp-comments-post.php', 'wp-mail.php', 'wp-links-opml.php', 'wp-cron.php'], true)) { self::refuser(); }
        if (PME_CONTEXTE === 'public') {
            // Le public atteint les pages du thème (lecture seule) et l'API pme/v1. Jamais wp-admin, wp-login ni une autre route REST.
            if ($script !== 'index.php' || is_admin() || isset($_GET['rest_route'])) { self::refuser(); }
            if (str_starts_with($c, '/wp-json')) { if (!preg_match('#^/wp-json/pme/v1(/|$)#', $c)) { self::refuser(); } return; }
            if (preg_match('#^/(wp-admin|wp-includes|wp-content|wp-login|wp-[a-z-]+\.php|index\.php)#', $c) || array_filter(array_keys($_GET), static fn($k) => str_starts_with(strtolower((string) $k), 'elementor') || in_array(strtolower((string) $k), ['preview', 'preview_id', 'preview_nonce', 'customize_changeset_uuid', 'author', 'feed'], true))) { self::refuser(); }
            if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { self::refuser(405); }
            return;
        }
        if ($script === 'wp-login.php') {
            // Une seule porte d'entrée : l'écran /acces-equipe/.
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') { header('Location: /acces-equipe/', true, 302); exit; }
            self::refuser(403);
        }
        if (isset($_GET['rest_route'])) { self::refuser(); }
    }

    static function entetes(): void {
        // WordPress enverrait ensuite sa propre politique, réduite à « frame-ancestors », et effacerait la nôtre dans tout wp-admin. La nôtre contient déjà cette règle.
        add_action('admin_init', static function (): void { remove_action('admin_init', 'send_frame_options_header', 10); }, 1);
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('X-Frame-Options: ' . (PME_CONTEXTE === 'admin' && (is_admin() || self::apercu()) ? 'SAMEORIGIN' : 'DENY'));
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        if (PME_CONTEXTE === 'admin' || PME_ENV !== 'production') { header('X-Robots-Tag: noindex, nofollow'); }
        header('Cache-Control: no-store, private');
        header('Content-Security-Policy: ' . self::politique());
    }

    /** Trois politiques : wp-admin et Elementor (scripts intégrés), pages du site (scripts à jeton unique), API et écrans d'équipe (aucun script intégré). */
    private static function politique(): string {
        $w = PME_URL_PUBLIC;
        if (PME_CONTEXTE === 'admin' && (is_admin() || self::apercu())) {
            return "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' $w; img-src 'self' data: blob: $w https://secure.gravatar.com https://s.w.org https://ps.w.org https://ts.w.org; font-src 'self' data: $w; connect-src 'self' $w; frame-src 'self'; worker-src 'self' blob:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'";
        }
        if (PME_CONTEXTE === 'public' && !str_starts_with(strtolower(self::chemin()), '/wp-json')) {
            // Elementor écrit des styles dans la page : seuls les styles sont ouverts. Un script intégré sans jeton reste bloqué.
            $v = self::vite(); $ws = $v ? ' ' . $v . ' ' . str_replace('https://', 'wss://', $v) : '';
            return "default-src 'none'; script-src 'self' 'nonce-" . self::jeton() . "'" . ($v ? " $v" : '') . "; style-src 'self' 'unsafe-inline'" . ($v ? " $v" : '') . "; img-src 'self' data:" . ($v ? " $v" : '') . "; font-src 'self' data:" . ($v ? " $v" : '') . "; connect-src 'self'$ws; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'";
        }
        return "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'";
    }
    static function jeton(): string { static $j = null; return $j ??= bin2hex(random_bytes(16)); }
    /** Serveur de développement Vite : seulement hors production, sur l'hôte public, si le thème a déposé son témoin. */
    static function vite(): string {
        static $o = null; if ($o !== null) { return $o; } if (PME_ENV === 'production') { return $o = ''; }
        $f = WP_CONTENT_DIR . '/themes/pme-online/.vite-dev'; $p = is_file($f) ? trim((string) file_get_contents($f, false, null, 0, 8)) : '';
        if (!preg_match('/^\d{4,5}$/D', $p)) { return $o = ''; }
        $c = @fsockopen('127.0.0.1', (int) $p, $n, $m, 0.3); if (!$c) { return $o = ''; } fclose($c); // Témoin oublié après un arrêt brutal : on revient aux fichiers compilés.
        return $o = 'https://' . parse_url(PME_URL_PUBLIC, PHP_URL_HOST) . ':' . $p;
    }
    /** Page du site ouverte sur l'hôte d'administration, pour l'éditeur Elementor. Le droit est vérifié ensuite. */
    static function apercu(): bool { return PME_CONTEXTE === 'admin' && !str_starts_with(strtolower(self::chemin()), '/wp-') && (isset($_GET['elementor-preview']) || isset($_GET['preview'])); }

    /** Le rôle « Mise en page » n'atteint que l'accueil, son profil, nos écrans, l'éditeur de pages et les médias. */
    private static function miseEnPage(bool $rest): bool {
        if ($rest) { return (bool) preg_match('#^/wp-json/(elementor/|wp/v2/(media|pages|types|taxonomies|users/me|elementor)|wp/v2/?$|wp-block-editor/v1/url-details|oembed/1\.0/proxy)#', self::chemin()); }
        $s = strtolower(basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        if (in_array($s, ['admin-ajax.php', 'async-upload.php', 'upload.php', 'media-new.php', 'index.php', 'profile.php', 'admin.php', 'admin-post.php', 'load-styles.php', 'load-scripts.php'], true)) { return true; }
        if ($s === 'post.php') { return get_post_type((int) ($_REQUEST['post'] ?? $_POST['post_ID'] ?? 0)) === 'page'; }
        return in_array($s, ['edit.php', 'post-new.php'], true) && ($_GET['post_type'] ?? '') === 'page';
    }

    /** Deuxième barrière, après l'authentification : wp-admin, AJAX et REST de l'hôte d'administration. */
    static function verifier(): void {
        if (PHP_SAPI === 'cli' || PME_CONTEXTE !== 'admin') { return; }
        $rest = str_starts_with(strtolower(self::chemin()), '/wp-json');
        if (!is_admin() && !$rest) { return; }
        if (!is_user_logged_in()) {
            if ($rest || wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { self::refuser(403); }
            return; // auth_redirect() mène à /acces-equipe/
        }
        // Réservé à l'équipe. Ensuite, WordPress et nos écrans vérifient chacun le droit précis.
        if (!current_user_can('pme_acces_admin')) { self::refuser(403); }
        if (current_user_can('manage_options')) { return; }
        if (in_array('pme_integrateur', wp_get_current_user()->roles, true)) { if (!self::miseEnPage($rest)) { self::refuser(403); } return; }
        if ($rest && !current_user_can('edit_posts')) { self::refuser(403); } // L'API de WordPress ne sert qu'à écrire des contenus.
    }

    static function routesRest($resultat, $serveur, $requete) {
        $r = $requete->get_route();
        $public = $r === '/pme/v1' || str_starts_with($r, '/pme/v1/');
        if (PHP_SAPI !== 'cli' && PME_CONTEXTE === 'public' && !$public) { return new WP_Error('introuvable', 'Route introuvable.', ['status' => 404]); }
        if (PHP_SAPI !== 'cli' && PME_CONTEXTE === 'admin' && $public) { return new WP_Error('introuvable', 'Route introuvable.', ['status' => 404]); }
        return $resultat;
    }

    static function sansCors(): void {
        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    }
}

PME_Separation::filtrer();
add_action('init', [PME_Separation::class, 'verifier'], 1);
add_filter('rest_pre_dispatch', [PME_Separation::class, 'routesRest'], 1, 3);
add_action('rest_api_init', [PME_Separation::class, 'sansCors'], 99);
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', static function (array $h): array { unset($h['X-Pingback']); return $h; });
add_filter('login_url', static function (string $u, string $retour = ''): string {
    $p = $retour !== '' ? (string) wp_parse_url($retour, PHP_URL_PATH) . (wp_parse_url($retour, PHP_URL_QUERY) ? '?' . wp_parse_url($retour, PHP_URL_QUERY) : '') : '';
    return PME_URL_ADMIN . '/acces-equipe/' . ($p !== '' ? '?retour=' . rawurlencode($p) : '');
}, 10, 2);
add_filter('the_generator', '__return_empty_string');
add_filter('wp_is_application_passwords_available', '__return_false');
add_filter('option_users_can_register', '__return_zero');
add_filter('option_default_role', static fn() => 'pme_membre');
// Chaque session garde la trace de l'hôte où elle est née.
add_filter('attach_session_information', static function (array $s): array { $s['pme_contexte'] = PME_CONTEXTE; $s['pme_vu'] = time(); return $s; });

// --- Pages du site -------------------------------------------------------
// Liste fermée : une page, une fiche, une page légale. Auteurs, archives, recherche native, flux et ?p= répondent 404.
add_filter('request', static function (array $q): array {
    if (PHP_SAPI === 'cli' || PME_CONTEXTE !== 'public' || is_admin()) { return $q; }
    if (str_starts_with(strtolower(PME_Separation::chemin()), '/wp-json/')) { return $q; } // Route REST : déjà limitée à pme/v1 par filtrer().
    return array_diff_key($q, array_flip(['pagename', 'name', 'page', 'pme_fiche', 'pme_legale', 'pme_sujet', 'pme_appel', 'pme_guide', 'pme_cours', 'error', 'robots'])) ? ['error' => '404'] : $q;
});
foreach (['wp_script_attributes', 'wp_inline_script_attributes'] as $f) { add_filter($f, static function (array $a): array { if (PME_CONTEXTE === 'public') { $a['nonce'] = PME_Separation::jeton(); } return $a; }); }
foreach (['rsd_link', 'wlwmanifest_link', 'wp_generator', 'wp_shortlink_wp_head', 'rest_output_link_wp_head', 'wp_oembed_add_discovery_links', 'feed_links', 'feed_links_extra'] as $f) { foreach ([1, 2, 3, 10] as $p) { remove_action('wp_head', $f, $p); } }
remove_action('template_redirect', 'rest_output_link_header', 11);
// Les adresses enregistrées dans une page ou un média sont toujours celles du site public, même depuis l'administration.
if (PME_CONTEXTE === 'admin') {
    foreach (['page_link', 'post_link', 'attachment_link', 'term_link'] as $f) { add_filter($f, static fn(string $u): string => str_replace(PME_URL_ADMIN, PME_URL_PUBLIC, $u)); }
    add_filter('upload_dir', static function (array $d): array { foreach (['url', 'baseurl'] as $k) { $d[$k] = str_replace(PME_URL_ADMIN, PME_URL_PUBLIC, $d[$k]); } return $d; });
    foreach (['preview_post_link', 'elementor/document/urls/preview', 'elementor/document/urls/wp_preview'] as $f) { add_filter($f, static fn($u) => is_string($u) ? str_replace(PME_URL_PUBLIC, PME_URL_ADMIN, $u) : $u); }
    add_filter('elementor/document/urls/exit_to_dashboard', static fn(): string => PME_URL_ADMIN . '/wp-admin/admin.php?page=pme-pages-du-site');
}
// Elementor : aucun envoi d'information ni bibliothèque distante, aucune police externe.
add_filter('pre_http_request', static function ($r, array $a, string $u) { $h = strtolower((string) wp_parse_url($u, PHP_URL_HOST)); return $h === 'elementor.com' || str_ends_with($h, '.elementor.com') ? new WP_Error('ferme', 'Service externe non autorisé.') : $r; }, 10, 3);
add_filter('elementor/frontend/print_google_fonts', '__return_false');
