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
            // Le public n'atteint que l'API pme/v1. Le reste du site est statique et servi par Apache.
            if ($script !== 'index.php' || is_admin() || isset($_GET['rest_route']) || !preg_match('#^/wp-json/pme/v1(/|$)#', $c)) { self::refuser(); }
            return;
        }
        if ($script === 'wp-login.php') {
            // Une seule porte d'entrée : l'écran /connexion.
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') { header('Location: /connexion', true, 302); exit; }
            self::refuser(403);
        }
        if (isset($_GET['rest_route'])) { self::refuser(); }
    }

    static function entetes(): void {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('X-Frame-Options: ' . (PME_CONTEXTE === 'admin' && is_admin() ? 'SAMEORIGIN' : 'DENY'));
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');
        // wp-admin a besoin de scripts intégrés à la page ; nos propres écrans n'en ont aucun.
        header('Content-Security-Policy: ' . (is_admin()
            ? "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://secure.gravatar.com https://s.w.org; font-src 'self' data:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'"
            : "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'"));
    }

    /** Deuxième barrière, après l'authentification : wp-admin, AJAX et REST de l'hôte d'administration. */
    static function verifier(): void {
        if (PHP_SAPI === 'cli' || PME_CONTEXTE !== 'admin') { return; }
        $rest = str_starts_with(strtolower(self::chemin()), '/wp-json');
        if (!is_admin() && !$rest) { return; }
        if (!is_user_logged_in()) {
            if ($rest || wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { self::refuser(403); }
            return; // auth_redirect() mène à /connexion
        }
        // wp-admin sert à la maintenance de WordPress : responsables de la plateforme seulement.
        if (!current_user_can('manage_options')) { self::refuser(403); }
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
    return PME_URL_ADMIN . '/connexion' . ($p !== '' ? '?retour=' . rawurlencode($p) : '');
}, 10, 2);
add_filter('the_generator', '__return_empty_string');
add_filter('wp_is_application_passwords_available', '__return_false');
add_filter('option_users_can_register', '__return_zero');
add_filter('option_default_role', static fn() => 'pme_membre');
// Chaque session garde la trace de l'hôte où elle est née.
add_filter('attach_session_information', static function (array $s): array { $s['pme_contexte'] = PME_CONTEXTE; $s['pme_vu'] = time(); return $s; });
